<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;

/**
 * Gráfico de vendas dos últimos 30 dias (faturamento + nº de pedidos).
 * Duas escalas: barras (pedidos) e linha (faturamento) no mesmo gráfico.
 */
class SalesChartWidget extends ChartWidget
{
    protected ?string $heading = 'Vendas — últimos 30 dias';

    protected static ?int $sort = 1;

    protected ?string $maxHeight = '300px';

    protected int | string | array $columnSpan = 'full';

    public function getDescription(): ?string
    {
        return 'Faturamento (R$) e quantidade de pedidos pagos por dia.';
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /** @return array<string, mixed> */
    protected function getData(): array
    {
        $start = now()->startOfDay()->subDays(29);
        $end = now()->endOfDay();

        $rows = Order::query()
            ->revenue()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw("date(created_at) as day, sum(total_cents) as revenue, count(*) as orders")
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy(fn ($row) => \Illuminate\Support\Carbon::parse($row->day)->format('d/m'));

        [$labels, $revenue, $orders] = [[], [], []];

        for ($i = 29; $i >= 0; $i--) {
            $day = now()->startOfDay()->subDays($i);
            $key = $day->format('d/m');
            $labels[] = $key;
            $revenue[] = round(($rows[$key]?->revenue ?? 0) / 100, 2);
            $orders[] = (int) ($rows[$key]?->orders ?? 0);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Faturamento (R$)',
                    'data' => $revenue,
                    'backgroundColor' => 'rgba(254, 152, 15, 0.75)',
                    'borderColor' => '#FE980F',
                    'yAxisID' => 'y',
                    'order' => 2,
                ],
                [
                    'label' => 'Pedidos',
                    'data' => $orders,
                    'type' => 'line',
                    'borderColor' => 'rgba(17, 24, 39, 0.65)',
                    'backgroundColor' => 'rgba(17, 24, 39, 0.15)',
                    'tension' => 0.3,
                    'yAxisID' => 'y1',
                    'order' => 1,
                ],
            ],
            'labels' => $labels,
        ];
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'type' => 'linear',
                    'position' => 'left',
                    'title' => ['display' => true, 'text' => 'R$'],
                ],
                'y1' => [
                    'type' => 'linear',
                    'position' => 'right',
                    'grid' => ['drawOnChartArea' => false],
                    'title' => ['display' => true, 'text' => 'Pedidos'],
                    'ticks' => ['precision' => 0],
                ],
            ],
            'plugins' => [
                'legend' => ['display' => true],
            ],
        ];
    }
}
