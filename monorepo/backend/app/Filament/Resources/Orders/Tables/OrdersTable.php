<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')
                    ->label('Pedido')
                    ->formatStateUsing(fn ($state) => '#'.$state)
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('customer_name')
                    ->label('Cliente')
                    ->searchable()
                    ->description(fn (Order $record) => $record->customer_email),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (Order $record) => $record->status_label)
                    ->color(fn (Order $record) => \App\Filament\Resources\Orders\OrderResource::statusColor($record->status))
                    ->sortable(),

                TextColumn::make('payment_method')
                    ->label('Pagamento')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'cartao' => 'Cartão',
                        'boleto' => 'Boleto',
                        'pix' => 'PIX',
                        default => $state,
                    })
                    ->badge()
                    ->color('gray'),

                TextColumn::make('total_cents')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => \App\Support\Money::format((int) $state))
                    ->sortable(),

                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Itens')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('shipment.tracking_code')
                    ->label('Rastreio')
                    ->copyable()
                    ->copyMessage('Código copiado!')
                    ->placeholder('— sem envio —')
                    ->limit(15),

                TextColumn::make('created_at')
                    ->label('Recebido')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Order::STATUSES),

                Filter::make('has_shipment')
                    ->label('Com envio registrado')
                    ->query(fn (Builder $query) => $query->has('shipment')),

                Filter::make('no_shipment')
                    ->label('Aguardando envio')
                    ->query(fn (Builder $query) => $query->doesntHave('shipment')),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
