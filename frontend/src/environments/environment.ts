/**
 * Ambiente de DESENVOLVIMENTO.
 *
 * apiBaseUrl: endereço do backend Laravel. Com `ng serve` a API roda em
 * http://localhost:8010 (php artisan serve --port=8010) — configure o CORS
 * no backend (FRONTEND_ORIGINS no .env).
 *
 * Quando a API está ONLINE, produtos, categorias, marcas, blog, pedidos,
 * comentários, newsletter e rastreamento vêm do backend (o mesmo dado
 * gerenciado pelo painel Filament). Quando OFFLINE, a loja continua
 * funcionando com o catálogo local (seed) — comportamento standalone.
 */
export const environment = {
  production: false,
  apiBaseUrl: 'http://localhost:8010',
};
