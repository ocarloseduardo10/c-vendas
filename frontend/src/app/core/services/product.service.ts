import { Injectable, computed, inject, signal } from '@angular/core';
import { Product, Brand, Category } from '../models';
import { Order } from '../models/order.model';
import {
  SEED_PRODUCTS,
  RECOMMENDED_IDS,
  SEED_BRANDS,
  SEED_CATEGORIES,
} from '../data/seed.data';
import { ApiService } from '../api/api.service';
import { apiState } from '../api/api-state';

/** Chave de persistência dos pedidos (compartilhada com o OrderService). */
export const ORDERS_STORAGE_KEY = 'c-vendas.orders.v1';

/**
 * Serviço responsável pelo catálogo de produtos.
 *
 * Quando o backend Laravel/Filament está ONLINE, o catálogo vem da API
 * (`GET /api/v1/products`) — produtos publicados no painel aparecem na
 * loja automaticamente. Quando OFFLINE, usa o seed local (modo
 * standalone) — a loja nunca fica sem catálogo.
 *
 * Centraliza:
 *  - Catálogo (read-only signal) com estoque real do backend.
 *  - Categorias comerciais e marcas (computadas do catálogo ativo).
 *  - Itens recomendados (resolvidos a partir de IDs reais do catálogo).
 *  - Busca por título, descrição, marca E categoria.
 *  - Helpers de formatação de preço baseados em CENTAVOS (inteiros).
 */
@Injectable({ providedIn: 'root' })
export class ProductService {
  private readonly api = inject(ApiService);

  /** Catálogo completo (signal imutável do ponto de vista externo). */
  private readonly _products = signal<Product[]>(
    this.restoreStockFromOrders(structuredClone(SEED_PRODUCTS)),
  );

  /** Catálogo em modo somente-leitura exposto para a UI. */
  readonly products = this._products.asReadonly();

  constructor() {
    void this.loadFromApi();
  }

  /**
   * Substitui o catálogo pelos produtos PUBLICADOS no painel Filament
   * (backend online). Mantém o seed quando a API não responde.
   */
  private async loadFromApi(): Promise<void> {
    if (!apiState.isOnline() && apiState.mode() === 'offline') return;

    const response = await this.api.get<{
      data: Record<string, unknown>[];
    }>('/api/v1/products?per_page=100&sort=newest');

    if (!response?.data?.length) return;

    const products: Product[] = response.data
      .map((raw): Product | null => {
        const id = raw['id'] as number;
        const title = raw['title'] as string;
        if (!id || !title) return null;
        const salePrice = raw['salePriceInCents'] as number | null;
        const fullPrice =
          (raw['originalPriceInCents'] as number | undefined) ??
          (raw['priceInCents'] as number) ??
          0;
        const priceInCents = salePrice ?? fullPrice;
        return {
          id,
          categorySlug: (raw['categorySlug'] as string) ?? '',
          img: (raw['img'] as string) ?? '',
          priceInCents,
          listPriceInCents: salePrice !== null && fullPrice > priceInCents ? fullPrice : undefined,
          price: (raw['price'] as string) ?? '',
          title,
          description: (raw['description'] as string) ?? '',
          brand: (raw['brand'] as string) ?? '',
          state: (raw['state'] as Product['state']) ?? '',
          stock: (raw['stock'] as number) ?? 0,
        };
      })
      .filter((p): p is Product => p !== null);

    if (products.length > 0) {
      this._products.set(products);
    }
  }

  /** Recarrega o catálogo a partir do backend (após mudanças no painel). */
  async refresh(): Promise<void> {
    await this.loadFromApi();
  }

  /**
   * Itens recomendados — resolvidos a partir de IDs reais do catálogo.
   */
  readonly recommended = computed<Product[]>(() => {
    const all = this._products();
    return RECOMMENDED_IDS.map((id) => all.find((p) => p.id === id)).filter(
      (p): p is Product => p !== undefined,
    );
  });

  /**
   * Categorias comerciais com contagem de produtos.
   *
   * Correção 2.5: as categorias agora são um modelo independente (id, slug,
   * nome) e NÃO coincidem com as marcas. Uma categoria agrupa produtos
   * "do mesmo tipo" (Camisas, Vestidos...) independentemente da marca.
   */
  readonly categories = computed<Category[]>(() => {
    const counts = new Map<string, number>();
    for (const p of this._products()) {
      counts.set(p.categorySlug, (counts.get(p.categorySlug) ?? 0) + 1);
    }
    return SEED_CATEGORIES.map((c) => ({
      ...c,
      count: counts.get(c.slug) ?? 0,
    }));
  });

  /**
   * Marcas dinâmicas — contagem calculada a partir do catálogo.
   * Inclui TODAS as marcas presentes no catálogo, não apenas as do seed.
   */
  readonly brands = computed<Brand[]>(() => {
    const counts = new Map<string, number>();
    for (const p of this._products()) {
      counts.set(p.brand, (counts.get(p.brand) ?? 0) + 1);
    }
    // Começa com as marcas fixas do seed (mesma ordem original),
    // depois adiciona marcas do catálogo que não estão no seed.
    const result: Brand[] = SEED_BRANDS.map((b) => ({
      ...b,
      count: counts.get(b.slug) ?? 0,
    }));
    for (const [slug, count] of counts) {
      if (!result.some((b) => b.slug === slug)) {
        result.push({ slug, label: this.slugToLabel(slug), count });
      }
    }
    return result;
  });

  /** Converte um slug em rótulo legível (ex.: `dolce-e-cabbana` → `Dolce E Cabbana`). */
  private slugToLabel(slug: string): string {
    return slug
      .split('-')
      .map((w) => w.charAt(0).toUpperCase() + w.slice(1))
      .join(' ');
  }

  /** Retorna o nome exibível de uma categoria a partir do slug. */
  categoryName(slug: string): string {
    const cat = this.categories().find((c) => c.slug === slug);
    return cat ? cat.name : this.slugToLabel(slug);
  }

  /**
   * Aplica ao catálogo inicial a baixa de estoque acumulada dos pedidos de
   * demonstração persistidos (mantém estoque e histórico consistentes
   * entre recarregamentos). Nunca deixa o estoque negativo.
   */
  private restoreStockFromOrders(products: Product[]): Product[] {
    if (typeof localStorage === 'undefined') return products;
    try {
      const raw = localStorage.getItem(ORDERS_STORAGE_KEY);
      if (!raw) return products;
      const orders = JSON.parse(raw) as Order[];
      if (!Array.isArray(orders)) return products;

      const sold = new Map<number, number>();
      for (const order of orders) {
        for (const item of order.items ?? []) {
          sold.set(item.id, (sold.get(item.id) ?? 0) + item.quantity);
        }
      }
      if (sold.size === 0) return products;
      return products.map((p) => ({
        ...p,
        stock: Math.max(0, p.stock - (sold.get(p.id) ?? 0)),
      }));
    } catch {
      return products;
    }
  }

  /**
   * Lista todos os produtos (equivalente a `Products::all()`)
   * ou filtra por CATEGORIA (campo `categorySlug`).
   * Para filtrar por marca, use `listByBrand()` — os filtros são
   * independentes desde a separação categorias × marcas.
   */
  listByCategory(categoria?: string | null): Product[] {
    const all = this._products();
    if (!categoria || categoria === 'all') {
      return [...all];
    }
    return all.filter((p) => p.categorySlug === categoria);
  }

  /**
   * Lista produtos filtrando por MARCA (campo `brand`).
   * Filtro independente de `listByCategory()`.
   */
  listByBrand(brand?: string | null): Product[] {
    const all = this._products();
    if (!brand || brand === 'all') {
      return [...all];
    }
    return all.filter((p) => p.brand === brand);
  }

  /** Equivalente a `Products::find($id)` da API. Retorna undefined se não existe. */
  findById(id: number): Product | undefined {
    return this._products().find((p) => p.id === id);
  }

  /**
   * Busca por título, descrição, marca E categoria (nome ou slug).
   * Antes a busca considerava apenas o título; agora um termo como
   * "gucci" ou "vestido" encontra o produto por qualquer campo relevante.
   */
  search(query: string): Product[] {
    const q = query.trim().toLowerCase();
    if (!q) return [];
    return this._products().filter((p) => {
      const haystack = [
        p.title,
        p.description,
        p.brand,
        this.slugToLabel(p.brand),
        p.categorySlug,
        this.categoryName(p.categorySlug),
      ]
        .join(' ')
        .toLowerCase();
      return haystack.includes(q);
    });
  }

  /**
   * Produtos relacionados — prioriza a MESMA CATEGORIA (agora real) e,
   * se faltarem itens para completar a vitrine, complementa com produtos
   * da mesma marca. Nunca inclui o próprio produto nem duplicatas.
   */
  related(productId: number, limit = 4): Product[] {
    const product = this.findById(productId);
    if (!product) return [];
    const seen = new Set<number>([productId]);
    const byCategory = this._products().filter(
      (p) => p.categorySlug === product.categorySlug && !seen.has(p.id),
    );
    for (const p of byCategory) seen.add(p.id);
    const byBrand = this._products().filter(
      (p) => p.brand === product.brand && !seen.has(p.id),
    );
    return [...byCategory, ...byBrand].slice(0, limit);
  }

  /**
   * Decrementa o estoque de um produto (simulação local, usada quando um
   * pedido de demonstração é concluído).
   *
   * Correção 2.2: NUNCA deixa o estoque negativo. Antes, quantidades acima
   * do estoque eram silenciosamente "clampeadas" com `Math.max(0, ...)`,
   * permitindo vender mais do que existia. Agora a operação REJEITA
   * (`false`) quando a quantidade excede o estoque disponível — sem alterar
   * o catálogo. O `OrderService` valida a quantidade TOTAL agregada por
   * produto antes de tentar a baixa, e rejeita o pedido inteiro se algum
   * decremento falhar.
   *
   * Correção 2.7: aceita SOMENTE quantidades inteiras e positivas —
   * quantidades negativas (que AUMENTAVAM o estoque), decimais ou não
   * finitas são rejeitadas com `false`. Use `incrementStock()` para
   * restaurar estoque (rollback do pedido).
   *
   * @returns `true` se o estoque foi decrementado; `false` se a quantidade
   *   é inválida, o produto não existe ou o estoque é insuficiente.
   */
  decrementStock(productId: number, quantity: number): boolean {
    if (!Number.isInteger(quantity) || quantity <= 0) return false;

    const product = this.findById(productId);
    if (!product) return false;
    if (product.stock < quantity) return false; // correção 2.2 — não clampa.

    this._products.update((list) =>
      list.map((p) =>
        p.id === productId ? { ...p, stock: p.stock - quantity } : p,
      ),
    );
    return true;
  }

  /**
   * Restaura (incrementa) o estoque de um produto — o inverso de
   * `decrementStock()`.
   *
   * Usado pelo `OrderService` para fazer ROLLBACK da baixa de estoque quando
   * um decremento no meio de um pedido falha (correção 2.2 — baixa atômica:
   * ou todos os itens são debitados, ou nenhum).
   *
   * Aceita apenas quantidades inteiras e positivas; nunca deixa o estoque
   * negativo (só soma). Retorna `false` se a quantidade é inválida ou o
   * produto não existe.
   */
  incrementStock(productId: number, quantity: number): boolean {
    if (!Number.isInteger(quantity) || quantity <= 0) return false;
    const product = this.findById(productId);
    if (!product) return false;
    this._products.update((list) =>
      list.map((p) =>
        p.id === productId ? { ...p, stock: p.stock + quantity } : p,
      ),
    );
    return true;
  }

  // ----------------------------------------------------------------
  // Helpers de preço (baseados em centavos — inteiros)
  // ----------------------------------------------------------------

  /**
   * Formata um valor em CENTAVOS para o padrão "R$ 89,90".
   * Use sempre `priceInCents` do produto.
   *
   * @example ProductService.formatBRL(8990) // "R$ 89,90"
   */
  static formatBRL(priceInCents: number): string {
    const safe = Number.isFinite(priceInCents) ? Math.round(priceInCents) : 0;
    return (safe / 100).toLocaleString('pt-BR', {
      style: 'currency',
      currency: 'BRL',
    });
  }

  /**
   * Converte centavos para reais (número decimal). Útil para ordenação.
   * @example ProductService.toReais(8990) // 89.9
   */
  static toReais(priceInCents: number): number {
    return (Number.isFinite(priceInCents) ? Math.round(priceInCents) : 0) / 100;
  }

  /**
   * Converte reais em centavos (inteiro). Útil para entrada de usuário.
   * @example ProductService.toCents(89.9) // 8990
   */
  static toCents(reais: number): number {
    return Math.round((Number.isFinite(reais) ? reais : 0) * 100);
  }
}
