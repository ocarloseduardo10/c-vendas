<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Marca serializada — casa com a interface `Brand` do Angular (slug, label, count).
 */
class BrandResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var \App\Models\Brand $this */

        return [
            'slug' => $this->slug,
            'label' => $this->name,
            'count' => (int) ($this->products_count ?? $this->products()->published()->count()),
        ];
    }
}
