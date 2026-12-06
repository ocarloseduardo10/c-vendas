<?php


return [

    /*
    |--------------------------------------------------------------------------
    | CORS padrão restritivo — C-Vendas
    |--------------------------------------------------------------------------
    |
    | Apenas os domínios listados em FRONTEND_ORIGINS (env) podem consumir a
    | API. Nunca use "*" em produção: a API expõe endpoints autenticados via
    | Bearer token (Sanctum) e o painel depende de cookies de sessão.
    |
    */

    'paths' => ['api/*', 'storage/*', 'images/*', 'shop/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    // Origens permitidas: lidas do env, separadas por vírgula.
    // Em desenvolvimento: http://localhost:4200 (ng serve) e :3000 (proxy).
    'allowed_origins' => array_filter(array_map(
        'trim',
        explode(',', env('FRONTEND_ORIGINS', 'http://localhost:4200'))
    )),

    // Nenhum wildcard de origem.
    'allowed_origins_patterns' => [],

    // Cabeçalhos comuns exigidos por SPA (Authorization p/ Bearer token).
    'allowed_headers' => [
        'Accept',
        'Authorization',
        'Content-Type',
        'X-Requested-With',
        'X-XSRF-TOKEN',
    ],

    'exposed_headers' => [
        'X-RateLimit-Limit',
        'X-RateLimit-Remaining',
    ],

    'max_age' => 3600,

    // Cookies de sessão NÃO são usados pela API da loja (usa Bearer token);
    // o painel Filament fica no MESMO domínio do backend.
    'supports_credentials' => false,

];
