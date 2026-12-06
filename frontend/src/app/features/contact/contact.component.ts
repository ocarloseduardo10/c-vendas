import { Component, DestroyRef, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import {
  NonNullableFormBuilder,
  ReactiveFormsModule,
  Validators,
} from '@angular/forms';

import { ToastService } from '../../core/services';
import { setTimeoutUntilDestroyed } from '../../core/utils/timer';
import { IconComponent } from '../../shared/components/icon/icon.component';
import { RevealDirective } from '../../shared/directives/reveal.directive';

/**
 * Página de contato — reproduz `contatos.blade.php` (formulário + informações
 * de contato + redes sociais).
 *
 * Correção 2.3 (validação): o formulário agora é um Reactive Form TIPADO
 * com `Validators.required`, `Validators.email` e `Validators.minLength`,
 * mensagens de erro individuais por campo e estado visual de campo inválido.
 * Antes, a validação manual só checava se o campo estava preenchido —
 * valores como `teste`, `abc` ou `usuario@` passavam.
 *
 * Correção 2.7 (timer): o `setTimeout` da simulação de envio é cancelado
 * via `DestroyRef` quando o componente é destruído.
 */
@Component({
  selector: 'app-contact',
  standalone: true,
  imports: [ReactiveFormsModule, IconComponent, RouterLink, RevealDirective],
  templateUrl: './contact.component.html',
  styleUrls: ['./contact.component.scss'],
})
export class ContactComponent {
  private readonly toast = inject(ToastService);
  private readonly destroyRef = inject(DestroyRef);
  private readonly fb = inject(NonNullableFormBuilder);

  /** Formulário tipado com validadores individuais. */
  readonly form = this.fb.group({
    name: this.fb.control('', [
      Validators.required,
      Validators.minLength(3),
      Validators.maxLength(80),
    ]),
    email: this.fb.control('', [Validators.required, Validators.email]),
    subject: this.fb.control('', [
      Validators.required,
      Validators.minLength(3),
      Validators.maxLength(120),
    ]),
    message: this.fb.control('', [
      Validators.required,
      Validators.minLength(20),
      Validators.maxLength(2000),
    ]),
  });

  submitting = signal(false);

  /** Mensagens de erro individuais, exibidas abaixo de cada campo. */
  errorMessage(controlName: 'name' | 'email' | 'subject' | 'message'): string {
    const control = this.form.controls[controlName];
    if (!control.errors || !(control.touched || control.dirty)) return '';

    if (control.errors['required']) {
      return 'Este campo é obrigatório.';
    }
    if (control.errors['email']) {
      return 'Informe um e-mail válido (ex.: nome@dominio.com).';
    }
    if (control.errors['minlength']) {
      const min = control.errors['minlength'].requiredLength as number;
      return `Digite pelo menos ${min} caracteres.`;
    }
    if (control.errors['maxlength']) {
      const max = control.errors['maxlength'].requiredLength as number;
      return `Limite de ${max} caracteres.`;
    }
    return '';
  }

  submit(): void {
    // Marca todos os campos como touched para revelar erros de uma vez.
    this.form.markAllAsTouched();
    if (this.form.invalid) {
      this.toast.warning('Verifique os campos destacados antes de enviar.');
      return;
    }

    this.submitting.set(true);
    // Demonstração: nenhum e-mail é enviado. Simula apenas o processamento
    // local — com o temporizador cancelado se o usuário navegar antes.
    setTimeoutUntilDestroyed(
      this.destroyRef,
      () => {
        this.submitting.set(false);
        this.toast.info(
          'Demonstração: mensagem validada localmente. Nenhum e-mail foi enviado.',
        );
        this.form.reset();
      },
      1000,
    );
  }
}
