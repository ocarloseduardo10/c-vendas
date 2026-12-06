<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Produto da loja.
 *
 * Preços SEMPRE em centavos (inteiros): `price_cents` (cheio) e
 * `sale_price_cents` (promocional — quando definido, é o preço vigente).
 * `state` reproduz o campo original: '' | 'new' | 'sale'.
 */
class Product extends Model
{
    protected $fillable = [
        'category_id',
        'brand_id',
        'sku',
        'slug',
        'title',
        'description',
        'detailed_description',
        'price_cents',
        'sale_price_cents',
        'image_path',
        'state',
        'stock',
        'min_stock',
        'is_active',
        'is_recommended',
        'seo_title',
        'seo_description',
        'seo_keywords',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'sale_price_cents' => 'integer',
            'stock' => 'integer',
            'min_stock' => 'integer',
            'is_active' => 'boolean',
            'is_recommended' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /* ----------------------------- Relações ----------------------------- */

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('name');
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /* ------------------------------ Escopos ----------------------------- */

    /** Publicados na loja: ativos E já publicados (respeita status de publicação). */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /* ---------------------------- Acessores ----------------------------- */

    /** Preço VIGENTE em centavos (promocional quando existir). */
    public function getEffectivePriceCentsAttribute(): int
    {
        $sale = $this->sale_price_cents;

        return ($sale !== null && $sale > 0 && $sale < $this->price_cents)
            ? (int) $sale
            : (int) $this->price_cents;
    }

    /** Está com estoque igual ou abaixo do mínimo (alerta do painel)? */
    public function getIsLowStockAttribute(): bool
    {
        return $this->stock <= $this->min_stock;
    }

    /* ---------------------------- Utilidades ---------------------------- */

    /**
     * URL da imagem: mantém caminhos relativos ao bundle Angular
     * ("images/product1.jpg") e retorna URLs do storage como caminho
     * absoluto da raiz ("/storage/..."), resolvido pela loja.
     */
    public function imageSrc(): ?string
    {
        return $this->image_path;
    }
}
