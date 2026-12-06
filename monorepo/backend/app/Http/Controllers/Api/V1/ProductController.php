<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Catálogo público da loja Angular.
 *
 * Só aparece o que o painel publicou: produtos ativos E publicados
 * (published_at <= agora) — quando um administrador cadastra um produto
 * no Filament e o publica, ele aparece na loja automaticamente.
 */
class ProductController extends Controller
{
    /**
     * Lista produtos publicados com filtros, busca, ordenação e paginação.
     *
     * Filtros: ?category=slug&brand=slug&search=termo&sort=price_asc|price_desc|newest
     *          &page=N&per_page=N (máx. 200 — usado pela loja para carregar o catálogo).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Product::query()
            ->published()
            ->with(['category', 'brand', 'images', 'variants']);

        if ($category = $request->query('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $category));
        }

        if ($brand = $request->query('brand')) {
            $query->whereHas('brand', fn ($q) => $q->where('slug', $brand));
        }

        if ($search = trim((string) $request->query('search'))) {
            $terms = mb_strtolower($search);
            $query->where(function ($q) use ($terms) {
                $q->whereRaw('lower(title) like ?', ["%{$terms}%"])
                    ->orWhereRaw('lower(description) like ?', ["%{$terms}%"])
                    ->orWhereRaw('lower(seo_keywords) like ?', ["%{$terms}%"])
                    ->orWhereHas('brand', fn ($b) => $b->whereRaw('lower(slug) like ?', ["%{$terms}%"]))
                    ->orWhereHas('category', fn ($c) => $c->whereRaw('lower(name) like ?', ["%{$terms}%"]));
            });
        }

        match ($request->query('sort')) {
            'price_asc' => $query->orderByRaw('coalesce(sale_price_cents, price_cents) asc'),
            'price_desc' => $query->orderByRaw('coalesce(sale_price_cents, price_cents) desc'),
            'newest' => $query->orderByDesc('published_at'),
            default => $query->orderBy('id'),
        };

        return ProductResource::collection(
            $query->paginate(min(200, max(1, (int) $request->integer('per_page', 24))))->withQueryString()
        );
    }

    /** Detalhe de um produto por ID ou slug. */
    public function show(string $idOrSlug): ProductResource
    {
        $product = Product::query()
            ->published()
            ->where(function ($q) use ($idOrSlug) {
                $q->where('id', (int) $idOrSlug)->orWhere('slug', $idOrSlug);
            })
            ->with(['category', 'brand', 'images', 'variants'])
            ->firstOrFail();

        return ProductResource::make($product);
    }

    /** Produtos relacionados (mesma categoria, depois mesma marca). */
    public function related(string $idOrSlug): AnonymousResourceCollection
    {
        $product = Product::query()
            ->published()
            ->where(function ($q) use ($idOrSlug) {
                $q->where('id', (int) $idOrSlug)->orWhere('slug', $idOrSlug);
            })
            ->firstOrFail();

        $related = Product::query()
            ->published()
            ->where('id', '!=', $product->id)
            ->where(function ($q) use ($product) {
                $q->where('category_id', $product->category_id)
                    ->orWhereHas('brand', fn ($b) => $b->where('id', $product->brand_id));
            })
            ->with(['category', 'brand', 'images', 'variants'])
            ->limit(4)
            ->get();

        return ProductResource::collection($related);
    }
}
