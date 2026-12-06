<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\OptionalAuthentication;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Apelidos de middleware usados nas rotas.
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'active' => EnsureUserIsActive::class,
            'auth.optional' => OptionalAuthentication::class,
        ]);

        // Corrige o path sob o servidor embutido do PHP quando a URL
        // atravessa um arquivo estático (ex.: SPA em public/shop/) —
        // no-op em Apache/Nginx. PREPENDED para rodar antes de tudo.
        $middleware->prepend(\App\Http\Middleware\FixStaticScriptName::class);

        // A API REST é pública na internet: rate-limit por grupo em
        // RouteServiceProvider-like configurado em routes/api.php
        // (throttle:api / throttle:webhooks).
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Toda resposta de erro de rota /api/* é sempre JSON, sem vazar stack traces.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // CSRF inválido (Filament/forms da web): volta com erro genérico.
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Sessão expirada ou token CSRF inválido.',
                ], Response::HTTP_FORBIDDEN);
            }
        });

        // Erros de autenticação da API com corpo previsível.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Não autenticado.',
                ], Response::HTTP_UNAUTHORIZED);
            }
        });

        // Acesso negado (policies) → 403 JSON na API.
        $exceptions->render(function (AuthorizationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Acesso negado.',
                ], Response::HTTP_FORBIDDEN);
            }
        });

        // Modelos não encontrados → 404 JSON consistente.
        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Recurso não encontrado.',
                ], Response::HTTP_NOT_FOUND);
            }
        });

        // Rate limit estourado → mensagem clara.
        $exceptions->render(function (TooManyRequestsHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Muitas requisições. Tente novamente em instantes.',
                ], Response::HTTP_TOO_MANY_REQUESTS);
            }
        });
    })->create();
