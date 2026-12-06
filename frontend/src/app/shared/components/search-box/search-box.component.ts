import { Component, computed, inject, signal } from '@angular/core';
import { Router } from '@angular/router';

import { ProductService } from '../../../core/services';

/**
 * Caixa de pesquisa com autocomplete — substitui o `easyAutocomplete`
 * do jQuery original (`#search-product` no `script.js`).
 *
 * - Digita → `ProductService.search()` retorna sugestões por título,
 *   descrição, marca OU categoria (busca ampliada).
 * - Clica em uma sugestão → navega para `/product-details/:id`.
 * - Enter → navega para `/list-products?q=...` (listagem filtrada).
 *
 * Acessibilidade (correção 3): padrão ARIA combobox completo — navegação
 * por setas entre as sugestões, `aria-activedescendant` aponta a opção
 * ativa, Enter escolhe a sugestão ativa (ou submete o termo), Escape
 * fecha e as opções expostas têm `aria-selected`.
 *
 * UI reativa via Signals, sem RxJS para manter simples.
 */
@Component({
  selector: 'app-search-box',
  standalone: true,
  imports: [],
  templateUrl: './search-box.component.html',
  styleUrls: ['./search-box.component.scss'],
})
export class SearchBoxComponent {
  private readonly products = inject(ProductService);
  private readonly router = inject(Router);

  /** Termo de busca controlado (input reativo). */
  readonly term = signal('');

  /** Sinal de dropdown aberto. */
  readonly open = signal(false);

  /** Índice da sugestão ATIVA (-1 = nenhuma) — navegação por setas. */
  readonly activeIndex = signal(-1);

  /** Sugestões computadas a partir do termo (máx 6). */
  readonly suggestions = computed(() => {
    const q = this.term().trim().toLowerCase();
    if (!q) return [];
    return this.products.search(q).slice(0, 6);
  });

  /**
   * `id` da opção ativa (para `aria-activedescendant`) — null quando não
   * há sugestão ativa ou o dropdown está fechado.
   */
  readonly activeSuggestionId = computed<string | null>(() => {
    const index = this.activeIndex();
    if (index < 0 || !this.open()) return null;
    const suggestion = this.suggestions()[index];
    return suggestion ? `search-option-${suggestion.id}` : null;
  });

  /** Atualiza termo e controla abertura do dropdown. */
  onInput(value: string): void {
    this.term.set(value);
    this.activeIndex.set(-1); // novo termo → nenhuma sugestão ativa.
    this.open.set(value.trim().length > 0);
  }

  /**
   * Navegação por teclado no padrão combobox (correção 3):
   * ↑/↓ movem a sugestão ativa, Enter escolhe (ou submete), Escape fecha.
   */
  onKeydown(event: KeyboardEvent): void {
    const suggestions = this.suggestions();

    if (event.key === 'Escape') {
      this.close();
      return;
    }

    if (!this.open() || suggestions.length === 0) return;

    switch (event.key) {
      case 'ArrowDown':
        event.preventDefault();
        this.activeIndex.update((i) => (i + 1) % suggestions.length);
        break;
      case 'ArrowUp':
        event.preventDefault();
        this.activeIndex.update((i) =>
          i <= 0 ? suggestions.length - 1 : i - 1,
        );
        break;
      case 'Enter':
        event.preventDefault();
        if (this.activeIndex() >= 0) {
          this.onPick(suggestions[this.activeIndex()].id);
        } else {
          this.onSubmit();
        }
        break;
    }
  }

  /** Enter → navega para listagem filtrada. */
  onSubmit(): void {
    const q = this.term().trim();
    if (!q) return;
    this.close();
    this.router.navigate(['/list-products'], { queryParams: { q } });
  }

  /** Ao escolher uma sugestão, navega para os detalhes. */
  onPick(id: number): void {
    this.close();
    this.activeIndex.set(-1);
    this.term.set('');
    this.router.navigate(['/product-details', id]);
  }

  /** Fecha o dropdown. */
  close(): void {
    this.open.set(false);
    this.activeIndex.set(-1);
  }

  /** Esconde as sugestões ao perder foco (com delay p/ permitir clique). */
  onBlur(): void {
    setTimeout(() => this.close(), 150);
  }

  /** Helper exposto ao template para formatar preços em centavos. */
  formatPrice(priceInCents: number): string {
    return ProductService.formatBRL(priceInCents);
  }
}
