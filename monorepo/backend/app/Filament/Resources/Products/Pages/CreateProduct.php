<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Support\Audit;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected static ?string $title = 'Novo produto';

    protected function getRedirectUrl(): string
    {
        return ProductResource::getUrl('index');
    }

    protected function afterCreate(): void
    {
        Audit::log('product.created', $this->record, null, [
            'title' => $this->record->title,
            'price_cents' => $this->record->price_cents,
            'stock' => $this->record->stock,
        ]);
    }
}
