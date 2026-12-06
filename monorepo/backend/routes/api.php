<?php

use App\Http\Controllers\Api\LogisticsWebhookController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BlogController;
use App\Http\Controllers\Api\V1\CommentController;
use App\Http\Controllers\Api\V1\NewsletterController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\TaxonomyController;
use App\Http\Controllers\Api\V1\TrackingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API REST — C-Vendas (consumida pela loja Angular 22)
|--------------------------------------------------------------------------
|
| Contrato: tudo que a loja Angular lê/escreve passa por aqui. O painel
| administrativo (Filament) usa os MESMOS dados — um único banco.
|
| Autenticação: token Bearer pessoal (Laravel Sanctum) para clientes.
| Rate-limit: 'api' (120/min) nas rotas públicas, 'auth' (10/min) no login.
|
*/

Route::prefix('v1')->group(function (): void {
    /* ---------------------------- Autenticação --------------------------- */
    Route::prefix('auth')->middleware('throttle:auth')->group(function (): void {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
    });

    Route::prefix('auth')->middleware(['auth:sanctum', 'active'])->group(function (): void {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });

    /* ------------------ Catálogo público (loja Angular) ------------------ */
    Route::middleware(['throttle:api'])->group(function (): void {
        // Produtos publicados + filtros/busca/paginação.
        Route::get('products', [ProductController::class, 'index']);
        Route::get('products/related/{idOrSlug}', [ProductController::class, 'related']);
        Route::get('products/{idOrSlug}', [ProductController::class, 'show']);

        // Categorias e marcas da sidebar (com contagens).
        Route::get('categories', [TaxonomyController::class, 'categories']);
        Route::get('brands', [TaxonomyController::class, 'brands']);

        // Blog público.
        Route::get('blog/posts', [BlogController::class, 'index']);
        Route::get('blog/tags', [BlogController::class, 'tags']);
        Route::get('blog/posts/{slug}', [BlogController::class, 'show']);

        // Comentários de produto (leitura pública; escrita opcionalmente autenticada).
        Route::get('products/{product}/comments', [CommentController::class, 'index']);
        Route::post('products/{product}/comments', [CommentController::class, 'store'])
            ->middleware('auth.optional');

        // Newsletter.
        Route::post('newsletter', [NewsletterController::class, 'store']);

        // Acompanhamento de entrega (público, por código).
        Route::get('tracking/{code}', [TrackingController::class, 'show']);
    });

    /* ----------------------- Pedidos do cliente -------------------------- */
    Route::prefix('orders')->middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function (): void {
        Route::get('/', [OrderController::class, 'index']);
        Route::post('/', [OrderController::class, 'store']);
        Route::get('{number}', [OrderController::class, 'show']);

        // Pré-validação de cupom no carrinho/checkout.
        Route::post('coupon/validate', [OrderController::class, 'validateCoupon']);
    });
});

/* ----------------------------------------------------------------------------
| Webhooks logísticos (assinatura HMAC-SHA256 por transportadora)
| POST /api/webhooks/logistics/{carrier}
| -------------------------------------------------------------------------- */
Route::post('webhooks/logistics/{carrier}', LogisticsWebhookController::class)
    ->middleware('throttle:webhooks')
    ->name('webhooks.logistics');
