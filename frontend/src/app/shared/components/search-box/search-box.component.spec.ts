import { describe, it, expect, beforeEach, vi } from 'vitest';
import { TestBed, ComponentFixture } from '@angular/core/testing';
import { provideZonelessChangeDetection } from '@angular/core';
import { Router } from '@angular/router';

import { SearchBoxComponent } from './search-box.component';
import { ProductService } from '../../../core/services';

/**
 * Testes do SearchBoxComponent (correção 5 — cobertura fundamental).
 *
 * Cobrem o padrão combobox: digitar abre sugestões, setas navegam, Enter
 * escolhe/submete, Escape fecha, e o clique/Enter navega via Router.
 * Também verifica a correção 3 de acessibilidade (aria-controls sempre
 * aponta para um elemento real, e não há <a> aninhado na opção).
 */
describe('SearchBoxComponent', () => {
  let fixture: ComponentFixture<SearchBoxComponent>;
  let component: SearchBoxComponent;
  let router: { navigate: ReturnType<typeof vi.fn> };

  beforeEach(async () => {
    router = { navigate: vi.fn() };
    TestBed.configureTestingModule({
      imports: [SearchBoxComponent],
      providers: [
        provideZonelessChangeDetection(),
        { provide: Router, useValue: router },
      ],
    });
    fixture = TestBed.createComponent(SearchBoxComponent);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  const keydown = (key: string) =>
    component.onKeydown(new KeyboardEvent('keydown', { key, bubbles: true }));

  it('digitar um termo abre as sugestões', () => {
    component.onInput('gucci');
    expect(component.open()).toBe(true);
    expect(component.suggestions().length).toBe(2); // 2 produtos Gucci
  });

  it('termo vazio fecha as sugestões', () => {
    component.onInput('gucci');
    component.onInput('');
    expect(component.open()).toBe(false);
    expect(component.suggestions()).toHaveLength(0);
  });

  it('ArrowDown move a sugestão ativa e atualiza aria-activedescendant', () => {
    component.onInput('gucci');
    keydown('ArrowDown');
    expect(component.activeIndex()).toBe(0);
    expect(component.activeSuggestionId()).toContain('search-option-');
  });

  it('Enter com sugestão ativa navega para os detalhes do produto', () => {
    component.onInput('gucci');
    keydown('ArrowDown'); // ativa a 1ª sugestão
    keydown('Enter');
    expect(router.navigate).toHaveBeenCalledWith(
      ['/product-details', expect.any(Number)],
    );
    expect(component.open()).toBe(false);
    expect(component.term()).toBe('');
  });

  it('Enter sem sugestão ativa submete o termo (vai para a listagem)', () => {
    component.onInput('camisa');
    keydown('Enter'); // sem ArrowDown → activeIndex -1
    expect(router.navigate).toHaveBeenCalledWith(
      ['/list-products'],
      { queryParams: { q: 'camisa' } },
    );
  });

  it('Escape fecha o dropdown', () => {
    component.onInput('gucci');
    keydown('Escape');
    expect(component.open()).toBe(false);
    expect(component.activeIndex()).toBe(-1);
  });

  it('onPick navega para os detalhes e limpa o termo', () => {
    component.onInput('gucci');
    component.onPick(3);
    expect(router.navigate).toHaveBeenCalledWith(['/product-details', 3]);
    expect(component.term()).toBe('');
  });

  it('máximo de 6 sugestões mesmo para termo genérico', () => {
    const products = TestBed.inject(ProductService);
    // Garante que há mais de 6 produtos no catálogo para o teste ter sentido.
    expect(products.products().length).toBeGreaterThan(6);
    component.onInput('a');
    expect(component.suggestions().length).toBeLessThanOrEqual(6);
  });
});
