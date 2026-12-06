<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Categoria serializada — casa com a interface `Category` do Angular
 * (id, slug, name, count).
 */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var \App\Models\Category $this */

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'parentId' => $this->parent_id,
            'count' => (int) ($this->products_count ?? $this->products()->published()->count()),
        ];
    }
}
