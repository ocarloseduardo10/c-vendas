import { describe, it, expect, beforeEach, vi } from 'vitest';
import { TestBed, ComponentFixture } from '@angular/core/testing';
import { provideZonelessChangeDetection } from '@angular/core';
import { provideRouter, Router } from '@angular/router';

import { HeaderComponent } from './header.component';
import { AuthService, CartService } from '../../core/services';

/** Aguarda a execução dos `effect()` (assíncronos no zoneless). */
const flushEffects = () => new Promise((r) => setTimeout(r, 10));

/**
 * Testes do HeaderComponent (correção 5 — cobertura fundamental).
 *
 * Validam que o menu do usuário reflete o estado de autenticação
 * (Login/Cadastre-se quando deslogado; Conta/Favoritos/Sair quando logado),
 * que os badges de carrinho/favoritos reagem aos serviços e que logout
 * limpa a sessão e navega para a home.
 */
describe('HeaderComponent', () => {
  let fixture: ComponentFixture<HeaderComponent>;
  let component: HeaderComponent;
  let auth: AuthService;
  let cart: CartService;
  let router: Router;

  beforeEach(async () => {
    localStorage.clear();
    sessionStorage.clear();
    TestBed.configureTestingModule({
      imports: [HeaderComponent],
      providers: [provideZonelessChangeDetection(), provideRouter([])],
    });
    auth = TestBed.inject(AuthService);
    cart = TestBed.inject(CartService);
    router = TestBed.inject(Router);
    fixture = TestBed.createComponent(HeaderComponent);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  const text = () => (fixture.nativeElement as HTMLElement).textContent ?? '';

  it('deslogado: mostra Login/Cadastre-se e NÃO mostra Sair', async () => {
    await fixture.whenStable();
    expect(text()).toContain('Login');
    expect(text()).toContain('Cadastre-se');
    expect(text()).not.toContain('Sair');
  });

  it('logado: mostra o nome do usuário e o botão Sair; some o Login', async () => {
    auth.login('demo@cvendas.local', 'senha-demo');
    await fixture.whenStable();
    await flushEffects();
    expect(text()).toContain('Cliente Demo');
    expect(text()).toContain('Sair');
    expect(text()).not.toContain('Cadastre-se');
  });

  it('badge do carrinho reflete a contagem do CartService', async () => {
    cart.add(1);
    await fixture.whenStable();
    await flushEffects();
    expect(component.cartCount()).toBe(1);
    // O carrinho é ícone-only com aria-label; valida pelo atributo e pelo badge.
    const cartLink = (fixture.nativeElement as HTMLElement).querySelector('[aria-label="Carrinho de compras"]');
    expect(cartLink).not.toBeNull();
    expect(cartLink?.textContent ?? '').toContain('1');
  });

  it('mainLinks expõe as rotas principais (incluindo Produtos)', () => {
    const paths = component.mainLinks.map((l) => l.path);
    expect(paths).toEqual(['/home', '/list-products', '/blog', '/moda-do-momento', '/contatos']);
  });

  it('logout limpa a sessão e navega para "/"', async () => {
    auth.login('demo@cvendas.local', 'senha-demo');
    await fixture.whenStable();
    const nav = vi.spyOn(router, 'navigateByUrl');

    component.logout();

    expect(auth.isAuthenticated()).toBe(false);
    expect(nav).toHaveBeenCalledWith('/');
  });

  it('openDrawer/closeDrawer alternam o estado do drawer off-canvas', () => {
    expect(component.drawerVisible()).toBe(false);
    component.openDrawer();
    expect(component.drawerVisible()).toBe(true);
    component.closeDrawer();
    expect(component.drawerVisible()).toBe(false);
  });
});
