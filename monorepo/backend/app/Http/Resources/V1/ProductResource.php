<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Produto serializado para a loja Angular.
 *
 * O contrato CASA com a interface `Product` do Angular
 * (id, categorySlug, img, priceInCents, price, title, description, brand,
 * state, stock) e adiciona campos extras usados pelas melhorias do blog,
 * do detalhe do produto e do SEO.
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var \App\Models\Product $this */

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'title' => $this->title,
            'description' => $this->description,
            'detailedDescription' => $this->detailed_description,
            'categorySlug' => $this->category?->slug,
            'categoryName' => $this->category?->name,
            'brand' => $this->brand?->slug,
            'brandName' => $this->brand?->name,
            'img' => $this->image_path,
            'images' => $this->images->map(fn ($image) => [
                'path' => $image->path,
                'alt' => $image->alt,
            ])->all(),
            'priceInCents' => $this->effective_price_cents,
            'originalPriceInCents' => $this->price_cents,
            'salePriceInCents' => $this->sale_price_cents,
            'price' => \App\Support\Money::formatBare($this->effective_price_cents),
            'state' => $this->state ?? '',
            'stock' => (int) $this->stock,
            'isRecommended' => (bool) $this->is_recommended,
            'variants' => $this->variants->map(fn ($variant) => [
                'id' => $variant->id,
                'name' => $variant->name,
                'sku' => $variant->sku,
                'priceInCents' => $variant->price_cents,
                'stock' => $variant->stock,
            ])->all(),
        ];
    }
}
