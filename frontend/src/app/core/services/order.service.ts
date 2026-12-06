import { Injectable, computed, effect, inject, signal } from '@angular/core';

import { CartItem } from '../models';
import { Order, OrderItem } from '../models/order.model';
import { AuthService } from './auth.service';
import { ORDERS_STORAGE_KEY, ProductService } from './product.service';

/**
 * Desconto aplicado ao pagar via PIX (5%). Centralizado aqui para que o
 * cálculo do desconto viva no SERVIÇO de pedidos (correção 2.4/4) e não apenas
 * no componente visual — o componente apenas espelha este valor para preview.
 */
export const PIX_DISCOUNT_RATE = 0.05;

/**
 * Aplica o desconto da forma de pagamento sobre um total em CENTAVOS.
 *  - PIX: 5% de desconto.
 *  - Cartão / boleto: sem desconto.
 *
 * Exportado para que o componente de pagamento mostre o MESMO valor que o
 * serviço vai gravar no pedido (correção 2.4 — o total nunca é confiado ao
 * componente).
 */
export function applyPaymentDiscount(
  totalCents: number,
  paymentMethod: Order['paymentMethod'],
): number {
  if (paymentMethod === 'pix') {
    return Math.round(totalCents * (1 - PIX_DISCOUNT_RATE));
  }
  return totalCents;
}

/**
 * Serviço de pedidos (demonstração local).
 *
 * Antes desta implementação o checkout gerava apenas um número solto em
 * memória — nada era persistido e o usuário não tinha histórico. Agora cada
 * "pedido simulado" é gravado no localStorage com snapshot dos itens e pode
 * ser consultado na página Minha Conta.
 *
 * Correção 2.2: cada pedido carrega o `userId` de quem o criou e o histórico
 * exibido em "Minha Conta" é FILTRADO pelo usuário autenticado — duas pessoas
 * no mesmo navegador não veem mais os pedidos uma da outra.
 *
 * Correção 2.2 (ESTOQUE): quantidades do MESMO produto em linhas diferentes
 * são SOMADAS antes de validar o estoque — antes cada linha passava
 * individualmente pela comparação e o pedido era aceito mesmo somando mais
 * do que o estoque. A baixa de estoque agora é ATÔMICA: se um único
 * decremento falhar, o pedido inteiro é rejeitado (com rollback) e nada é
 * persistido.
 *
 * Correção 2.4 (TOTAL): o serviço NÃO confia mais no total enviado pelo
 * componente. Ele consulta os PREÇOS ATUAIS do catálogo, recalcula os
 * subtotais a partir das quantidades agregadas e aplica o desconto conforme
 * a forma de pagamento. Em produção essa responsabilidade deve ficar no
 * backend — nunca no cliente.
 *
 * Correção 2.7: `create()` confere previamente o estoque de TODOS os itens e
 * rejeita o pedido inteiro (retorna `null`) se um único item estiver
 * insuficiente — a baixa de estoque só acontece com o pedido aprovado.
 *
 * AVISO: continua sendo uma simulação — não há servidor, pagamento ou
 * transação real. O número `DEMO-XXXXXX` não existe fora do navegador.
 */
@Injectable({ providedIn: 'root' })
export class OrderService {
  private readonly auth = inject(AuthService);
  private readonly products = inject(ProductService);

  private readonly _orders = signal<Order[]>(this.loadOrders());

  /** Pedidos (mais recente primeiro). */
  readonly orders = this._orders.asReadonly();

  /** Total de pedidos na lista global. */
  readonly count = computed(() => this._orders().length);

  /**
   * Pedidos do USUÁRIO AUTENTICADO (correção 2.2).
   *
   * A lista global (`orders`) continua existindo para consistência do
   * estoque simulado, mas a UI da conta deve usar esta versão filtrada —
   * visitantes (userId null) não veem pedidos de ninguém.
   */
  readonly currentUserOrders = computed(() => {
    const userId = this.auth.userId();
    if (userId === null) return [];
    return this._orders().filter((order) => order.userId === userId);
  });

  /** Total de pedidos do usuário autenticado (painel da conta). */
  readonly currentUserCount = computed(() => this.currentUserOrders().length);

  constructor() {
    effect(() => this.saveOrders(this._orders()));
  }

  /**
   * Soma as quantidades de cada produto (por id) no carrinho.
   *
   * Correção 2.2: o `stockIssues()` antigo conferia cada linha
   * individualmente, então duas linhas do MESMO produto (8 + 8) passavam
   * mesmo quando o estoque (12) era insuficiente para a soma (16). Aqui
   * agregamos antes de comparar.
   *
   * Quantidades inválidas (não-inteiras ou <= 0) contribuem com 0 — o
   * `stockIssues()` sinaliza o problema separadamente pela linha original.
   */
  private aggregateQuantities(items: CartItem[]): Map<number, number> {
    const quantities = new Map<number, number>();
    for (const item of items) {
      const q =
        Number.isInteger(item.quantity) && item.quantity > 0 ? item.quantity : 0;
      quantities.set(item.id, (quantities.get(item.id) ?? 0) + q);
    }
    return quantities;
  }

  /**
   * Confere o estoque de TODOS os itens de um carrinho.
   *
   * Correção 2.2: as quantidades do MESMO produto são SOMADAS antes de
   * comparar com o estoque — duas linhas do mesmo produto não podem mais
   * "passar" individualmente e estourar o estoque no total.
   *
   * Correção 2.7: um único item insuficiente rejeita o pedido inteiro —
   * a UI usa estas mensagens para avisar o usuário ANTES de iniciar o
   * processamento.
   *
   * @returns lista de problemas (vazia quando tudo está disponível).
   */
  stockIssues(items: CartItem[]): string[] {
    const issues: string[] = [];

    // Linhas com quantidade inválida (não-inteira ou <= 0).
    for (const item of items) {
      if (!Number.isInteger(item.quantity) || item.quantity <= 0) {
        issues.push(`Quantidade inválida para "${item.product.title}".`);
      }
    }

    // Estoque agregado por produto (correção 2.2).
    const quantities = this.aggregateQuantities(items);
    for (const [id, totalQty] of quantities) {
      if (totalQty <= 0) continue;
      const product = this.products.findById(id);
      if (!product) {
        const snap = items.find((i) => i.id === id)?.product.title ?? `produto ${id}`;
        issues.push(`"${snap}" não está mais disponível.`);
        continue;
      }
      if (product.stock < totalQty) {
        issues.push(
          `"${product.title}": apenas ${product.stock} em estoque (solicitado ${totalQty}).`,
        );
      }
    }
    return issues;
  }

  /**
   * Cria um pedido de demonstração a partir dos itens do carrinho.
   *
   * Correção 2.4 (TOTAL): o total NÃO vem mais do componente. O serviço
   * consulta os PREÇOS ATUAIS do catálogo, soma os subtotais das quantidades
   * agregadas e aplica o desconto da forma de pagamento. O snapshot do
   * produto no pedido também usa os dados atuais (título, imagem, preço).
   *
   * Correção 2.2 (ESTOQUE): valida a quantidade TOTAL agregada por produto
   * antes de qualquer efeito colateral. A baixa de estoque é ATÔMICA — se
   * um único decremento falhar, os já aplicados são restaurados (rollback)
   * e o pedido é rejeitado por inteiro (retorna `null`), nada é persistido.
   *
   * Correção 2.2 (usuário): o pedido registra o `userId` do usuário autenticado.
   *
   * Limpar o carrinho continua sendo responsabilidade do CHAMADOR (o
   * componente de pagamento chama `cart.clear()` após a confirmação).
   */
  create(items: CartItem[], paymentMethod: Order['paymentMethod']): Order | null {
    if (items.length === 0) return null;
    if (this.stockIssues(items).length > 0) return null;

    // Agrega quantidades por produto (corrige 2.2) e recalcula com PREÇO
    // ATUAL do catálogo (corrige 2.4 — não confia no snapshot nem no total
    // enviado pelo componente).
    const quantities = this.aggregateQuantities(items);
    const orderItems: OrderItem[] = [];
    let subtotalCents = 0;
    for (const [id, qty] of quantities) {
      const product = this.products.findById(id);
      // stockIssues já validou existência/estoque; defensivamente rejeita.
      if (!product) return null;
      orderItems.push({
        id: product.id,
        title: product.title,
        img: product.img,
        priceInCents: product.priceInCents,
        quantity: qty,
      });
      subtotalCents += product.priceInCents * qty;
    }
    const totalCents = applyPaymentDiscount(subtotalCents, paymentMethod);

    const order: Order = {
      // Sufixo claro de demonstração para não confundir com número real.
      number: 'DEMO-' + Date.now().toString().slice(-6),
      createdAt: new Date().toISOString(),
      items: orderItems,
      totalCents,
      paymentMethod,
      userId: this.auth.userId(),
      userName: this.auth.userName() ?? 'Convidado',
    };

    // Baixa de estoque ATÔMICA (correção 2.2): se QUALQUER decremento falhar,
    // restaura os já aplicados e rejeita o pedido inteiro (nada persistido).
    const decremented: { id: number; qty: number }[] = [];
    let allOk = true;
    for (const [id, qty] of quantities) {
      if (!this.products.decrementStock(id, qty)) {
        allOk = false;
        break;
      }
      decremented.push({ id, qty });
    }
    if (!allOk) {
      for (const { id, qty } of decremented) {
        this.products.incrementStock(id, qty);
      }
      return null;
    }

    this._orders.update((list) => [order, ...list]);
    return order;
  }

  /** Formata a data ISO do pedido para exibição pt-BR. */
  static formatDate(iso: string): string {
    const d = new Date(iso);
    return d.toLocaleString('pt-BR', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  }

  // ----------------- Persistência -----------------

  private loadOrders(): Order[] {
    if (typeof localStorage === 'undefined') return [];
    try {
      const raw = localStorage.getItem(ORDERS_STORAGE_KEY);
      if (!raw) return [];
      const parsed = JSON.parse(raw);
      return Array.isArray(parsed) ? (parsed as Order[]) : [];
    } catch {
      return [];
    }
  }

  private saveOrders(orders: Order[]): void {
    if (typeof localStorage === 'undefined') return;
    try {
      localStorage.setItem(ORDERS_STORAGE_KEY, JSON.stringify(orders));
    } catch {
      /* quota cheia — ignorado */
    }
  }
}
