<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label('')
                    ->disk('public')
                    ->defaultImageUrl(fn ($record) => $record->image_path)
                    ->circular(),

                TextColumn::make('title')
                    ->label('Produto')
                    ->searchable()
                    ->sortable()
                    ->limit(40)
                    ->description(fn ($record) => $record->sku ? 'SKU '.$record->sku : null),

                TextColumn::make('category.name')
                    ->label('Categoria')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('brand.name')
                    ->label('Marca')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('price_cents')
                    ->label('Preço')
                    ->formatStateUsing(fn ($record) => \App\Support\Money::format($record->effective_price_cents))
                    ->description(fn ($record) => $record->sale_price_cents
                        ? 'De '.\App\Support\Money::format($record->price_cents)
                        : null)
                    ->sortable(),

                TextColumn::make('state')
                    ->label('Selo')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'new' => 'Novo',
                        'sale' => 'Promoção',
                        default => '—',
                    })
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'new' => 'info',
                        'sale' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('stock')
                    ->label('Estoque')
                    ->badge()
                    ->color(fn ($record) => $record->stock === 0 ? 'danger' : ($record->stock <= $record->min_stock ? 'warning' : 'success'))
                    ->formatStateUsing(fn ($record) => $record->stock === 0
                        ? 'Esgotado'
                        : $record->stock.' un.'),

                IconColumn::make('is_published')
                    ->label('Publicado')
                    ->boolean(fn ($record) => $record->is_active && $record->published_at !== null)
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                ToggleColumn::make('is_active')
                    ->label('Ativo')
                    ->disabled(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Categoria')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('brand')
                    ->label('Marca')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload(),

                TernaryFilter::make('is_active')
                    ->label('Produto ativo'),

                TernaryFilter::make('low_stock')
                    ->label('Estoque baixo')
                    ->queries(
                        fn ($query) => $query->whereColumn('stock', '<=', 'min_stock'),
                        fn ($query) => $query->whereColumn('stock', '>', 'min_stock'),
                    ),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
