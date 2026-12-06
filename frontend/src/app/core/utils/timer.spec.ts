import { describe, it, expect, beforeEach } from 'vitest';
import { TestBed } from '@angular/core/testing';
import { provideZonelessChangeDetection, DestroyRef } from '@angular/core';
import { Component, inject } from '@angular/core';

import { setTimeoutUntilDestroyed } from './timer';

/** Host component para testar o cancelamento do timer via DestroyRef. */
@Component({ template: '' })
class HostComponent {
  readonly destroyRef = inject(DestroyRef);
  fired = false;
  schedule(): void {
    setTimeoutUntilDestroyed(
      this.destroyRef,
      () => {
        this.fired = true;
      },
      30,
    );
  }
}

describe('setTimeoutUntilDestroyed — correção 2.7', () => {
  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideZonelessChangeDetection()],
    });
  });

  it('executa o handler quando o componente continua vivo', async () => {
    const fixture = TestBed.createComponent(HostComponent);
    const host = fixture.componentInstance;
    host.schedule();
    await new Promise((r) => setTimeout(r, 60));
    expect(host.fired).toBe(true);
  });

  it('CANCELA o handler quando o componente é destruído antes', async () => {
    const fixture = TestBed.createComponent(HostComponent);
    const host = fixture.componentInstance;
    host.schedule();
    fixture.destroy(); // destrói ANTES do timer disparar
    await new Promise((r) => setTimeout(r, 60));
    expect(host.fired).toBe(false);
  });
});
