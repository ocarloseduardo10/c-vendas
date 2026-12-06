<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Post do blog — gerenciado no painel Filament, publicado via status.
 *
 * `body` é um array JSON de parágrafos (string[]), mesma convenção do
 * modelo `BlogPost` do Angular.
 */
class BlogPost extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'body',
        'author_name',
        'image_path',
        'tag',
        'is_published',
        'published_at',
        'seo_title',
        'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'body' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /** Escopo: apenas posts publicados (respeita status de publicação). */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /** Tempo de leitura aproximado (200 palavras/min). */
    public function getReadingMinutesAttribute(): int
    {
        $words = str_word_count(strip_tags(implode(' ', $this->body ?? [])));

        return max(1, (int) ceil($words / 200));
    }
}
