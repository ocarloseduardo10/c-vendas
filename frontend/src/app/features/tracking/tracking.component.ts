import { ChangeDetectionStrategy, Component, computed, effect, inject, input, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';

import { apiState } from '../../core/api/api-state';
import { TrackingService } from '../../core/services/tracking.service';
import { IconComponent } from '../../shared/components/icon/icon.component';
import { RevealDirective } from '../../shared/directives/reveal.directive';

/**
 * Página "Acompanhe seu pedido" (`/rastreamento` e `/rastreamento/:codigo`).
 *
 * Consulta pública por CÓDIGO DE RASTREIO (ex.: SS123456789BR) ou Nº DO
 * PEDIDO (ex.: 10258). A linha do tempo reproduz o modelo comercial:
 *
 *   1) Pedido confirmado    (pagamento aprovado)
 *   2) Pedido preparado
 *   3) Objeto em trânsito
 *   4) Saiu para entrega
 *   5) Entregue
 *
 * Cada etapa exibe o texto da ÚLTIMA movimentação REAL recebida da
 * transportadora via webhook — a loja nunca inventa etapas, localizações
 * ou previsões. Layout responsivo (mobile-first) com histórico completo
 * de movimentações abaixo da linha do tempo.
 */
@Component({
  selector: 'app-tracking',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [FormsModule, RouterLink, IconComponent, RevealDirective],
  templateUrl: './tracking.component.html',
  styleUrl: './tracking.component.scss',
})
export class TrackingComponent {
  private readonly tracking = inject(TrackingService);

  /**
   * Código opcional vindo da URL (`/rastreamento/SS123456789BR`) via
   * `withComponentInputBinding` — dispara a consulta automaticamente
   * (mesmo fluxo dos e-mails de "pedido enviado").
   */
  readonly codigo = input<string | null>(null);

  /** Termo digitado no campo de consulta. */
  readonly code = signal('');

  /** Estado da loja (online/offline) — para aviso claro de indisponibilidade. */
  readonly apiMode = apiState.mode;

  readonly loading = this.tracking.loading;
  readonly error = this.tracking.error;
  readonly searched = this.tracking.searched;

  /** Resultado atual (null = nenhuma consulta bem-sucedida ainda). */
  readonly result = this.tracking.result;

  /** Badge de status com cor semântica (entregue = verde, atrasado = âmbar). */
  readonly statusTone = computed<'success' | 'warning' | 'active' | 'muted'>(() => {
    const r = this.result();
    if (!r) return 'muted';
    if (r.status === 'delivered') return 'success';
    if (r.isDelayed) return 'warning';
    if (r.status === 'exception' || r.status === 'failed' || r.status === 'canceled') {
      return 'warning';
    }
    return 'active';
  });

  /** Último código consultado com sucesso (pré-preenche o campo). */
  readonly lastCode = this.tracking.lastCode();

  /** Etapas da linha do tempo (do resultado atual). */
  readonly steps = computed(() => this.result()?.steps ?? []);

  /** Movimentações reais (mais recentes primeiro). */
  readonly events = computed(() => this.result()?.events ?? []);

  /** Existe resultado para mostrar? */
  readonly hasResult = computed(() => this.result() !== null);

  constructor() {
    // Pré-preenche com o último código consultado (ou o da URL) e consulta.
    effect(() => {
      const fromUrl = this.codigo();
      const initial = fromUrl ?? this.lastCode;
      if (initial) {
        this.code.set(initial);
        void this.tracking.lookup(initial);
      }
    });
  }

  /** Dispara a consulta. */
  search(): void {
    const value = this.code().trim();
    if (!value || this.loading()) return;
    void this.tracking.lookup(value);
  }

  /** Limpa a consulta e volta ao estado inicial. */
  reset(): void {
    this.tracking.clear();
    this.code.set('');
  }

  /** Data legível (pt-BR) a partir de ISO 8601; null se vazia. */
  formatDate(iso: string | null | undefined): string | null {
    if (!iso) return null;
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) return null;
    return date.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric' });
  }

  /** Data + hora legíveis a partir de ISO 8601. */
  formatDateTime(iso: string | null | undefined): string | null {
    if (!iso) return null;
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) return null;
    return date.toLocaleString('pt-BR', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  }

  /** Ícone de cada etapa da linha do tempo. */
  stepIcon(key: string): string {
    return {
      confirmed: 'check',
      prepared: 'package',
      in_transit: 'truck',
      out_for_delivery: 'truck',
      delivered: 'house',
    }[key] ?? 'check';
  }
}
