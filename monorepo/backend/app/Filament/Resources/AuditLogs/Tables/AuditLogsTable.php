<?php

namespace App\Filament\Resources\AuditLogs\Tables;

use App\Models\AuditLog;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordUrl(null)
            ->columns([
                TextColumn::make('created_at')
                    ->label('Quando')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),

                TextColumn::make('action')
                    ->label('Ação')
                    ->badge()
                    ->formatStateUsing(fn (AuditLog $record) => $record->action_label)
                    ->color('primary'),

                TextColumn::make('user.name')
                    ->label('Responsável')
                    ->placeholder('Sistema')
                    ->searchable(),

                TextColumn::make('auditable')
                    ->label('Registro')
                    ->formatStateUsing(fn (AuditLog $record) => class_basename($record->auditable_type ?? '—').' #'.$record->auditable_id),

                TextColumn::make('changes')
                    ->label('O que mudou')
                    ->formatStateUsing(function (AuditLog $record) {
                        if (! $record->new_values) {
                            return '—';
                        }

                        return collect($record->new_values)
                            ->map(fn ($value, $key) => "{$key}: ".(is_scalar($value) ? (string) $value : json_encode($value)))
                            ->take(4)
                            ->implode(' · ');
                    })
                    ->wrap()
                    ->limit(80),

                TextColumn::make('ip')
                    ->label('IP')
                    ->copyable(),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->label('Ação')
                    ->options([
                        'product.created' => 'Produto criado',
                        'product.updated' => 'Produto atualizado',
                        'product.price_changed' => 'Preço alterado',
                        'product.stock_changed' => 'Estoque alterado',
                        'order.created' => 'Pedido criado',
                        'order.status_changed' => 'Status de pedido',
                        'order.refunded' => 'Reembolso',
                        'coupon.created' => 'Cupom criado',
                        'coupon.updated' => 'Cupom atualizado',
                        'settings.updated' => 'Configurações',
                        'shipment.created' => 'Envio criado',
                        'shipment.status_changed' => 'Status de envio',
                        'stock.manual_movement' => 'Movimentação manual',
                    ]),
            ])
            ->recordActions([
                ViewAction::make()
                    ->modalHeading('Detalhes da auditoria')
                    ->modalContent(fn (AuditLog $record) => view('filament.audit-log-detail', ['log' => $record])),
            ]);
    }
}
