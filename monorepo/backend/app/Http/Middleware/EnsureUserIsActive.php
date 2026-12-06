<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloqueia contas de cliente desativadas (banimento/cancelamento)
 * de continuarem usando a API com tokens já emitidos.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->is_active === false) {
            // Revoga todos os tokens Sanctum da conta desativada.
            $user->tokens()->delete();

            return response()->json([
                'message' => 'Sua conta está desativada. Fale com o suporte.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
