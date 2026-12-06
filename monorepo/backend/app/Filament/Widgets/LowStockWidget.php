<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Alerta de estoque: produtos com estoque igual ou abaixo do mínimo.
 */
class LowStockWidget extends TableWidget
{
    protected static ?string $heading = 'Estoque baixo';

    protected int | string | array $columnSpan = 'half';

    protected static ?int $sort = 3;

    /** Lazy loading desativado (mesmo motivo do TopProductsWidget). */
    protected static bool $isLazy = false;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Product::query()
                    ->whereColumn('stock', '<=', 'min_stock')
                    ->where('is_active', true)
                    ->orderBy('stock')
                    ->limit(8)
            )
            ->columns([
                TextColumn::make('title')
                    ->label('Produto')
                    ->limit(30)
                    ->tooltip(fn (Product $record) => $record->title),
                TextColumn::make('stock')
                    ->label('Estoque')
                    ->badge()
                    ->color(fn (Product $record) => $record->stock === 0 ? 'danger' : 'warning')
                    ->formatStateUsing(fn (Product $record) => $record->stock === 0
                        ? 'Esgotado'
                        : $record->stock.' un. (mín. '.$record->min_stock.')'),
                TextColumn::make('category.name')
                    ->label('Categoria')
                    ->badge()
                    ->color('gray'),
            ])
            ->recordUrl(fn (Product $record) => \App\Filament\Resources\Products\ProductResource::getUrl('edit', ['record' => $record]))
            ->paginated(false)
            ->emptyStateHeading('Estoque saudável')
            ->emptyStateDescription('Nenhum produto abaixo do estoque mínimo.');
    }
}
