import { signal } from '@angular/core';

import { environment } from '../../../environments/environment';

/**
 * Estado de conexão da loja com o backend Laravel/Filament.
 *
 * A loja C-Vendas é uma SPA standalone: funciona SEM backend (catálogo
 * local/seed). Quando o backend responde, ela passa a consumir a MESMA
 * base de dados gerenciada pelo painel Filament — produtos publicados,
 * blog, pedidos, comentários, newsletter e rastreamento.
 *
 * Estados:
 *  - 'checking'  → sondagem inicial em andamento;
 *  - 'online'    → backend disponível (modo integrado);
 *  - 'offline'   → backend indisponível (modo standalone, catálogo local).
 */
export type ApiMode = 'checking' | 'online' | 'offline';

/** Chave do token Sanctum no localStorage. */
const TOKEN_KEY = 'c-vendas.api-token.v1';

/** Sinal global do modo de operação (atualizado pelo ApiService). */
const _mode = signal<ApiMode>('checking');

/** Token do usuário autenticado (Sanctum). */
const _token = signal<string | null>(restoreToken());

function restoreToken(): string | null {
  if (typeof localStorage === 'undefined') return null;
  try {
    return localStorage.getItem(TOKEN_KEY);
  } catch {
    return null;
  }
}

/** Estado global da integração com o backend. */
export const apiState = {
  /** Modo atual ('checking' | 'online' | 'offline'). */
  mode: _mode.asReadonly(),
  /** Backend online? (catálogo, blog e pedidos passam a usar a API). */
  isOnline: () => _mode() === 'online',
  /** Token Bearer do usuário (Sanctum) ou null. */
  token: _token.asReadonly(),
  hasToken: () => _token() !== null,

  setMode(mode: ApiMode): void {
    _mode.set(mode);
  },
  setToken(token: string | null): void {
    _token.set(token);
    if (typeof localStorage === 'undefined') return;
    try {
      if (token) localStorage.setItem(TOKEN_KEY, token);
      else localStorage.removeItem(TOKEN_KEY);
    } catch {
      /* quota/priv mode — token vale só para a sessão em memória */
    }
  },
};

/**
 * URL base da API (sem barra final). Em produção/same-origin: ''.
 * Sempre use `apiUrl('/v1/products')` para montar endpoints.
 */
export function apiUrl(path: string): string {
  const base = (environment.apiBaseUrl ?? '').replace(/\/+$/, '');
  const clean = path.startsWith('/') ? path : `/${path}`;
  return `${base}${clean}`;
}

/**
 * Resolve o caminho de uma imagem para exibição:
 *  - 'images/x.jpg' (bundle da loja) → devolve como está (relativa);
 *  - '/storage/x' (upload do painel) → prefixa a URL do backend quando
 *    a loja roda em origem diferente (dev); em same-origin devolve como está;
 *  - 'http(s)://...' (ex.: Unsplash) → devolve como está.
 */
export function apiAsset(path: string | null | undefined): string {
  if (!path) return '';
  if (/^https?:\/\//i.test(path)) return path;
  if (path.startsWith('/')) {
    // Mesma origem em produção; em dev, prefixa o backend.
    return environment.apiBaseUrl ? `${environment.apiBaseUrl}${path}` : path;
  }
  return path;
}
