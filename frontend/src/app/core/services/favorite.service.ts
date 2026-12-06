import { Injectable, computed, effect, inject, signal } from '@angular/core';
import { CartItem } from '../models';
import { AuthService } from './auth.service';
import { ProductService } from './product.service';

/**
 * Serviço de Favoritos — substitui o par `cart.addFavorite / removeFavorite`
 * do `cart.js` original, que usava `localStorage` (chave única `favorite`).
 *
 * Correção 3.2: favoritos agora são PARTICIONADOS POR USUÁRIO autenticado.
 * Antes, todo navegador compartilhava a mesma lista (problema em máquinas
 * compartilhadas). Agora a chave do localStorage é `c-vendas.favorites.<userId>`
 * e, quando o usuário desloga, a lista é recarregada para a do próximo login
 * (ou vazia se for convidado). Para uma loja real, favoritos devem ser
 * sincronizados com a conta no backend.
 */
@Injectable({ providedIn: 'root' })
export class FavoriteService {
  private readonly products = inject(ProductService);
  private readonly auth = inject(AuthService);

  /** Itens do usuário autenticado (vazio se deslogado). */
  private readonly _items = signal<CartItem[]>(this.loadFromStorage());

  readonly items = this._items.asReadonly();

  /** Contagem de favoritos — usada no badge do header. */
  readonly count = computed(() => this._items().length);

  /**
   * Quando o usuário autenticado muda (login/logout/troca de conta),
   * recarregamos os favoritos da chave correta do localStorage.
   */
  constructor() {
    effect(() => {
      // Lê o userId atual e, se mudou, recarrega do storage correspondente.
      const uid = this.auth.userId();
      this._items.set(this.loadFromStorageFor(uid));
    });

    // Persistência automática sempre que os favoritos mudam.
    effect(() => this.saveToStorage(this._items()));
  }

  /** Verifica se o produto está nos favoritos. */
  has(id: number): boolean {
    return this._items().some((i) => i.id === id);
  }

  /** Adiciona aos favoritos (equivalente a `cart.addFavorite`). */
  add(productId: number): void {
    if (this.has(productId)) return; // não duplica.
    const product = this.products.findById(productId);
    if (!product) return;
    this._items.update((items) => [
      ...items,
      { id: productId, product: { ...product }, quantity: 1 },
    ]);
  }

  /** Remove dos favoritos (equivalente a `cart.removeFavorite`). */
  remove(productId: number): void {
    this._items.update((items) => items.filter((i) => i.id !== productId));
  }

  /** Alterna favorito (adiciona se não existe, remove se existe). */
  toggle(productId: number): void {
    if (this.has(productId)) this.remove(productId);
    else this.add(productId);
  }

  // ----------------- Persistência particionada por usuário -----------------

  /** Chave do localStorage para o usuário atual (ou `c-vendas.favorites.guest`). */
  private storageKey(): string {
    const uid = this.auth.userId();
    return `c-vendas.favorites.${uid ?? 'guest'}`;
  }

  /** Carrega os favoritos da chave correspondente ao usuário atual. */
  private loadFromStorage(): CartItem[] {
    return this.loadFromStorageFor(this.auth.userId());
  }

  private loadFromStorageFor(userId: number | null): CartItem[] {
    if (typeof localStorage === 'undefined') return [];
    try {
      const key = `c-vendas.favorites.${userId ?? 'guest'}`;
      const raw = localStorage.getItem(key);
      if (!raw) return [];
      const parsed = JSON.parse(raw) as { id: number }[];
      return parsed
        .map((entry) => {
          const product = this.products.findById(entry.id);
          return product
            ? { id: entry.id, product: { ...product }, quantity: 1 }
            : null;
        })
        .filter((item): item is CartItem => item !== null);
    } catch {
      return [];
    }
  }

  private saveToStorage(items: CartItem[]): void {
    if (typeof localStorage === 'undefined') return;
    const compact = items.map((i) => ({ id: i.id }));
    try {
      localStorage.setItem(this.storageKey(), JSON.stringify(compact));
    } catch {
      /* quota cheia — ignorado */
    }
  }
}
