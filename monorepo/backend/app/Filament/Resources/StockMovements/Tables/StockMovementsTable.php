<?php

namespace App\Filament\Resources\StockMovements\Tables;

use App\Models\StockMovement;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StockMovementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Quando')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('product.title')
                    ->label('Produto')
                    ->limit(35)
                    ->searchable()
                    ->url(fn ($record) => $record->product ? \App\Filament\Resources\Products\ProductResource::getUrl('edit', ['record' => $record->product]) : null),

                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn ($state) => StockMovement::TYPE_LABELS[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'in' => 'success',
                        'out' => 'danger',
                        default => 'warning',
                    }),

                TextColumn::make('quantity')
                    ->label('Qtd.')
                    ->formatStateUsing(fn ($state) => ($state > 0 ? '+' : '').$state)
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'success' : 'danger'),

                TextColumn::make('stock')
                    ->label('Estoque')
                    ->formatStateUsing(fn ($record) => ($record->previous_stock ?? '?').' → '.($record->new_stock ?? '?')),

                TextColumn::make('reason')
                    ->label('Motivo')
                    ->limit(35)
                    ->wrap(),

                TextColumn::make('user.name')
                    ->label('Responsável')
                    ->placeholder('Sistema'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipo')
                    ->options(StockMovement::TYPE_LABELS),

                SelectFilter::make('product')
                    ->label('Produto')
                    ->relationship('product', 'title')
                    ->searchable()
                    ->preload(),
            ]);
    }
}
