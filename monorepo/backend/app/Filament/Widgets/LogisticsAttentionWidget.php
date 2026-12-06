<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Shipments\ShipmentResource;
use App\Models\Shipment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Encomendas que exigem atenção: atrasadas e em trânsito.
 */
class LogisticsAttentionWidget extends TableWidget
{
    protected static ?string $heading = 'Logística — atenção imediata';

    protected int | string | array $columnSpan = 'half';

    protected static ?int $sort = 5;

    /** Lazy loading desativado (mesmo motivo do TopProductsWidget). */
    protected static bool $isLazy = false;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Shipment::query()
                    ->delayed()
                    ->orWhere(fn ($q) => $q->where('status', Shipment::STATUS_EXCEPTION))
                    ->with(['order', 'carrier'])
                    ->orderByDesc('estimated_delivery')
                    ->limit(6)
            )
            ->columns([
                TextColumn::make('order.number')
                    ->label('Pedido')
                    ->formatStateUsing(fn ($state) => '#'.$state),
                TextColumn::make('tracking_code')
                    ->label('Rastreio')
                    ->copyable()
                    ->copyMessage('Código copiado!')
                    ->copyMessageDuration(1500),
                TextColumn::make('carrier.name')
                    ->label('Transportadora')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (Shipment $record) => $record->status_label)
                    ->color(fn (Shipment $record) => $record->is_delayed ? 'danger' : 'warning'),
                TextColumn::make('estimated_delivery')
                    ->label('Previsão')
                    ->date('d/m/Y'),
            ])
            ->recordUrl(fn (Shipment $record) => ShipmentResource::getUrl('view', ['record' => $record]))
            ->paginated(false)
            ->emptyStateHeading('Logística sob controle')
            ->emptyStateDescription('Nenhuma entrega atrasada ou com ocorrência.');
    }
}
