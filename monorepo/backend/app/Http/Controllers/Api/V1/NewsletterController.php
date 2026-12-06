<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreNewsletterRequest;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;

/**
 * Newsletter do rodapé da loja.
 */
class NewsletterController extends Controller
{
    public function store(StoreNewsletterRequest $request): JsonResponse
    {
        $subscriber = NewsletterSubscriber::firstOrCreate([
            'email' => $request->string('email')->lower()->trim(),
        ]);

        return response()->json([
            'message' => $subscriber->wasRecentlyCreated
                ? 'Inscrição confirmada. Obrigado!'
                : 'Você já está inscrito na nossa newsletter.',
        ], 201);
    }
}
