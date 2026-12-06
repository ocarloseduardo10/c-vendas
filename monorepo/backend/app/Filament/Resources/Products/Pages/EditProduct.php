<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Support\Audit;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected static ?string $title = 'Editar produto';

    protected function getRedirectUrl(): string
    {
        return ProductResource::getUrl('index');
    }

    /**
     * Auditoria de alterações sensíveis: preço (proteção contra alteração
     * indevida) e estoque.
     */
    protected function beforeSave(): void
    {
        $dirty = $this->record->getAttributes();
        $original = $this->record->getOriginal();

        if ($this->record->isDirty(['price_cents', 'sale_price_cents'])) {
            Audit::log('product.price_changed', $this->record, [
                'price_cents' => $original['price_cents'] ?? null,
                'sale_price_cents' => $original['sale_price_cents'] ?? null,
            ], [
                'price_cents' => $dirty['price_cents'] ?? null,
                'sale_price_cents' => $dirty['sale_price_cents'] ?? null,
            ]);
        }

        if ($this->record->isDirty('stock')) {
            Audit::log('product.stock_changed', $this->record, [
                'stock' => $original['stock'] ?? null,
            ], [
                'stock' => $dirty['stock'] ?? null,
            ]);
        }
    }
}
