<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Pedidos recentes (últimos 8) com atalho para o detalhe.
 */
class RecentOrdersWidget extends TableWidget
{
    protected static ?string $heading = 'Pedidos recentes';

    protected int | string | array $columnSpan = 'half';

    protected static ?int $sort = 4;

    /** Lazy loading desativado (mesmo motivo do TopProductsWidget). */
    protected static bool $isLazy = false;

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->latest()->limit(8))
            ->columns([
                TextColumn::make('number')
                    ->label('Pedido')
                    ->weight('bold')
                    ->formatStateUsing(fn ($state) => '#'.$state),
                TextColumn::make('customer_name')
                    ->label('Cliente')
                    ->limit(20),
                TextColumn::make('total_cents')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => \App\Support\Money::format((int) $state)),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (Order $record) => $record->status_label)
                    ->color(fn (Order $record) => OrderResource::statusColor($record->status)),
                TextColumn::make('created_at')
                    ->label('Recebido')
                    ->since(),
            ])
            ->recordUrl(fn (Order $record) => OrderResource::getUrl('view', ['record' => $record]))
            ->paginated(false)
            ->emptyStateHeading('Nenhum pedido ainda')
            ->emptyStateDescription('Pedidos feitos na loja Angular aparecem aqui automaticamente.');
    }
}
