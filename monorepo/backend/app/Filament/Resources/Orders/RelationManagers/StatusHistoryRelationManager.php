<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Resources\RelationManagers\RelationManager;

class StatusHistoryRelationManager extends RelationManager
{
    protected static string $relationship = 'statusHistory';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('note')
            ->heading('Histórico de alterações')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Quando')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('to_status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => Order::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => \App\Filament\Resources\Orders\OrderResource::statusColor($state))
                    ->description(fn ($record) => $record->from_status
                        ? 'De '.(Order::STATUSES[$record->from_status] ?? $record->from_status)
                        : 'Pedido criado'),

                TextColumn::make('note')
                    ->label('Observação')
                    ->limit(60),

                TextColumn::make('user.name')
                    ->label('Responsável')
                    ->placeholder('Sistema / automação'),
            ]);
    }
}
