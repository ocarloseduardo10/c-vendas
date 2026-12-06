<?php

namespace App\Filament\Resources\StockMovements\Schemas;

use App\Models\Product;
use App\Models\StockMovement;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Registro de movimentação manual de estoque.
 * A baixa/entrada no estoque do produto acontece de forma ATÔMICA,
 * dentro de transação, com trilha completa (antes → depois).
 */
class StockMovementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Nova movimentação')
                    ->description('Entradas somam ao estoque; saídas subtraem. O estoque atual do produto é ajustado automaticamente e a operação fica registrada na auditoria.')
                    ->columns(2)
                    ->schema([
                        Select::make('product_id')
                            ->label('Produto')
                            ->options(fn () => Product::query()->orderBy('title')->limit(300)->pluck('title', 'id'))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->helperText('Exiba mais resultados digitando o nome.'),

                        Select::make('type')
                            ->label('Tipo')
                            ->options(StockMovement::TYPE_LABELS)
                            ->required()
                            ->default('in')
                            ->live(),

                        TextInput::make('quantity')
                            ->label('Quantidade')
                            ->required()
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(10000)
                            ->helperText('Sempre positiva — o tipo define se soma ou subtrai.'),

                        TextInput::make('reason')
                            ->label('Motivo')
                            ->required()
                            ->minLength(3)
                            ->maxLength(200)
                            ->placeholder('Ex.: reposição de fornecedor / avaria / inventário')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
