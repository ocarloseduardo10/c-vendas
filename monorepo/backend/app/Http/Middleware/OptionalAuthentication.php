<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autenticação OPCIONAL: se um token Bearer válido estiver presente, o
 * usuário fica autenticado; se ausente/inválida, a rota segue como visitante.
 *
 * Usado, por exemplo, em comentários de produtos: cliente logado publica
 * direto, visitante vai para moderação.
 */
class OptionalAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->bearerToken()) {
            try {
                // Guard sanctum: token inválido NÃO derruba a rota pública.
                $user = auth('sanctum')->user();
            } catch (AuthenticationException) {
                $user = null;
            }

            if ($user !== null) {
                // Expõe o usuário ao request (request->user() usa o guard padrão).
                $request->setUserResolver(fn () => $user);
            }
        }

        return $next($request);
    }
}
