<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BrandResource;
use App\Http\Resources\V1\CategoryResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

/**
 * Categorias e marcas da sidebar da loja — com contagens calculadas
 * apenas sobre produtos PUBLICADOS.
 */
class TaxonomyController extends Controller
{
    /** Categorias ativas com contagem de produtos publicados. */
    public function categories(): JsonResponse
    {
        $counts = Product::published()
            ->selectRaw('category_id, count(*) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        $categories = Category::active()
            ->withCount(['products' => fn ($q) => $q->published()])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => CategoryResource::collection($categories),
        ]);
    }

    /** Marcas ativas com contagem de produtos publicados. */
    public function brands(): JsonResponse
    {
        $brands = Brand::active()
            ->withCount(['products' => fn ($q) => $q->published()])
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => BrandResource::collection($brands),
        ]);
    }
}
