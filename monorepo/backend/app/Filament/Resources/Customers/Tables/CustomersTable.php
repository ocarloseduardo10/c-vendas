<?php

namespace App\Filament\Resources\Customers\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('E-mail')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('phone')
                    ->label('Telefone')
                    ->placeholder('—'),

                TextColumn::make('orders_count')
                    ->counts('orders')
                    ->label('Pedidos')
                    ->badge()
                    ->color('primary')
                    ->url(null),

                TextColumn::make('total_spent')
                    ->label('Total gasto')
                    ->state(
                        fn ($record) => $record->orders()
                            ->revenue()
                            ->sum('total_cents')
                    )
                    ->formatStateUsing(fn ($state) => \App\Support\Money::format((int) $state)),

                TextColumn::make('created_at')
                    ->label('Cliente desde')
                    ->date('d/m/Y')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Ativa')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Conta ativa'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
