import { describe, it, expect, beforeEach } from 'vitest';
import { TestBed } from '@angular/core/testing';
import { provideZonelessChangeDetection } from '@angular/core';

import { CartService } from './cart.service';
import { AuthService } from './auth.service';
import { ProductService } from './product.service';
import { Product } from '../models';

/** Aguarda a execução dos `effect()` de persistência (assíncronos no modo zoneless). */
const flushEffects = () => new Promise((r) => setTimeout(r, 10));

/**
 * Testes do CartService.
 *
 * Cobrem a correção 2.6 da rodada anterior (setQuantity remove o item quando
 * o valor ORIGINAL é <= 0), o controle de estoque e a correção 2.6 DESTA
 * rodada: política de carrinho por usuário com mescla do convidado no login.
 */
describe('CartService', () => {
  let service: CartService;

  beforeEach(() => {
    // localStorage também precisa ser limpo: o AuthService persiste o usuário
    // autenticado e, sem isso, o teste seguinte começaria JÁ LOGADO.
    sessionStorage.clear();
    localStorage.clear();
    TestBed.configureTestingModule({
      providers: [provideZonelessChangeDetection()],
    });
    service = TestBed.inject(CartService);
    service.clear();
  });

  /** Produto 1 do seed: estoque 12. */
  const product1 = (): Product | undefined =>
    TestBed.inject(ProductService).findById(1);

  it('adiciona produto existente ao carrinho', () => {
    expect(service.add(1)).toBe(true);
    expect(service.count()).toBe(1);
    expect(service.has(1)).toBe(true);
  });

  it('recusa produto inexistente (retorna false, sem toast de sucesso na UI)', () => {
    expect(service.add(9999)).toBe(false);
    expect(service.count()).toBe(0);
  });

  it('recusa produto esgotado (produto 9 do seed tem stock 0)', () => {
    expect(service.add(9)).toBe(false);
    expect(service.has(9)).toBe(false);
  });

  it('limite de estoque impede adicionar além do disponível', () => {
    const stock = product1()!.stock; // 12
    for (let i = 0; i < stock + 5; i++) {
      service.add(1);
    }
    expect(service.count()).toBe(stock);
  });

  describe('setQuantity — correção 2.6', () => {
    it('REMOVE o item quando a quantidade original é 0', () => {
      service.add(1);
      service.setQuantity(1, 0);
      expect(service.has(1)).toBe(false);
    });

    it('REMOVE o item quando a quantidade original é negativa', () => {
      service.add(1);
      service.setQuantity(1, -3);
      expect(service.has(1)).toBe(false);
    });

    it('TRUNCA valores decimais (não arredonda)', () => {
      service.add(1);
      service.setQuantity(1, 2.9);
      const item = service.items().find((i) => i.id === 1);
      expect(item?.quantity).toBe(2);
    });

    it('respeita o estoque máximo do produto', () => {
      service.add(1);
      service.setQuantity(1, 9999);
      const item = service.items().find((i) => i.id === 1);
      expect(item?.quantity).toBe(product1()!.stock);
    });

    it('ignora valores não finitos (NaN/Infinity)', () => {
      service.add(1);
      service.setQuantity(1, NaN);
      service.setQuantity(1, Infinity);
      const item = service.items().find((i) => i.id === 1);
      expect(item?.quantity).toBe(1);
    });
  });

  it('decrement remove o item ao chegar em 0', () => {
    service.add(1);
    service.decrement(1);
    expect(service.has(1)).toBe(false);
  });

  it('persistência compacta em sessionStorage (chave "itens")', async () => {
    service.add(1);
    service.setQuantity(1, 3);
    await flushEffects();
    const raw = sessionStorage.getItem('itens');
    expect(raw).toBe(JSON.stringify([{ id: 1, quantity: 3 }]));
  });

  it('total em centavos soma preço × quantidade', () => {
    // Produto 1: R$ 189,90 = 18990 centavos × 2 = 37980
    service.add(1);
    service.setQuantity(1, 2);
    expect(service.totalCents()).toBe(37980);
  });

  describe('política de carrinho por usuário (correção 2.6 desta rodada)', () => {
    it('convidado usa a chave "itens"; conta usa chave própria', async () => {
      service.add(1);
      await flushEffects();
      expect(sessionStorage.getItem('itens')).toBe(JSON.stringify([{ id: 1, quantity: 1 }]));

      TestBed.inject(AuthService).login('demo@cvendas.local', 'senha-demo');
      await flushEffects();

      // Item do convidado foi preservado (mesclado na conta)...
      expect(service.has(1)).toBe(true);
      // ...a chave de convidado foi limpa...
      expect(sessionStorage.getItem('itens')).toBeNull();
      // ...e o carrinho passou a persistir na chave da conta.
      expect(sessionStorage.getItem('c-vendas.cart.u1')).toBe(
        JSON.stringify([{ id: 1, quantity: 1 }]),
      );
    });

    it('MESCLA o carrinho de convidado com o da conta no login (soma)', async () => {
      // A conta do Cliente Demo já tinha 2 unidades do produto 1 (sessão anterior).
      sessionStorage.setItem(
        'c-vendas.cart.u1',
        JSON.stringify([{ id: 1, quantity: 2 }]),
      );
      // O convidado adiciona 1 unidade antes de entrar.
      service.add(1);
      expect(service.count()).toBe(1);

      TestBed.inject(AuthService).login('demo@cvendas.local', 'senha-demo');
      await flushEffects();

      const item = service.items().find((i) => i.id === 1);
      expect(item?.quantity).toBe(3); // 2 da conta + 1 do convidado
    });

    it('limita a mescla ao estoque disponível do produto', async () => {
      // Conta tinha 10 unidades; convidado adiciona 3 (estoque do produto 1: 12).
      sessionStorage.setItem(
        'c-vendas.cart.u1',
        JSON.stringify([{ id: 1, quantity: 10 }]),
      );
      service.add(1);
      service.add(1);
      service.add(1);

      TestBed.inject(AuthService).login('demo@cvendas.local', 'senha-demo');
      await flushEffects();

      const item = service.items().find((i) => i.id === 1);
      expect(item?.quantity).toBe(12); // min(10 + 3, estoque 12)
    });

    it('logout devolve o carrinho de convidado (vazio após a mescla)', async () => {
      service.add(1);
      const auth = TestBed.inject(AuthService);

      auth.login('demo@cvendas.local', 'senha-demo');
      await flushEffects();
      expect(service.count()).toBe(1); // item do convidado mesclado

      auth.logout();
      await flushEffects();
      expect(service.count()).toBe(0); // nada da conta permanece visível

      // O carrinho da conta continua salvo para o próximo login.
      expect(sessionStorage.getItem('c-vendas.cart.u1')).toContain('"id":1');
    });
  });

  describe('recuperação do carrinho — correção 2.3', () => {
    /**
     * Os testes abaixo simulam um carrinho salvo na chave da conta e
     * disparam a recuperação via login (o `loadFor` é chamado na mescla).
     * Antes da correção, produtos esgotados voltavam com quantidade 1.
     */
    const loginToRecover = async (accountStorage: unknown): Promise<void> => {
      sessionStorage.setItem(
        'c-vendas.cart.u1',
        JSON.stringify(accountStorage),
      );
      TestBed.inject(AuthService).login('demo@cvendas.local', 'senha-demo');
      await flushEffects();
    };

    it('DESCARTA produto esgotado ao recuperar (antes voltava com qtd 1)', async () => {
      // Produto 9: stock 0 (esgotado). Produto 1: stock 12.
      await loginToRecover([{ id: 9, quantity: 2 }, { id: 1, quantity: 5 }]);
      const items = service.items();
      expect(items.find((i) => i.id === 9)).toBeUndefined();
      const p1 = items.find((i) => i.id === 1);
      expect(p1).toBeDefined();
      expect(p1!.quantity).toBe(5);
    });

    it('REMOVE itens cujo produto não existe mais no catálogo', async () => {
      await loginToRecover([{ id: 9999, quantity: 2 }, { id: 1, quantity: 1 }]);
      const items = service.items();
      expect(items.find((i) => i.id === 9999)).toBeUndefined();
      expect(items.find((i) => i.id === 1)).toBeDefined();
    });

    it('CONSOLIDA IDs duplicados somando as quantidades', async () => {
      await loginToRecover([
        { id: 1, quantity: 3 },
        { id: 1, quantity: 4 },
      ]);
      const matches = service.items().filter((i) => i.id === 1);
      expect(matches).toHaveLength(1);
      expect(matches[0].quantity).toBe(7);
    });

    it('REVALIDA a quantidade contra o estoque atual (clamp)', async () => {
      // Produto 1: estoque 12. Salvar 50 → deve virar 12.
      await loginToRecover([{ id: 1, quantity: 50 }]);
      expect(service.items().find((i) => i.id === 1)!.quantity).toBe(12);
    });
  });
});
