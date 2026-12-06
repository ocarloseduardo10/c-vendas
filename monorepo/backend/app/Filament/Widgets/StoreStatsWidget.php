<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Indicadores principais do painel: faturamento total, vendas do dia,
 * da semana e do mês, quantidade de pedidos e ticket médio.
 *
 * Faturamento = pedidos em estados que representam venda efetivada
 * (pagos, preparados, enviados e entregues) — sem contar cancelados.
 */
class StoreStatsWidget extends BaseWidget
{
    protected static ?int $sort = 0;

    protected ?string $pollingInterval = '60s';

    /** @var array<string, mixed> */
    protected function getStats(): array
    {
        // Faturamento por dia dos últimos 14 dias (mini-gráficos dos cards).
        $dailyRevenue = Order::query()
            ->revenue()
            ->where('created_at', '>=', now()->startOfDay()->subDays(13))
            ->selectRaw("date(created_at) as day, sum(total_cents) as revenue, count(*) as orders")
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy(fn ($row) => \Illuminate\Support\Carbon::parse($row->day)->format('Y-m-d'));

        $last14 = collect(range(0, 13))
            ->map(fn ($i) => now()->startOfDay()->subDays(13 - $i)->format('Y-m-d'))
            ->map(fn ($day) => (int) ($dailyRevenue[$day]?->revenue ?? 0))
            ->all();

        $totalRevenue = (int) Order::revenue()->sum('total_cents');
        $totalOrders = (int) Order::revenue()->count();
        $todayRevenue = (int) Order::revenue()->whereDate('created_at', today())->sum('total_cents');
        $todayOrders = (int) Order::revenue()->whereDate('created_at', today())->count();
        $weekRevenue = (int) Order::revenue()->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->sum('total_cents');
        $weekOrders = (int) Order::revenue()->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count();
        $monthRevenue = (int) Order::revenue()->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->sum('total_cents');
        $monthOrders = (int) Order::revenue()->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count();

        $avgTicket = $totalOrders > 0 ? intdiv($totalRevenue, $totalOrders) : 0;
        $avgYesterday = $this->avgTicketAt(now()->subDay());

        return [
            Stat::make('Faturamento total', Money::format($totalRevenue))
                ->description($totalOrders.' pedidos faturados')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('primary')
                ->chart($last14)
                ->chartColor('primary'),

            Stat::make('Vendas hoje', Money::format($todayRevenue))
                ->description($todayOrders.' pedido(s) hoje · '.Money::format($weekRevenue).' na semana · '.Money::format($monthRevenue).' no mês')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color($todayRevenue > 0 ? 'success' : 'gray')
                ->chart($last14),

            Stat::make('Pedidos no mês', (string) $monthOrders)
                ->description($weekOrders.' na semana · '.$todayOrders.' hoje')
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('info'),

            Stat::make('Ticket médio', Money::format($avgTicket))
                ->description($this->ticketTrend($avgTicket, $avgYesterday))
                ->descriptionIcon('heroicon-m-receipt-percent')
                ->color($avgTicket >= $avgYesterday ? 'success' : 'warning')
                ->chart($last14)
                ->chartColor('success'),
        ];
    }

    private function ticketTrend(int $current, int $previous): string
    {
        if ($previous <= 0) {
            return 'Sem base de comparação';
        }

        $delta = $current - $previous;
        $pct = round($delta / $previous * 100, 1);

        return $delta >= 0
            ? "+{$pct}% vs. ontem"
            : "{$pct}% vs. ontem";
    }

    private function avgTicketAt($date): int
    {
        $rev = (int) Order::revenue()->whereDate('created_at', $date->toDateString())->sum('total_cents');
        $count = (int) Order::revenue()->whereDate('created_at', $date->toDateString())->count();

        return $count > 0 ? intdiv($rev, $count) : 0;
    }
}
