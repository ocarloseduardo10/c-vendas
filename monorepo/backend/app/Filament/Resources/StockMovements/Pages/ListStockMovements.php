<?php

namespace App\Filament\Resources\StockMovements\Pages;

use App\Filament\Resources\StockMovements\StockMovementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStockMovements extends ListRecords
{
    protected static string $resource = StockMovementResource::class;

    protected static ?string $title = 'Movimentações de estoque';

    protected ?string $subheading = 'Entradas, saídas e ajustes com histórico completo.';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nova movimentação'),
        ];
    }
}
