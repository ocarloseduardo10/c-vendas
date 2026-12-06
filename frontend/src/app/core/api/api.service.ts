import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { firstValueFrom, timeout } from 'rxjs';

import { apiState, apiUrl } from './api-state';

/**
 * Cliente HTTP resiliente da API do backend Laravel.
 *
 * TODAS as respostas da API são "à prova de queda": em caso de erro de
 * rede/timeout/5xx o retorno é `null` e a loja continua no modo standalone
 * (catálogo local) — nenhuma tela quebra por indisponibilidade do backend.
 *
 * Erros de VALIDAÇÃO (422) e autenticação (401/403) são propagados como
 * `ApiError` para o chamador tratar (ex.: formulários de login/checkout).
 */

/** Tempo máximo de espera por resposta (ms) — depois disso, modo offline. */
const REQUEST_TIMEOUT_MS = 8000;

/** Erro de API com status e mensagens de validação do Laravel (422). */
export class ApiError extends Error {
  constructor(
    readonly status: number,
    /** Mensagens de validação por campo (formato Laravel). */
    readonly errors: Record<string, string[]> = {},
    message?: string,
  ) {
    super(message ?? 'Falha na comunicação com o servidor.');
    this.name = 'ApiError';
  }

  /** Primeira mensagem de validação disponível (para toasts). */
  firstMessage(): string {
    const first = Object.values(this.errors)[0];
    return first?.[0] ?? this.message;
  }
}

/** Resposta paginada do Laravel. */
export interface Paginated<T> {
  data: T[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}

@Injectable({ providedIn: 'root' })
export class ApiService {
  private readonly http = inject(HttpClient);

  constructor() {
    this.probe();
  }

  /**
   * Sonda a API uma vez no boot: decide se a loja opera integrada (online)
   * ou standalone (offline). Usa /api/v1/categories — endpoint leve e público.
   */
  private probe(): void {
    firstValueFrom(
      this.http.get<unknown>(apiUrl('/api/v1/categories')).pipe(timeout(REQUEST_TIMEOUT_MS)),
    )
      .then(() => apiState.setMode('online'))
      .catch(() => apiState.setMode('offline'));
  }

  /** GET que nunca lança (retorna null em falha de rede). */
  async get<T>(path: string): Promise<T | null> {
    if (apiState.mode() === 'offline') return null;
    try {
      return await firstValueFrom(
        this.http.get<T>(apiUrl(path)).pipe(timeout(REQUEST_TIMEOUT_MS)),
      );
    } catch {
      return null;
    }
  }

  /**
   * POST com erros de validação normalizados.
   * Lança ApiError (422/401/403/404/5xx com corpo) ou retorna null em
   * falha de rede — o chamador decide o fallback.
   */
  async post<T>(path: string, body: unknown): Promise<T | null> {
    try {
      return await firstValueFrom(
        this.http.post<T>(apiUrl(path), body).pipe(timeout(REQUEST_TIMEOUT_MS)),
      );
    } catch (error) {
      throw this.toApiError(error);
    }
  }

  /**
   * POST que nunca lança (usado por melhorias progressivas: comentários,
   * newsletter — quando o backend está fora, a loja segue com o modo local).
   */
  async postQuiet<T>(path: string, body: unknown): Promise<T | null> {
    try {
      return await this.post<T>(path, body);
    } catch {
      return null;
    }
  }

  private toApiError(error: unknown): ApiError {
    if (error instanceof ApiError) return error;

    // HttpErrorResponse do Angular: { status, error: { message, errors } }.
    if (
      typeof error === 'object' &&
      error !== null &&
      'status' in error &&
      'error' in error
    ) {
      const { status } = error as { status: number };
      const body = (error as { error: unknown }).error;

      const laravelErrors =
        isRecord(body) && isRecord(body['errors'])
          ? (body['errors'] as Record<string, string[]>)
          : {};

      const message =
        isRecord(body) && typeof body['message'] === 'string'
          ? body['message']
          : undefined;

      return new ApiError(status, laravelErrors, message);
    }

    return new ApiError(0, {}, 'Servidor indisponível.');
  }
}

/** Type guard simples para objetos. */
function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null;
}
