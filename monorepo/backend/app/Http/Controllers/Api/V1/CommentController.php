<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreCommentRequest;
use App\Http\Resources\V1\CommentResource;
use App\Models\Comment;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

/**
 * Comentários (reviews) de produtos.
 *
 * Clientes LOGADOS publicam direto; visitantes vão para moderação
 * (is_approved = false) — decisão antifraude do painel.
 */
class CommentController extends Controller
{
    /** Comentários aprovados de um produto. */
    public function index(Product $product): JsonResponse
    {
        $comments = Comment::query()
            ->where('product_id', $product->id)
            ->where('is_approved', true)
            ->latest()
            ->get();

        return response()->json(['data' => CommentResource::collection($comments)]);
    }

    /** Publica um comentário (auth opcional). */
    public function store(StoreCommentRequest $request, Product $product): JsonResponse
    {
        $user = $request->user();

        $comment = Comment::create([
            'product_id' => $product->id,
            'user_id' => $user?->id,
            // Autenticado usa o nome da conta; visitante informa o próprio.
            'name' => $user?->name ?? $request->string('name')->trim(),
            'text' => $request->string('text')->trim(),
            'is_approved' => $user !== null,
        ]);

        return response()->json([
            'data' => CommentResource::make($comment),
            'message' => $user
                ? 'Comentário publicado!'
                : 'Comentário enviado! Aparecerá após a moderação.',
        ], 201);
    }
}
