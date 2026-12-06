<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BlogPostResource;
use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Blog público da loja — apenas posts PUBLICADOS aparecem aqui.
 * Posts criados no painel Filament ficam visíveis na loja somente
 * quando marcados como publicados.
 */
class BlogController extends Controller
{
    /** Lista posts publicados (filtro opcional por ?tag= e ?search=). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = BlogPost::query()->published()->orderByDesc('published_at');

        if ($tag = trim((string) $request->query('tag'))) {
            $query->where('tag', $tag);
        }

        if ($search = mb_strtolower(trim((string) $request->query('search')))) {
            $query->where(function ($q) use ($search) {
                $q->whereRaw('lower(title) like ?', ["%{$search}%"])
                    ->orWhereRaw('lower(excerpt) like ?', ["%{$search}%"]);
            });
        }

        return BlogPostResource::collection($query->paginate(min(50, max(1, $request->integer('per_page', 12))))->withQueryString());
    }

    /** Todas as tags em uso (para o filtro de tags do blog melhorado). */
    public function tags(): \Illuminate\Http\JsonResponse
    {
        $tags = BlogPost::query()
            ->published()
            ->whereNotNull('tag')
            ->distinct()
            ->orderBy('tag')
            ->pluck('tag');

        return response()->json(['data' => $tags]);
    }

    /** Detalhe de um post por slug. */
    public function show(string $slug): BlogPostResource
    {
        $post = BlogPost::query()->published()->where('slug', $slug)->firstOrFail();

        return BlogPostResource::make($post);
    }
}
