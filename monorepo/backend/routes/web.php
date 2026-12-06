<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas web — C-Vendas
|--------------------------------------------------------------------------
|
| O frontend da loja é a SPA Angular 22, servida aqui em /shop (build
`ng build --base-href /shop/` publicado em public/shop). O painel
| administrativo Filament fica em /admin (mesmo backend, mesmo banco).
|
| Em desenvolvimento use dois processos:
|   - Loja:  `ng serve` (http://localhost:4200) consumindo a API deste backend;
|   - Painel: este próprio backend (http://localhost:8010/admin).
|
*/

// Redireciona a raiz do backend para a loja.
Route::get('/', fn () => redirect('/shop/'));

/*
 | SPA da loja: qualquer rota sob /shop que não seja um arquivo estático
 | existente cai no index.html do Angular (client-side routing).
 | Arquivos reais (JS/CSS/imagens) são servidos diretamente pelo servidor web.
 */
Route::get('/shop/{any?}', fn (string $any = '') => response()->file(public_path('shop/index.html')))
    ->where('any', '^(?!api).*$')
    ->name('shop.spa');
