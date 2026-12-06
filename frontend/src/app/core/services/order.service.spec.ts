import { describe, it, expect, beforeEach } from 'vitest';
import { TestBed } from '@angular/core/testing';
import { provideZonelessChangeDetection } from '@angular/core';

import { OrderService, applyPaymentDiscount } from './order.service';
import { AuthService } from './auth.service';
import { ProductService } from './product.service';
import { CartItem } from '../models';

/** Aguarda a execução dos `effect()` de persistência (assíncronos no modo zoneless). */
const flushEffects = () => new Promise((r) => setTimeout(r, 10));

/**
 * Testes do OrderService.
 *
 * Cobrem a criação de pedidos (número DEMO, snapshot, persistência, baixa
 * de estoque) e as correções desta rodada:
 *  - 2.2: pedidos isolados por usuário (userId + currentUserOrders) e
 *         VALIDAÇÃO AGREGADA de estoque (soma de linhas repetidas do mesmo
 *         produto) — antes cada linha passava individualmente.
 *  - 2.4: o TOTAL é RECALCULADO pelo serviço a partir dos preços ATUAIS do
 *         catálogo (ignora o total enviado pelo componente e o snapshot) e
 *         aplica o desconto da forma de pagamento.
 *  - 2.3/2.7: carrinho vazio e estoque insuficiente rejeitam o pedido.
 */
describe('OrderService', () => {
  let service: OrderService;
  let products: ProductService;

  beforeEach(() => {
    localStorage.clear();
    TestBed.configureTestingModule({
      providers: [provideZonelessChangeDetection()],
    });
    service = TestBed.inject(OrderService);
    products = TestBed.inject(ProductService);
  });

  const sampleItems = (): CartItem[] => {
    const product = products.findById(1)!; // R$ 60,00 — estoque 12
    return [{ id: product.id, product: { ...product }, quantity: 2 }];
  };

  it('cria pedido com número DEMO, snapshot de itens e total', () => {
    // Correção 2.4: o total agora é recalculado pelo serviço (não enviado).
    const order = service.create(sampleItems(), 'boleto');
    expect(order).not.toBeNull();
    expect(order!.number).toMatch(/^DEMO-\d{6}$/);
    expect(order!.items).toHaveLength(1);
    expect(order!.items[0].quantity).toBe(2);
    // 18990 × 2 = 37980 centavos (boleto: sem desconto).
    expect(order!.totalCents).toBe(37980);
    expect(order!.paymentMethod).toBe('boleto');
  });

  it('aplica desconto de 5% no PIX ao calcular o total (correção 2.4/4)', () => {
    const order = service.create(sampleItems(), 'pix');
    // 37980 − 5% = 36081.
    expect(order!.totalCents).toBe(36081);
  });

  it('persiste o pedido em localStorage (sobrevive a reload)', async () => {
    service.create(sampleItems(), 'cartao');
    await flushEffects();
    const saved = JSON.parse(
      localStorage.getItem('c-vendas.orders.v1') ?? '[]',
    );
    expect(saved).toHaveLength(1);
    expect(saved[0].number).toMatch(/^DEMO-/);
  });

  it('decrementa o estoque do catálogo ao criar o pedido', () => {
    const before = products.findById(1)!.stock;
    service.create(sampleItems(), 'boleto');
    expect(products.findById(1)!.stock).toBe(before - 2);
  });

  it('usa o nome e o ID do usuário autenticado quando logado (correção 2.2)', () => {
    TestBed.inject(AuthService).login('demo@cvendas.local', 'senha-demo');
    const order = service.create(sampleItems(), 'pix');
    expect(order?.userName).toBe('Cliente Demo');
    expect(order?.userId).toBe(1);
  });

  it('pedido de convidado tem userId null (correção 2.2)', () => {
    const order = service.create(sampleItems(), 'boleto');
    expect(order?.userId).toBeNull();
    expect(order?.userName).toBe('Convidado');
  });

  it('histórico é ISOLADO por usuário — conta não vê pedido de conta (correção 2.2)', () => {
    const auth = TestBed.inject(AuthService);

    // Cliente Demo (id 1) faz um pedido.
    auth.login('demo@cvendas.local', 'senha-demo');
    service.create(sampleItems(), 'pix');

    // Ana (id 2, cadastrada na hora) faz outro pedido.
    auth.logout();
    auth.register({ name: 'Ana', email: 'ana@teste.com', password: '123456' });
    service.create(sampleItems(), 'boleto');

    // A lista GLOBAL mantém os dois (consistência do estoque simulado)...
    expect(service.orders()).toHaveLength(2);

    // ...mas cada usuário vê apenas os seus.
    expect(auth.userId()).toBe(2);
    expect(service.currentUserOrders()).toHaveLength(1);
    expect(service.currentUserOrders()[0].userId).toBe(2);
    expect(service.currentUserCount()).toBe(1);

    // Convidado não vê pedido de ninguém.
    auth.logout();
    expect(service.currentUserOrders()).toHaveLength(0);

    // Cliente Demo volta a ver apenas o dele.
    auth.login('demo@cvendas.local', 'senha-demo');
    expect(service.currentUserOrders()).toHaveLength(1);
    expect(service.currentUserOrders()[0].userName).toBe('Cliente Demo');
  });

  it('REJEITA o pedido inteiro quando um item não tem estoque (correção 2.7)', () => {
    const product = products.findById(1)!;
    const items: CartItem[] = [
      { id: product.id, product: { ...product }, quantity: product.stock + 5 },
    ];
    const stockBefore = product.stock;

    const order = service.create(items, 'cartao');

    expect(order).toBeNull();
    // Nada foi debitado nem persistido — o pedido é rejeitado por inteiro.
    expect(products.findById(1)!.stock).toBe(stockBefore);
    expect(service.orders()).toHaveLength(0);
  });

  it('REJEITA carrinho vazio — nunca cria pedido sem itens (correção 2.3)', () => {
    expect(service.create([], 'pix')).toBeNull();
    expect(service.orders()).toHaveLength(0);
  });

  it('stockIssues descreve qual item está sem estoque (correção 2.7)', () => {
    const product = products.findById(1)!;
    const items: CartItem[] = [
      { id: product.id, product: { ...product }, quantity: product.stock + 1 },
    ];
    const issues = service.stockIssues(items);
    expect(issues).toHaveLength(1);
    expect(issues[0]).toContain(product.title);
    expect(issues[0]).toContain('estoque');
  });

  it('formatDate exibe data em português', () => {
    const text = OrderService.formatDate('2026-11-30T12:00:00.000Z');
    expect(text).toMatch(/2026/);
  });

  // ---------- Correção 2.2: agregação de quantidades por produto ----------

  it('SOMA quantidades do mesmo produto em linhas diferentes antes de validar (correção 2.2)', () => {
    const product = products.findById(1)!; // estoque 12
    const items: CartItem[] = [
      { id: product.id, product: { ...product }, quantity: 8 },
      { id: product.id, product: { ...product }, quantity: 8 }, // total 16 > 12
    ];
    const stockBefore = product.stock;

    // Antes da correção, cada linha passava individualmente (8 ≤ 12) e o
    // pedido era aceito — vendendo 16 de um estoque de 12.
    const order = service.create(items, 'boleto');

    expect(order).toBeNull();
    expect(products.findById(1)!.stock).toBe(stockBefore); // nada debitado.
    expect(service.orders()).toHaveLength(0);
  });

  it('aceita duas linhas do mesmo produto cuja SOMA cabe no estoque (correção 2.2)', () => {
    const product = products.findById(1)!; // estoque 12
    const items: CartItem[] = [
      { id: product.id, product: { ...product }, quantity: 5 },
      { id: product.id, product: { ...product }, quantity: 4 }, // total 9 ≤ 12
    ];
    const stockBefore = product.stock;

    const order = service.create(items, 'boleto');

    expect(order).not.toBeNull();
    // Agregado em UM item com a quantidade total (9).
    expect(order!.items).toHaveLength(1);
    expect(order!.items[0].quantity).toBe(9);
    expect(products.findById(1)!.stock).toBe(stockBefore - 9);
  });

  // ---------- Correção 2.4: total recalculado pelo serviço ----------

  it('IGNORA o preço do snapshot e usa o PREÇO ATUAL do catálogo (correção 2.4)', () => {
    const product = products.findById(1)!; // R$ 60,00 = 6000 centavos
    // Snapshot adulterado: preço inflado para tentar burlar o total.
    const tampered: CartItem[] = [
      { id: product.id, product: { ...product, priceInCents: 999999 }, quantity: 2 },
    ];

    const order = service.create(tampered, 'boleto');

    expect(order).not.toBeNull();
    // Total usa o preço REAL (18990 × 2 = 37980), não o snapshot adulterado.
    expect(order!.totalCents).toBe(37980);
    expect(order!.items[0].priceInCents).toBe(18990);
  });

  it('applyPaymentDiscount aplica 5% no PIX e nada nas demais formas', () => {
    expect(applyPaymentDiscount(10000, 'pix')).toBe(9500);
    expect(applyPaymentDiscount(10000, 'cartao')).toBe(10000);
    expect(applyPaymentDiscount(10000, 'boleto')).toBe(10000);
  });
});
