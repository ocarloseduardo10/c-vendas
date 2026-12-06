import { describe, it, expect, beforeEach } from 'vitest';
import { TestBed } from '@angular/core/testing';
import { provideZonelessChangeDetection } from '@angular/core';
import { provideRouter, Router } from '@angular/router';

import { authGuard } from './auth.guard';
import { AuthService } from '../services/auth.service';

/**
 * Testes do authGuard (correção 5 — cobertura de testes fundamental).
 *
 * O guard é uma função `CanActivateFn`; rodamos dentro do contexto de
 * injeção do TestBed para que `inject()` funcione.
 */
describe('authGuard', () => {
  let auth: AuthService;
  let router: Router;

  beforeEach(() => {
    localStorage.clear();
    TestBed.configureTestingModule({
      providers: [provideZonelessChangeDetection(), provideRouter([])],
    });
    auth = TestBed.inject(AuthService);
    router = TestBed.inject(Router);
  });

  const runGuard = (url: string) =>
    TestBed.runInInjectionContext(() =>
      authGuard({} as never, { url } as never),
    );

  it('permite acesso quando o usuário está autenticado', () => {
    auth.login('demo@cvendas.local', 'senha-demo');
    expect(runGuard('/account')).toBe(true);
  });

  it('redireciona para /login preservando a URL solicitada em returnUrl', () => {
    auth.logout();
    const result = runGuard('/payment');
    // Não é `true` — é uma UrlTree de redirecionamento.
    expect(result).not.toBe(true);
    const expected = router.createUrlTree(['/login'], {
      queryParams: { returnUrl: '/payment' },
    });
    expect((result as ReturnType<Router['createUrlTree']>).toString()).toBe(
      expected.toString(),
    );
  });

  it('convidado tentando acessar /account também é redirecionado', () => {
    auth.logout();
    const result = runGuard('/account');
    expect(result).not.toBe(true);
    const expected = router.createUrlTree(['/login'], {
      queryParams: { returnUrl: '/account' },
    });
    expect((result as ReturnType<Router['createUrlTree']>).toString()).toBe(
      expected.toString(),
    );
  });
});
