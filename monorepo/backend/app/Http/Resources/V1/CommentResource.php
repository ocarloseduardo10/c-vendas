<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Comentário de produto serializado — casa com `ProductComment` do Angular.
 */
class CommentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var \App\Models\Comment $this */

        return [
            'id' => $this->id,
            'productId' => $this->product_id,
            'user' => $this->name,
            'text' => $this->text,
            'createdAt' => $this->created_at->toIso8601String(),
            'isPending' => ! $this->is_approved,
        ];
    }
}
