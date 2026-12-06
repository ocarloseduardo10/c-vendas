<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Garante que apenas usuários com o papel (role) "admin" acessem a rota.
 *
 * Usado para proteger rotas administrativas da API REST. O painel Filament
 * usa a camada equivalente no AdminPanelProvider (authMiddleware).
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole('admin')) {
            abort(403, 'Acesso restrito a administradores.');
        }

        return $next($request);
    }
}
