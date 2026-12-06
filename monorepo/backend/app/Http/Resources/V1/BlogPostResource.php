<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Post do blog serializado — casa com a interface `BlogPost` do Angular
 * (id, slug, title, excerpt, body[], author, date, img, tag) e adiciona
 * tempo de leitura e datas ISO para ordenação.
 */
class BlogPostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var \App\Models\BlogPost $this */

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'body' => $this->body ?? [],
            'author' => $this->author_name,
            'date' => $this->published_at?->isoFormat('DD MMM YYYY'),
            'createdAt' => $this->published_at?->toIso8601String(),
            'img' => $this->image_path,
            'tag' => $this->tag,
            'readingMinutes' => $this->reading_minutes,
        ];
    }
}
