import { describe, it, expect, beforeEach } from 'vitest';
import { TestBed } from '@angular/core/testing';
import { provideZonelessChangeDetection } from '@angular/core';

import { FavoriteService } from './favorite.service';
import { AuthService } from './auth.service';

/** Aguarda a execução dos `effect()` (assíncronos no zoneless). */
const flushEffects = () => new Promise((r) => setTimeout(r, 10));

/**
 * Testes do FavoriteService (correção 5 — cobertura fundamental).
 *
 * Prioridade #6: ISOLAMENTO de favoritos entre contas — uma conta não vê os
 * favoritos de outra (particionamento por `userId` no localStorage).
 */
describe('FavoriteService', () => {
  let service: FavoriteService;
  let auth: AuthService;

  beforeEach(() => {
    localStorage.clear();
    sessionStorage.clear();
    TestBed.configureTestingModule({
      providers: [provideZonelessChangeDetection()],
    });
    service = TestBed.inject(FavoriteService);
    auth = TestBed.inject(AuthService);
  });

  it('adiciona e remove favoritos', () => {
    expect(service.has(1)).toBe(false);
    service.add(1);
    expect(service.has(1)).toBe(true);
    expect(service.count()).toBe(1);
    service.remove(1);
    expect(service.has(1)).toBe(false);
  });

  it('toggle alterna favorito', () => {
    service.toggle(1);
    expect(service.has(1)).toBe(true);
    service.toggle(1);
    expect(service.has(1)).toBe(false);
  });

  it('não duplica o mesmo produto', () => {
    service.add(1);
    service.add(1);
    expect(service.count()).toBe(1);
  });

  it('ignora produto inexistente', () => {
    service.add(9999);
    expect(service.count()).toBe(0);
  });

  it('persiste favoritos na chave particionada por usuário', async () => {
    auth.login('demo@cvendas.local', 'senha-demo');
    await flushEffects();
    service.add(1);
    await flushEffects();
    expect(localStorage.getItem('c-vendas.favorites.1')).toContain('"id":1');
  });

  describe('isolamento entre contas (prioridade #6)', () => {
    it('favoritos de CONVIDADO não aparecem após login em uma conta vazia', async () => {
      // Convidado favorita o produto 1.
      service.add(1);
      expect(service.count()).toBe(1);

      // Login em conta sem favoritos salvos.
      auth.login('demo@cvendas.local', 'senha-demo');
      await flushEffects();

      // A conta NÃO herda os favoritos do convidado.
      expect(service.count()).toBe(0);
      expect(service.has(1)).toBe(false);
    });

    it('cada conta vê apenas os SEUS favoritos', async () => {
      // Cliente Demo favorita o produto 1.
      auth.login('demo@cvendas.local', 'senha-demo');
      await flushEffects();
      service.add(1);
      await flushEffects();

      // Ana (nova conta) favorita o produto 2.
      auth.logout();
      auth.register({ name: 'Ana', email: 'ana@teste.com', password: '123456' });
      await flushEffects();
      service.add(2);
      await flushEffects();

      // Ana vê apenas o produto 2 — não o produto 1 de Cliente Demo.
      expect(service.has(2)).toBe(true);
      expect(service.has(1)).toBe(false);
      expect(service.count()).toBe(1);

      // Cliente Demo volta e vê apenas o produto 1.
      auth.logout();
      auth.login('demo@cvendas.local', 'senha-demo');
      await flushEffects();
      expect(service.has(1)).toBe(true);
      expect(service.has(2)).toBe(false);
      expect(service.count()).toBe(1);
    });

    it('logout devolve favoritos de convidado (vazio)', async () => {
      auth.login('demo@cvendas.local', 'senha-demo');
      await flushEffects();
      service.add(1);
      await flushEffects();

      auth.logout();
      await flushEffects();
      expect(service.count()).toBe(0); // nada da conta permanece visível
    });
  });
});
