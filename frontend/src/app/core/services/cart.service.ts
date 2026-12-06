import { Injectable, computed, effect, inject, signal } from '@angular/core';
import { CartItem } from '../models';
import { AuthService } from './auth.service';
import { ProductService } from './product.service';

/** Chave do carrinho de CONVIDADO — mesma do `cart.js` original (sessionStorage). */
const GUEST_STORAGE_KEY = 'itens';

/** Prefixo da chave do carrinho de um usuário autenticado (u<id>). */
const USER_STORAGE_PREFIX = 'c-vendas.cart.u';

/** Quantidade máxima por item no carrinho (proteção contra valores absurdos). */
const MAX_QUANTITY = 99;

/**
 * Serviço de Carrinho — substitui o objeto `cart` (jQuery) do `cart.js`.
 *
 * Mantém o mesmo comportamento de base (chave `itens` em sessionStorage para
 * convidados, add/remove, contagem), porém com várias correções de qualidade:
 *
 *  - Quantidades sempre INTEIRAS e positivas (Math.trunc, clamp 1..MAX).
 *  - `setQuantity()` valida o valor ORIGINAL antes do clamp: `<= 0` remove o
 *    item (correção 2.6 — antes o clamp já normalizava para 1 e a condição
 *    `q < 1` nunca era verdadeira).
 *  - Limite máximo por item (`MAX_QUANTITY`) E pelo estoque disponível do
 *    produto (controle de estoque simulado do catálogo).
 *  - Estado imutável: nunca mutamos objetos internos do signal.
 *  - Preços consultados a partir do catálogo (`priceInCents`) em vez de
 *    snapshot.
 *  - `add()` retorna `true`/`false` para que a UI só mostre toast de sucesso
 *    quando o produto foi realmente adicionado.
 *
 * Correção 2.6 (isolamento por usuário): o carrinho deixou de ser único para
 * todo o navegador. Política EXPLÍCITA:
 *
 *  - CONVIDADO usa a chave original `itens` (compatível com versões
 *    anteriores).
 *  - USUÁRIO AUTENTICADO usa `c-vendas.cart.u<id>` — cada conta tem o seu.
 *  - NO LOGIN, o carrinho de convidado é MESCLADO no carrinho da conta
 *    (quantidades somadas, limitadas ao estoque) e a chave de convidado é
 *    limpa — o visitante não perde o que escolheu antes de entrar.
 *  - NO LOGOUT (ou troca de conta), o carrinho recarrega do estado do novo
 *    contexto — nada da conta anterior permanece visível.
 *
 * Importante: este serviço armazena dados localmente. Para uma loja real,
 * o carrinho (e principalmente os preços/estoque) deve ser validado no
 * servidor antes de criar o pedido.
 */
@Injectable({ providedIn: 'root' })
export class CartService {
  private readonly products = inject(ProductService);
  private readonly auth = inject(AuthService);

  private readonly _items = signal<CartItem[]>(this.loadFromStorage());

  /** ID do usuário observado no último efeito — para detectar login/logout. */
  private previousUserId: number | null = this.auth.userId();

  /** Itens do carrinho (somente leitura). */
  readonly items = this._items.asReadonly();

  /** Total de itens (somando quantidades) — usado no badge do header. */
  readonly count = computed(() =>
    this._items().reduce((sum, item) => sum + item.quantity, 0),
  );

  /** Total $ de todo o carrinho, em formato "R$ 0.000,00" (baseado em centavos). */
  readonly total = computed(() =>
    ProductService.formatBRL(this.totalCents()),
  );

  /** Total em CENTAVOS (inteiro) — base canônica para cálculos. */
  readonly totalCents = computed(() =>
    this._items().reduce(
      (acc, item) => acc + (item.product.priceInCents ?? 0) * item.quantity,
      0,
    ),
  );

  /**
   * Total numérico em REAIS (para cálculos como desconto PIX).
   */
  readonly totalNumber = computed(() =>
    ProductService.toReais(this.totalCents()),
  );

  /**
   * Estoque máximo permitido para um item (mínimo entre MAX_QUANTITY e o
   * estoque do produto).
   *
   * Correção 2.3: retorna 0 quando o produto está ESGOTADO (ou não existe)
   * — antes retornava 1 (limite mínimo), o que fazia um produto esgotado
   * voltar ao carrinho com quantidade 1 ao recuperar dados salvos. Os
   * chamadores (`setQuantity`, `loadFor`, `mergeGuestCartInto`) tratam o
   * limite 0 REMOVENDO o item em vez de fixá-lo em 1.
   */
  private limitFor(productId: number): number {
    const product = this.products.findById(productId);
    if (!product) return 0;
    return Math.max(0, Math.min(MAX_QUANTITY, product.stock));
  }

  /** Verifica se um produto está no carrinho (para destacar o botão, etc.). */
  has(id: number): boolean {
    return this._items().some((i) => i.id === id);
  }

  /**
   * Adiciona 1 unidade do produto ao carrinho, respeitando o estoque.
   * @returns `true` se adicionado; `false` se o produto não existe, está
   *   esgotado ou já atingiu o limite de estoque no carrinho.
   */
  add(productId: number): boolean {
    const product = this.products.findById(productId);
    if (!product) return false;
    if (product.stock <= 0) return false;

    const items = [...this._items()];
    const existing = items.find((i) => i.id === productId);
    if (existing) {
      if (existing.quantity >= this.limitFor(productId)) return false;
      const idx = items.indexOf(existing);
      items[idx] = {
        ...existing,
        quantity: clampInt(existing.quantity + 1, this.limitFor(productId)),
      };
    } else {
      // Snapshot do produto para exibição offline; totais usam priceInCents.
      items.push({ id: productId, product: { ...product }, quantity: 1 });
    }
    this._items.set(items);
    return true;
  }

  /** Remove o produto do carrinho (equivalente a `cart.removeCart`). */
  remove(productId: number): void {
    this._items.update((items) => items.filter((i) => i.id !== productId));
  }

  /**
   * Altera a quantidade manualmente (input controlado).
   *
   * Correção 2.6: o valor ORIGINAL é validado ANTES do clamp —
   * `quantity <= 0` remove o item. Antes, `clampInt()` normalizava para 1
   * e a condição `q < 1` nunca era verdadeira (código morto).
   *
   * Correção 2.3: se o produto está ESGOTADO (limite 0), o item é REMOVIDO
   * — um produto sem estoque não permanece no carrinho só porque o usuário
   * tentou ajustar a quantidade.
   */
  setQuantity(productId: number, quantity: number): void {
    if (!Number.isFinite(quantity)) return;

    if (quantity <= 0) {
      this.remove(productId);
      return;
    }

    const limit = this.limitFor(productId);
    if (limit <= 0) {
      // Produto esgotado/indisponível — remove do carrinho.
      this.remove(productId);
      return;
    }

    const q = Math.min(Math.max(Math.trunc(quantity), 1), limit);
    this._items.update((items) =>
      items.map((i) => (i.id === productId ? { ...i, quantity: q } : i)),
    );
  }

  /** Incrementa a quantidade (botão `+` do carrinho), respeitando o limite. */
  increment(productId: number): boolean {
    const item = this._items().find((i) => i.id === productId);
    if (!item) return false;
    const limit = this.limitFor(productId);
    if (item.quantity >= limit) return false;
    this._items.update((items) =>
      items.map((i) =>
        i.id === productId
          ? { ...i, quantity: clampInt(i.quantity + 1, limit) }
          : i,
      ),
    );
    return true;
  }

  /** Decrementa a quantidade (botão `-` do carrinho); se chegar a 0, remove. */
  decrement(productId: number): void {
    const item = this._items().find((i) => i.id === productId);
    if (!item) return;
    if (item.quantity <= 1) {
      this.remove(productId);
      return;
    }
    this._items.update((items) =>
      items.map((i) =>
        i.id === productId ? { ...i, quantity: i.quantity - 1 } : i,
      ),
    );
  }

  /** Esvazia o carrinho (usado após finalizar pagamento). */
  clear(): void {
    this._items.set([]);
  }

  /**
   * Recalcula o preço total de um item baseado em sua quantidade.
   * Usa `priceInCents` (inteiro) para evitar problemas de precisão.
   */
  itemTotal(item: CartItem): string {
    const cents = (item.product.priceInCents ?? 0) * item.quantity;
    return ProductService.formatBRL(cents);
  }

  constructor() {
    // IMPORTANTE (correção 2.6): a ordem de criação dos efeitos importa.
    // O efeito de troca de usuário roda ANTES do de persistência — assim o
    // carrinho da conta é lido da chave correta antes de qualquer gravação.
    effect(() => this.onUserIdChange(this.auth.userId()));

    // Persistência automática em sessionStorage sempre que o carrinho mudar.
    effect(() => this.saveToStorage(this._items()));
  }

  /**
   * Política de carrinho por usuário (correção 2.6).
   * - login (convidado → conta): mescla o carrinho de convidado no da conta.
   * - logout/troca direta de conta: recarrega o carrinho do novo contexto.
   */
  private onUserIdChange(userId: number | null): void {
    const previous = this.previousUserId;
    if (userId === previous) return; // nada mudou (inclui a execução inicial).
    this.previousUserId = userId;

    if (userId !== null && previous === null) {
      this.mergeGuestCartInto(userId);
    } else {
      this._items.set(this.loadFor(userId));
    }
  }

  /**
   * Mescla o carrinho de convidado no carrinho da conta que está entrando.
   * Quantidades do mesmo produto são SOMADAS e limitadas ao estoque — o
   * convidado não perde o que escolheu, e a conta não perde o que já tinha.
   * A chave de convidado é limpa após a mescla.
   *
   * Correção 2.3: produtos ESGOTADOS (limite 0) são descartados na mescla —
   * não faz sentido mesclar um item que não pode mais ser comprado.
   */
  private mergeGuestCartInto(userId: number): void {
    // Fonte do carrinho de convidado: o estado EM MEMÓRIA (sempre atual),
    // não o sessionStorage — o efeito de persistência pode ainda não ter
    // gravado a última alteração quando o login acontece.
    const guest = this._items();
    const account = this.loadFor(userId);

    if (guest.length === 0) {
      // Nada a mesclar: apenas carrega o carrinho da conta.
      this._items.set(account);
      return;
    }

    const merged = new Map<number, CartItem>();
    for (const item of [...account, ...guest]) {
      const limit = this.limitFor(item.id);
      if (limit <= 0) continue; // esgotado/indisponível — descarta na mescla.
      const existing = merged.get(item.id);
      if (existing) {
        existing.quantity = Math.min(existing.quantity + item.quantity, limit);
      } else {
        merged.set(item.id, {
          ...item,
          quantity: Math.min(item.quantity, limit),
        });
      }
    }

    this._items.set([...merged.values()]);
    this.clearStorageFor(null); // carrinho de convidado absorvido pela conta.
  }

  // ----------------- Persistência particionada por usuário -----------------

  /** Chave do sessionStorage para o usuário indicado (convidado = `itens`). */
  private storageKeyFor(userId: number | null): string {
    return userId === null ? GUEST_STORAGE_KEY : `${USER_STORAGE_PREFIX}${userId}`;
  }

  /** Carrega o carrinho do contexto atual (usuário autenticado ou convidado). */
  private loadFromStorage(): CartItem[] {
    return this.loadFor(this.auth.userId());
  }

  /**
   * Carrega e revalida o carrinho salvo para um determinado usuário.
   *
   * Correção 2.3:
   *  - CONSOLIDA IDs duplicados (soma as quantidades) — o storage legado
   *    podia conter o mesmo produto em mais de uma entrada, e cada linha
   *    era carregada separadamente.
   *  - REMOVE itens cujo produto não existe mais no catálogo.
   *  - REMOVE produtos ESGOTADOS (limite 0) — antes voltavam com quantidade
   *    1 porque o limite mínimo era 1.
   *  - REVALIDA cada quantidade contra o estoque ATUAL (ex.: o estoque
   *    diminuiu desde a última sessão).
   */
  private loadFor(userId: number | null): CartItem[] {
    if (typeof sessionStorage === 'undefined') return [];
    try {
      const raw = sessionStorage.getItem(this.storageKeyFor(userId));
      if (!raw) return [];
      const parsed = JSON.parse(raw) as { id: number; quantity?: unknown }[];

      // Consolida entradas duplicadas somando as quantidades.
      const aggregated = new Map<number, number>();
      for (const entry of parsed) {
        const rawQty =
          typeof entry.quantity === 'number' && Number.isFinite(entry.quantity)
            ? Math.trunc(entry.quantity)
            : 1;
        const qty = rawQty > 0 ? rawQty : 1;
        aggregated.set(entry.id, (aggregated.get(entry.id) ?? 0) + qty);
      }

      const result: CartItem[] = [];
      for (const [id, qty] of aggregated) {
        const product = this.products.findById(id);
        if (!product) continue; // remove itens inexistentes.
        const limit = this.limitFor(id);
        if (limit <= 0) continue; // remove produtos esgotados.
        const quantity = clampInt(qty, limit); // revalida contra o estoque atual.
        result.push({ id, product: { ...product }, quantity });
      }
      return result;
    } catch {
      return [];
    }
  }

  private saveToStorage(items: CartItem[]): void {
    if (typeof sessionStorage === 'undefined') return;
    // Salva apenas `{id, quantity}` — formato compacto e equivalente ao original.
    const compact = items.map((i) => ({ id: i.id, quantity: i.quantity }));
    try {
      sessionStorage.setItem(this.storageKeyFor(this.auth.userId()), JSON.stringify(compact));
    } catch {
      /* quota cheia — ignorado */
    }
  }

  /** Remove a chave de um contexto (usado após a mescla do convidado). */
  private clearStorageFor(userId: number | null): void {
    if (typeof sessionStorage === 'undefined') return;
    try {
      sessionStorage.removeItem(this.storageKeyFor(userId));
    } catch {
      /* ignorado */
    }
  }
}

/**
 * Garante que a quantidade seja um inteiro entre 1 e `max`.
 * - Trunca decimais (não arredonda para evitar comportamento surpresa).
 * - Valores fora da faixa são normalizados para os limites.
 * Chamadores que precisam distinguir "<= 0" devem testar o valor ORIGINAL
 * antes de clampar (ver `CartService.setQuantity`).
 */
function clampInt(value: number, max: number): number {
  const truncated = Math.trunc(value);
  if (!Number.isFinite(truncated)) return 1;
  return Math.min(Math.max(truncated, 1), max);
}
