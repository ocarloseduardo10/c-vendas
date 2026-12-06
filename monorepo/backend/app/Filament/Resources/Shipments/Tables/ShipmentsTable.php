<?php

namespace App\Filament\Resources\Shipments\Tables;

use App\Models\Shipment;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tabela de envios com visões por situação da operação logística:
 * aguardando envio, em trânsito, concluídos, ATRASADOS e com ocorrência.
 */
class ShipmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->groups([
                Group::make('status')->label('Status')->getTitleFromRecordUsing(fn (Shipment $record) => $record->status_label)->collapsible(),
                Group::make('carrier.name')->label('Transportadora')->collapsible(),
            ])
            ->columns([
                TextColumn::make('order.number')
                    ->label('Pedido')
                    ->formatStateUsing(fn ($state) => '#'.$state)
                    ->searchable()
                    ->sortable(),

                TextColumn::make('tracking_code')
                    ->label('Código de rastreamento')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Código copiado!')
                    ->copyMessageDuration(1500),

                TextColumn::make('carrier.name')
                    ->label('Transportadora')
                    ->badge()
                    ->searchable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (Shipment $record) => $record->status_label)
                    ->color(fn (Shipment $record) => self::statusColor($record)),

                TextColumn::make('estimated_delivery')
                    ->label('Previsão')
                    ->date('d/m/Y')
                    ->sortable()
                    ->placeholder('—')
                    ->description(fn (Shipment $record) => $record->is_delayed ? 'ATRASADO' : null),

                TextColumn::make('last_event_at')
                    ->label('Última movimentação')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('events_count')
                    ->counts('events')
                    ->label('Eventos')
                    ->badge()
                    ->color('gray'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status do envio')
                    ->options(Shipment::STATUSES),

                Filter::make('delayed')
                    ->label('⚠ Atrasados (previsão vencida)')
                    ->query(fn (Builder $query) => $query->delayed()),

                Filter::make('attention')
                    ->label('Com ocorrência')
                    ->query(fn (Builder $query) => $query->whereIn('status', [Shipment::STATUS_EXCEPTION, Shipment::STATUS_FAILED])),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }

    public static function statusColor(Shipment $record): string
    {
        if ($record->is_delayed) {
            return 'danger';
        }

        return match ($record->status) {
            Shipment::STATUS_DELIVERED => 'success',
            Shipment::STATUS_OUT_FOR_DELIVERY => 'info',
            Shipment::STATUS_IN_TRANSIT => 'info',
            Shipment::STATUS_LABEL_CREATED => 'warning',
            Shipment::STATUS_EXCEPTION, Shipment::STATUS_FAILED => 'danger',
            default => 'gray',
        };
    }
}
