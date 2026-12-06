import { describe, it, expect, beforeEach, vi } from 'vitest';
import { TestBed, ComponentFixture } from '@angular/core/testing';
import { provideZonelessChangeDetection } from '@angular/core';
import { provideRouter } from '@angular/router';

import { ContactComponent } from './contact.component';
import { ToastService } from '../../core/services';

/**
 * Testes do formulário de contato (correção 5 — cobertura fundamental).
 *
 * Validam a validação reativa (required/email/minlength), o bloqueio de
 * envio com campos inválidos e o reset após o envio simulado.
 */
describe('ContactComponent', () => {
  let fixture: ComponentFixture<ContactComponent>;
  let component: ContactComponent;
  let toast: ToastService;

  beforeEach(async () => {
    TestBed.configureTestingModule({
      imports: [ContactComponent],
      providers: [provideZonelessChangeDetection(), provideRouter([])],
    });
    toast = TestBed.inject(ToastService);
    fixture = TestBed.createComponent(ContactComponent);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  const fillValid = () => {
    component.form.controls.name.setValue('Carlos da Silva');
    component.form.controls.email.setValue('carlos@exemplo.com');
    component.form.controls.subject.setValue('Dúvida sobre pedido');
    component.form.controls.message.setValue(
      'Gostaria de tirar uma dúvida sobre o prazo de entrega do meu pedido recente.',
    );
  };

  it('começa inválido (campos obrigatórios vazios)', () => {
    expect(component.form.invalid).toBe(true);
  });

  it('recusa e-mail mal formado', () => {
    component.form.controls.email.setValue('nao-e-email');
    component.form.controls.email.markAsTouched();
    expect(component.form.controls.email.errors?.['email']).toBeTruthy();
  });

  it('recusa mensagem curta (minlength 20)', () => {
    component.form.controls.message.setValue('curta');
    component.form.controls.message.markAsTouched();
    expect(component.form.controls.message.errors?.['minlength']).toBeTruthy();
  });

  it('formulário fica válido quando todos os campos estão corretos', () => {
    fillValid();
    expect(component.form.valid).toBe(true);
  });

  it('submit com formulário inválido NÃO inicia o envio', () => {
    const warn = vi.spyOn(toast, 'warning');
    component.submit();
    expect(component.submitting()).toBe(false);
    expect(warn).toHaveBeenCalled();
  });

  it('submit válido inicia processamento e reseta o formulário ao concluir', async () => {
    vi.useFakeTimers();
    try {
      fillValid();
      component.submit();
      expect(component.submitting()).toBe(true);

      await vi.advanceTimersByTimeAsync(1000);

      expect(component.submitting()).toBe(false);
      expect(component.form.controls.name.value).toBe('');
    } finally {
      vi.useRealTimers();
    }
  });
});
