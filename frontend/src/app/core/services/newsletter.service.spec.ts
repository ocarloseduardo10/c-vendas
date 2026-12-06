import { describe, it, expect, beforeEach } from 'vitest';
import { TestBed } from '@angular/core/testing';
import { provideZonelessChangeDetection } from '@angular/core';

import { NewsletterService } from './newsletter.service';

/** Aguarda a execução dos `effect()` de persistência (assíncronos no modo zoneless). */
const flushEffects = () => new Promise((r) => setTimeout(r, 10));

describe('NewsletterService', () => {
  let service: NewsletterService;

  beforeEach(() => {
    localStorage.clear();
    TestBed.configureTestingModule({
      providers: [provideZonelessChangeDetection()],
    });
    service = TestBed.inject(NewsletterService);
  });

  it('recusa e-mail vazio', () => {
    expect(service.subscribe(' ').ok).toBe(false);
  });

  it('recusa e-mails inválidos (correção 2.3)', () => {
    for (const invalid of ['teste', 'abc', 'usuario@', '@x.com', 'a@b']) {
      const result = service.subscribe(invalid);
      expect(result.ok, `deveria recusir "${invalid}"`).toBe(false);
    }
  });

  it('aceita e-mails válidos e persiste em localStorage', async () => {
    const result = service.subscribe('cliente@exemplo.com');
    expect(result.ok).toBe(true);
    await flushEffects();
    const saved = JSON.parse(
      localStorage.getItem('c-vendas.newsletter.v1') ?? '[]',
    );
    expect(saved).toContain('cliente@exemplo.com');
  });

  it('detecta duplicatas (mesmo e-mail em outra caixa/maiúscula)', () => {
    service.subscribe('Cliente@Exemplo.com');
    const again = service.subscribe('cliente@exemplo.com');
    expect(again.ok).toBe(false);
    expect(service.count()).toBe(1);
    expect(service.emails()).toEqual(['cliente@exemplo.com']);
  });
});
