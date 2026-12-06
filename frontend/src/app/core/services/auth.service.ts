import { Injectable, computed, effect, inject, signal } from '@angular/core';

import { User } from '../models';
import { SEED_USERS } from '../data/seed.data';
import { ApiService, ApiError } from '../api/api.service';
import { apiState } from '../api/api-state';

// Chaves versionadas (v2): a troca da conta de demonstração invalida qualquer
// dado legado salvo por versões anteriores no navegador — dados antigos de
// usuários de versões passadas nunca são carregados novamente.
const USER_KEY = 'c-vendas.user.v2'; // usuário autenticado (sessão local).
const USERS_KEY = 'c-vendas.users.v2'; // base mock de usuários cadastrados.

/**
 * Serviço de autenticação — mock do comportamento do Laravel:
 *  - `Auth::attempt(['email','password'])`  → `login(email, password)`
 *  - `RegisterController@register`           → `register({name,email,password})`
 *  - `Auth::logout()`                       → `logout()`
 *  - `Auth::check()` / `Auth::user()`       → `isAuthenticated` / `currentUser`
 *
 * AVISO IMPORTANTE DE SEGURANÇA
 * ----------------------------
 * Esta implementação é uma DEMONSTRAÇÃO local. Não deve ser usada em
 * produção por vários motivos:
 *
 *  1. As senhas são armazenadas em texto puro no localStorage. Em produção,
 *     o servidor deve armazenar apenas o hash (bcrypt/argon2) e NUNCA
 *     expor a senha para o frontend.
 *  2. A "prova" de autenticação é o objeto `user` no localStorage, que pode
 *     ser editado por qualquer pessoa via DevTools. Um authGuard Angular
 *     protege apenas a navegação da SPA; NÃO substitui autorização no
 *     servidor.
 *  3. Qualquer operação sensível (pagamento, pedido, alteração de conta)
 *     deve ser validada no backend com uma sessão real (cookie HttpOnly,
 *     Secure, SameSite + CSRF) — não confiando no estado do navegador.
 *  4. Não há proteção contra força bruta, rate-limit, expiração de sessão
 *     nem rotação de tokens.
 *
 * Correção 1.6b: a base de usuários mock agora é persistida em localStorage
 * (chave `c-vendas.users`), então usuários cadastrados sobrevivem a F5 e
 * podem fazer login novamente após recarregar a aplicação. Antes, o cadastro
 * adicionava a um signal em memória que sumia no reload — o usuário ficava
 * "autenticado" mas sua conta desaparecia, impossibilitando novo login.
 */
@Injectable({ providedIn: 'root' })
export class AuthService {
  /**
   * Banco mock de usuários. Inicializado a partir do seed + usuários
   * cadastrados persistidos em localStorage.
   */
  private readonly users = signal<User[]>(this.loadUsers());

  private readonly api = inject(ApiService);

  private readonly _currentUser = signal<User | null>(this.loadCurrentUser());

  /** Usuário autenticado atual (null se deslogado). Sem senha. */
  readonly currentUser = this._currentUser.asReadonly();

  /** Equivalente a `Auth::check()` do Laravel. */
  readonly isAuthenticated = computed(() => this._currentUser() !== null);

  /** Equivalente a `Auth::user()->name`. */
  readonly userName = computed(() => this._currentUser()?.name ?? null);

  /** ID do usuário autenticado (para particionar favoritos por usuário). */
  readonly userId = computed(() => this._currentUser()?.id ?? null);

  /** Administrador logado? A loja exibe o atalho para o painel Filament. */
  readonly isAdmin = computed(() => this._currentUser()?.is_admin === true);

  /**
   * Autenticado com TOKEN Sanctum (backend online)?
   * Pedidos e comentários feitos nesse modo são persistidos no servidor.
   */
  readonly apiAuthenticated = computed(() => apiState.hasToken());

  /**
   * Tenta logar com email + senha (modo offline/demonstração).
   *
   * Nenhuma credencial é fixada no código-fonte:
   *  - a conta de demonstração (seed) NÃO possui senha gravada — no modo
   *    offline aceita qualquer senha de 6+ caracteres (simulação local);
   *  - contas criadas pelo cadastro offline validam a própria senha (fica
   *    apenas no localStorage do navegador do usuário).
   *
   * A autenticação REAL acontece no backend via `loginAsync` (Sanctum).
   * @returns objeto igual ao do LoginController original: `{ step: 'true'|'false', redirect }`.
   */
  login(email: string, password: string): { step: 'true' | 'false'; redirect: string } {
    const found = this.users().find((u) => u.email.toLowerCase() === email.trim().toLowerCase());

    if (found) {
      const valid =
        found.password !== undefined
          ? found.password === password
          : password.trim().length >= 6;

      if (valid) {
        // Não persiste a senha no estado visível da UI.
        const safe: User = { id: found.id, name: found.name, email: found.email };
        this._currentUser.set(safe);
        return { step: 'true', redirect: '/account' };
      }
    }
    return { step: 'false', redirect: '/login' };
  }

  /**
   * Cadastra um novo usuário. Equivalente a `RegisterController@register`.
   * Persiste em localStorage para que o novo usuário sobreviva a recarregamentos.
   * @returns `{ status: 'OK' }` em caso de sucesso (igual ao original).
   * @throws Error em caso de e-mail já cadastrado ou senha curta.
   */
  register(data: { name: string; email: string; password: string }): { status: 'OK' } {
    const email = data.email.trim().toLowerCase();
    if (this.users().some((u) => u.email.toLowerCase() === email)) {
      throw new Error('E-mail já cadastrado.');
    }
    if (!data.name?.trim()) throw new Error('Nome é obrigatório.');
    if (data.password.length < 6) throw new Error('Senha deve ter no mínimo 6 caracteres.');

    const nextId = Math.max(0, ...this.users().map((u) => u.id)) + 1;
    const newUser: User = {
      id: nextId,
      name: data.name.trim(),
      email: data.email.trim(),
      password: data.password,
    };
    this.users.update((list) => [...list, newUser]);

    // Loga automaticamente após cadastro.
    this._currentUser.set({ id: newUser.id, name: newUser.name, email: newUser.email });
    return { status: 'OK' };
  }

  /** Equivalente a `Auth::logout()`. */
  logout(): void {
    // Revoga o token Sanctum no servidor (melhor esforço, sem bloquear a UI).
    if (apiState.hasToken()) {
      this.api.postQuiet('/api/v1/auth/logout', {});
    }
    apiState.setToken(null);
    this._currentUser.set(null);
  }

  /* -------------------- Integração com o backend -------------------- */

  /**
   * LOGIN integrado (usado pela tela de login).
   *
   * Com backend ONLINE: autentica contra a API Laravel (Sanctum), guarda
   * o token e retorna o usuário — a conta é a MESMA gerenciada no painel
   * Filament (a senha de demonstração local continua valendo offline).
   *
   * Com backend OFFLINE: cai no fluxo local (mock), mantendo a loja
   * utilizável de forma independente.
   *
   * @returns `{ ok: true }` ou `{ ok: false, message }` com o motivo.
   */
  async loginAsync(
    email: string,
    password: string,
  ): Promise<{ ok: true } | { ok: false; message: string }> {
    if (apiState.isOnline()) {
      try {
        const response = await this.api.post<{ token: string; user: User }>(
          '/api/v1/auth/login',
          { email, password },
        );

        if (response?.token) {
          apiState.setToken(response.token);
          const safe: User = {
            id: response.user.id,
            name: response.user.name,
            email: response.user.email,
            is_admin: response.user.is_admin === true,
          };
          this._currentUser.set(safe);
          return { ok: true };
        }
      } catch (error) {
        if (error instanceof ApiError && error.status === 422) {
          // Credenciais recusadas pelo servidor — mensagem oficial.
          return { ok: false, message: error.firstMessage() };
        }
        // qualquer outro erro (rede/5xx) → cai para o modo local abaixo
      }
    }

    // Fallback local (demonstração standalone).
    const result = this.login(email, password);
    return result.step === 'true'
      ? { ok: true }
      : { ok: false, message: 'Nome de usuário ou senha incorretos.' };
  }

  /**
   * CADASTRO integrado (usado pela tela de login).
   *
   * Com backend ONLINE: cria a conta NA API (a mesma base do painel) e já
   * autentica com token. Com backend OFFLINE: usa o cadastro local.
   *
   * @throws Error com a mensagem do servidor (ex.: "E-mail já cadastrado.").
   */
  async registerAsync(data: {
    name: string;
    email: string;
    password: string;
  }): Promise<{ status: 'OK' }> {
    if (apiState.isOnline()) {
      try {
        const response = await this.api.post<{ token: string; user: User }>(
          '/api/v1/auth/register',
          data,
        );

        if (response?.token) {
          apiState.setToken(response.token);
          this._currentUser.set({
            id: response.user.id,
            name: response.user.name,
            email: response.user.email,
            is_admin: response.user.is_admin === true,
          });
          return { status: 'OK' };
        }
      } catch (error) {
        if (error instanceof ApiError && error.status === 422) {
          throw new Error(error.firstMessage());
        }
        // rede/5xx → cai para o modo local
      }
    }

    return this.register(data);
  }

  constructor() {
    // Persiste o usuário autenticado e a base mock de usuários.
    effect(() => this.saveCurrentUser(this._currentUser()));
    effect(() => this.saveUsers(this.users()));
  }

  // ----------------- Persistência -----------------

  private loadCurrentUser(): User | null {
    if (typeof localStorage === 'undefined') return null;
    try {
      const raw = localStorage.getItem(USER_KEY);
      return raw ? (JSON.parse(raw) as User) : null;
    } catch {
      return null;
    }
  }

  private saveCurrentUser(user: User | null): void {
    if (typeof localStorage === 'undefined') return;
    if (user) localStorage.setItem(USER_KEY, JSON.stringify(user));
    else localStorage.removeItem(USER_KEY);
  }

  /** Carrega a base mock de usuários (seed + cadastrados persistidos). */
  private loadUsers(): User[] {
    if (typeof localStorage === 'undefined') return structuredClone(SEED_USERS) as User[];
    try {
      const raw = localStorage.getItem(USERS_KEY);
      if (!raw) return structuredClone(SEED_USERS) as User[];
      const saved = JSON.parse(raw) as User[];
      // Mescla: seed sempre presente + cadastrados (dedup por email).
      const seen = new Set<string>();
      const merged = [...(structuredClone(SEED_USERS) as User[]), ...saved].filter((u) => {
        const key = u.email.toLowerCase();
        if (seen.has(key)) return false;
        seen.add(key);
        return true;
      });
      return merged;
    } catch {
      return structuredClone(SEED_USERS) as User[];
    }
  }

  private saveUsers(users: User[]): void {
    if (typeof localStorage === 'undefined') return;
    try {
      localStorage.setItem(USERS_KEY, JSON.stringify(users));
    } catch {
      /* quota cheia — ignorado */
    }
  }
}
