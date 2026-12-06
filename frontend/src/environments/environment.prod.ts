/**
 * Ambiente de PRODUÇÃO.
 *
 * apiBaseUrl VAZIO (string '') = a loja consome a API NA MESMA ORIGEM
 * (mesmo domínio/servidor — ex.: build publicado em public/shop do backend
 * Laravel ou atrás do mesmo proxy). Requisições relativas: /api/v1/...
 *
 * Se a loja for publicada em um DOMÍNIO DIFERENTE do backend, informe a
 * URL completa (ex.: 'https://api.cvendas.com.br') e libere-a no CORS do
 * backend (FRONTEND_ORIGINS no .env).
 */
export const environment = {
  production: true,
  apiBaseUrl: '',
};
