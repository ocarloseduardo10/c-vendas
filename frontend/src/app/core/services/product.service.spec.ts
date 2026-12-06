import { describe, it, expect, beforeEach } from 'vitest';
import { TestBed } from '@angular/core/testing';
import { provideZonelessChangeDetection } from '@angular/core';

import { ProductService } from './product.service';
/**
 * Testes do ProductService — categorias × marcas (correção 2.5),
 * busca ampliada, relacionados e estoque.
 */
describe('ProductService', () => {
  let service: ProductService;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideZonelessChangeDetection()],
    });
    service = TestBed.inject(ProductService);
  });

  it('nenhum produto tem categorySlug igual à marca (correção 2.5)', () => {
    const conflitos = service
      .products()
      .filter((p) => p.categorySlug === p.brand);
    expect(conflitos).toEqual([]);
  });

  it('todas as categorias dos produtos existem no modelo de categorias', () => {
    const slugs = new Set(service.categories().map((c) => c.slug));
    for (const p of service.products()) {
      expect(slugs.has(p.categorySlug)).toBe(true);
    }
  });

  it('categorias têm id, slug e nome + contagem correta', () => {
    const vestidos = service.categories().find((c) => c.slug === 'vestidos');
    expect(vestidos).toBeDefined();
    expect(vestidos!.id).toBeGreaterThan(0);
    expect(vestidos!.name).toBe('Vestidos');
    // Produtos 3 (Vestido Preto - Gucci) e 4 (Vestido Style Good) são vestidos.
    expect(vestidos!.count).toBe(2);
    // Camisetas: produtos 5, 10 e 11.
    expect(service.categories().find((c) => c.slug === 'camisetas')!.count).toBe(3);
  });

  it('listByBrand("gucci") retorna produtos de CATEGORIAS diferentes', () => {
    const gucci = service.listByBrand('gucci');
    expect(gucci.length).toBe(2);
    const categorias = new Set(gucci.map((p) => p.categorySlug));
    // Camiseta Branca (camisetas) + Vestido Preto (vestidos).
    expect(categorias.size).toBe(2);
  });

  it('listByCategory é independente de listByBrand', () => {
    const camisetas = service.listByCategory('camisetas');
    expect(camisetas.length).toBeGreaterThan(0);
    expect(
      camisetas.every((p) => p.categorySlug === 'camisetas'),
    ).toBe(true);
  });

  it('busca encontra por título, descrição, marca E categoria', () => {
    // Por marca (antes a busca por marca não encontrava nada além do título).
    expect(service.search('gucci').length).toBe(2);
    // Por categoria (por nome).
    expect(service.search('vestidos').length).toBe(2);
    // Por descrição.
    expect(
      service.search('slim fit').some((p) => p.id === 6),
    ).toBe(true);
    // Por título.
    expect(service.search('polo branca piquet')).toHaveLength(1);
  });

  it('relacionados priorizam a mesma CATEGORIA e excluem o próprio produto', () => {
    // Produto 5: Camiseta Branca - Gucci (categoria camisetas, marca gucci).
    const related = service.related(5, 4);
    expect(related.some((p) => p.id === 5)).toBe(false);
    // Primeiro item deve ser da mesma categoria (camisetas), não da marca.
    expect(related[0].categorySlug).toBe('camisetas');
    expect(related.length).toBeLessThanOrEqual(4);
    // Sem duplicatas.
    expect(new Set(related.map((p) => p.id)).size).toBe(related.length);
  });

  it('decrementStock REJEITA quantidade acima do estoque (correção 2.2)', () => {
    // Produto 9 esgotado: REJEITA (false) e mantém 0 — antes clampeava.
    expect(service.decrementStock(9, 99)).toBe(false);
    expect(service.findById(9)!.stock).toBe(0);

    // Quantidade exata do estoque é aceita (deixa 0, nunca negativo).
    const stock1 = service.findById(1)!.stock; // 12
    expect(service.decrementStock(1, stock1)).toBe(true);
    expect(service.findById(1)!.stock).toBe(0);

    // Acima do estoque atual (0) é rejeitado — não vende mais do que existe.
    expect(service.decrementStock(1, 1)).toBe(false);
    expect(service.findById(1)!.stock).toBe(0);
  });

  describe('incrementStock — rollback do pedido (correção 2.2)', () => {
    it('restaura estoque decrementado (inverso de decrementStock)', () => {
      const before = service.findById(1)!.stock;
      expect(service.decrementStock(1, 3)).toBe(true);
      expect(service.incrementStock(1, 3)).toBe(true);
      expect(service.findById(1)!.stock).toBe(before);
    });

    it('recusa produto inexistente, zero, decimais e negativos', () => {
      expect(service.incrementStock(9999, 1)).toBe(false);
      expect(service.incrementStock(1, 0)).toBe(false);
      expect(service.incrementStock(1, -3)).toBe(false);
      expect(service.incrementStock(1, 2.5)).toBe(false);
    });
  });

  it('estoque restaurado a partir dos pedidos persistidos ao inicializar', () => {
    // Simula dois pedidos salvos: produto 1 ×2 e produto 2 ×1.
    localStorage.setItem(
      'c-vendas.orders.v1',
      JSON.stringify([
        {
          number: 'DEMO-000001',
          createdAt: new Date().toISOString(),
          totalCents: 12000,
          paymentMethod: 'pix',
          userName: 'Carlos',
          items: [{ id: 1, title: 'x', img: 'x', priceInCents: 6000, quantity: 2 }],
        },
        {
          number: 'DEMO-000002',
          createdAt: new Date().toISOString(),
          totalCents: 13500,
          paymentMethod: 'cartao',
          userName: 'Carlos',
          items: [{ id: 2, title: 'y', img: 'y', priceInCents: 13500, quantity: 1 }],
        },
      ]),
    );

    // Nova instância = novo "boot" da aplicação (lê o localStorage AGORA,
    // após o setItem acima). runInInjectionContext resolve o ApiService do
    // serviço (que passou a consumir a API quando o backend está online).
    const fresh = TestBed.runInInjectionContext(() => new ProductService());
    expect(fresh.findById(1)!.stock).toBe(12 - 2); // 10
    expect(fresh.findById(2)!.stock).toBe(8 - 1); // 7
    // Produto sem pedidos permanece intacto.
    expect(fresh.findById(3)!.stock).toBe(5);
  });

  it('formatBRL formata centavos em reais pt-BR', () => {
    expect(ProductService.formatBRL(8990)).toMatch(/89,90/);
    expect(ProductService.formatBRL(6000)).toMatch(/60,00/);
  });

  describe('decrementStock — correção 2.7 desta rodada', () => {
    it('recusa quantidades negativas (antes AUMENTAVAM o estoque)', () => {
      const before = service.findById(1)!.stock;
      expect(service.decrementStock(1, -5)).toBe(false);
      expect(service.findById(1)!.stock).toBe(before);
    });

    it('recusa zero, decimais e valores não finitos', () => {
      const before = service.findById(1)!.stock;
      expect(service.decrementStock(1, 0)).toBe(false);
      expect(service.decrementStock(1, 2.5)).toBe(false);
      expect(service.decrementStock(1, NaN)).toBe(false);
      expect(service.decrementStock(1, Infinity)).toBe(false);
      expect(service.findById(1)!.stock).toBe(before);
    });

    it('recusa produto inexistente', () => {
      expect(service.decrementStock(9999, 1)).toBe(false);
    });

    it('decrementa corretamente com quantidade inteira positiva', () => {
      const before = service.findById(1)!.stock;
      expect(service.decrementStock(1, 3)).toBe(true);
      expect(service.findById(1)!.stock).toBe(before - 3);
    });
  });
});
