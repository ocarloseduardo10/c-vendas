<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Resources\RelationManagers\RelationManager;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->heading('Itens do pedido (snapshot no momento da compra)')
            ->columns([
                ImageColumn::make('image_path')
                    ->label('')
                    ->defaultImageUrl(fn ($record) => $record->image_path)
                    ->circular(),

                TextColumn::make('title')
                    ->label('Produto')
                    ->limit(40)
                    ->description(fn ($record) => $record->product?->sku ? 'SKU '.$record->product->sku : null),

                TextColumn::make('unit_price_cents')
                    ->label('Preço unitário')
                    ->formatStateUsing(fn ($state) => \App\Support\Money::format((int) $state)),

                TextColumn::make('quantity')
                    ->label('Qtd.')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('total_cents')
                    ->label('Subtotal')
                    ->formatStateUsing(fn ($state) => \App\Support\Money::format((int) $state))
                    ->weight('bold'),
            ]);
    }
}
