import { describe, it, expect, beforeEach } from 'vitest';
import { TestBed } from '@angular/core/testing';
import { provideZonelessChangeDetection } from '@angular/core';

import { AuthService } from './auth.service';

/** Aguarda a execução dos `effect()` de persistência (assíncronos no zoneless). */
const flushEffects = () => new Promise((r) => setTimeout(r, 10));

/**
 * Testes do AuthService (correção 5 — cobertura de testes fundamental).
 *
 * Cobrem login/logout, cadastro (com persistência), isolamento de sessão e
 * os sinais derivados (`isAuthenticated`, `userName`, `userId`).
 */
describe('AuthService', () => {
  let service: AuthService;

  beforeEach(() => {
    localStorage.clear();
    TestBed.configureTestingModule({
      providers: [provideZonelessChangeDetection()],
    });
    service = TestBed.inject(AuthService);
  });

  it('começa deslogado (isAuthenticated false, userId null)', () => {
    expect(service.isAuthenticated()).toBe(false);
    expect(service.userId()).toBeNull();
    expect(service.userName()).toBeNull();
  });

  it('login com credenciais válidas autentica e retorna redirect /account', () => {
    const res = service.login('demo@cvendas.local', 'senha-demo');
    expect(res.step).toBe('true');
    expect(res.redirect).toBe('/account');
    expect(service.isAuthenticated()).toBe(true);
    expect(service.userName()).toBe('Cliente Demo');
    expect(service.userId()).toBe(1);
  });

  it('login com senha curta NÃO autentica a conta demo (offline)', () => {
    const res = service.login('demo@cvendas.local', '12345');
    expect(res.step).toBe('false');
    expect(res.redirect).toBe('/login');
    expect(service.isAuthenticated()).toBe(false);
  });

  it('login com senha errada NÃO autentica conta criada no cadastro offline', () => {
    service.register({ name: 'Ana', email: 'ana@teste.com', password: '123456' });
    service.logout();
    const res = service.login('ana@teste.com', '123457');
    expect(res.step).toBe('false');
    expect(service.isAuthenticated()).toBe(false);
  });

  it('login é case-insensitive no e-mail', () => {
    service.login('DEMO@cvendas.local', 'senha-demo');
    expect(service.isAuthenticated()).toBe(true);
  });

  it('logout limpa a sessão', () => {
    service.login('demo@cvendas.local', 'senha-demo');
    service.logout();
    expect(service.isAuthenticated()).toBe(false);
    expect(service.userId()).toBeNull();
  });

  it('cadastra novo usuário e loga automaticamente', () => {
    const res = service.register({
      name: 'Ana',
      email: 'ana@teste.com',
      password: '123456',
    });
    expect(res.status).toBe('OK');
    expect(service.isAuthenticated()).toBe(true);
    expect(service.userName()).toBe('Ana');
  });

  it('recusa e-mail duplicado no cadastro', () => {
    expect(() =>
      service.register({
        name: 'Outro',
        email: 'demo@cvendas.local',
        password: '123456',
      }),
    ).toThrow();
  });

  it('recusa senha curta no cadastro', () => {
    expect(() =>
      service.register({
        name: 'Ana',
        email: 'ana@teste.com',
        password: '123',
      }),
    ).toThrow();
  });

  it('usuário cadastrado sobrevive a recarregamento (persistência)', async () => {
    service.register({ name: 'Ana', email: 'ana@teste.com', password: '123456' });
    service.logout();
    await flushEffects();

    // Nova instância simula um "boot" da aplicação após F5.
    TestBed.resetTestingModule();
    TestBed.configureTestingModule({ providers: [provideZonelessChangeDetection()] });
    const fresh = TestBed.inject(AuthService);
    expect(fresh.login('ana@teste.com', '123456').step).toBe('true');
  });

  it('currentUser NÃO expõe a senha', () => {
    service.login('demo@cvendas.local', 'senha-demo');
    expect((service.currentUser() as unknown as { password?: string }).password).toBeUndefined();
  });
});
