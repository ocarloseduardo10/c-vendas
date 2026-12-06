<?php

namespace App\Filament\Widgets;

use App\Models\OrderItem;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Produtos mais vendidos (por unidades faturadas).
 */
class TopProductsWidget extends TableWidget
{
    protected static ?string $heading = 'Produtos mais vendidos';

    protected int | string | array $columnSpan = 'half';

    protected static ?int $sort = 2;

    /**
     * Lazy loading DESATIVADO: com `lazy: true` o widget era entregue como
     * skeleton e o cliente nunca disparava o carregamento. A query é
     * agregada e limitada a 5 linhas — renderização direta é instantânea.
     */
    protected static bool $isLazy = false;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                OrderItem::query()
                    // product_id entra como chave do registro agregado (groupBy
                    // devolve linhas sem id — o Filament precisa de uma chave).
                    ->selectRaw('product_id as id, product_id, title, sum(quantity) as units, sum(total_cents) as revenue')
                    ->whereHas('order', fn (Builder $q) => $q->revenue())
                    ->groupBy('product_id', 'title')
                    ->orderByDesc('units')
                    ->limit(5)
            )
            ->columns([
                TextColumn::make('title')
                    ->label('Produto')
                    ->limit(30)
                    ->tooltip(fn ($record) => $record->title)
                    ->searchable(false),
                TextColumn::make('units')
                    ->label('Unidades')
                    ->badge()
                    ->color('primary')
                    ->sortable(false),
                TextColumn::make('revenue')
                    ->label('Faturamento')
                    ->formatStateUsing(fn ($state) => \App\Support\Money::format((int) $state))
                    ->sortable(false),
            ])
            ->paginated(false)
            ->emptyStateHeading('Nenhuma venda registrada ainda')
            ->emptyStateDescription('Assim que os primeiros pedidos chegarem, os campeões de venda aparecem aqui.');
    }
}
