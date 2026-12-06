import { Injectable, computed, inject, signal } from '@angular/core';

import { ApiService } from '../api/api.service';
import { apiState } from '../api/api-state';
import { TrackingResponse } from '../models/tracking.model';

/** Chave do cache local do último rastreamento consultado. */
const LAST_KEY = 'c-vendas.tracking.last.v1';

/**
 * Serviço de acompanhamento de entregas.
 *
 * Consulta `GET /api/v1/tracking/{codigo}` — aceita o CÓDIGO DE RASTREIO
 * (ex.: SS123456789BR) ou o NÚMERO DO PEDIDO (ex.: 10258). Quando o
 * backend está offline, exibe o último rastreamento em cache (se houver)
 * e informa claramente a indisponibilidade — nunca INVENTA movimentações.
 */
@Injectable({ providedIn: 'root' })
export class TrackingService {
  private readonly api = inject(ApiService);

  private readonly _result = signal<TrackingResponse | null>(null);
  private readonly _loading = signal(false);
  private readonly _error = signal<string | null>(null);
  private readonly _searched = signal(false);

  /** Resultado atual do rastreamento (null = sem consulta). */
  readonly result = this._result.asReadonly();
  readonly loading = this._loading.asReadonly();
  readonly error = this._error.asReadonly();
  /** Já foi feita alguma consulta nesta sessão? */
  readonly searched = this._searched.asReadonly();

  /** Backend online? (para feedback de modo na página) */
  readonly online = computed(() => apiState.isOnline());

  /** Último código consultado com sucesso (para "consultar de novo"). */
  lastCode(): string | null {
    try {
      return localStorage.getItem(LAST_KEY);
    } catch {
      return null;
    }
  }

  /**
   * Consulta o rastreamento por código de rastreio ou nº do pedido.
   */
  async lookup(code: string): Promise<void> {
    const clean = code.trim();
    if (!clean) return;

    this._loading.set(true);
    this._error.set(null);

    try {
      if (!apiState.isOnline()) {
        this._searched.set(true);
        this._error.set(
          'Servidor de rastreamento indisponível no momento. Tente novamente em instantes.',
        );
        return;
      }

      const response = await this.api.get<{ data: TrackingResponse }>(
        `/api/v1/tracking/${encodeURIComponent(clean)}`,
      );

      this._searched.set(true);

      if (!response?.data) {
        this._error.set(
          `Não encontramos nenhum envio com o código ${clean.toUpperCase()}. Confira e tente novamente.`,
        );
        return;
      }

      this._result.set(response.data);
      try {
        localStorage.setItem(LAST_KEY, clean);
      } catch {
        /* ignore */
      }
    } finally {
      this._loading.set(false);
    }
  }

  /** Limpa o resultado atual (voltar ao estado inicial da página). */
  clear(): void {
    this._result.set(null);
    this._error.set(null);
    this._searched.set(false);
  }
}
