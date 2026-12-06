import { Component, DestroyRef, inject, signal } from '@angular/core';
import {
  NonNullableFormBuilder,
  ReactiveFormsModule,
  Validators,
} from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';

import { environment } from '../../../environments/environment';
import { AuthService, ToastService } from '../../core/services';
import { setTimeoutUntilDestroyed } from '../../core/utils/timer';

/**
 * Tela de Login + Cadastro lado a lado — reproduz `login.blade.php`.
 *
 * Correção 2.3 (validação): login e cadastro agora são Reactive Forms
 * TIPADOS com `Validators.required`, `Validators.email` e
 * `Validators.minLength`, mensagens de erro individuais e estado visual de
 * campo inválido — antes a validação manual aceitava qualquer texto nos
 * campos de e-mail.
 *
 * Correção 2.7 (timers): todos os `setTimeout` (redirecionamento após login,
 * limpeza de mensagens) são cancelados via `DestroyRef` quando o componente
 * é destruído.
 *
 * Após login/cadastro com sucesso, redireciona para o destino `?returnUrl=`
 * (preservado pelo authGuard). O destino é validado: aceita APENAS caminhos
 * internos para evitar redirecionamentos abertos (open-redirect).
 */
@Component({
  selector: 'app-login',
  standalone: true,
  imports: [ReactiveFormsModule],
  templateUrl: './login.component.html',
  styleUrls: ['./login.component.scss'],
})
export class LoginComponent {
  private readonly auth = inject(AuthService);
  private readonly toast = inject(ToastService);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);
  private readonly destroyRef = inject(DestroyRef);
  private readonly fb = inject(NonNullableFormBuilder);

  // ---- Formulário de login (tipado) ----
  readonly loginForm = this.fb.group({
    email: this.fb.control('', [Validators.required, Validators.email]),
    password: this.fb.control('', [Validators.required]),
  });

  // ---- Formulário de cadastro (tipado) ----
  readonly signupForm = this.fb.group({
    name: this.fb.control('', [
      Validators.required,
      Validators.minLength(3),
      Validators.maxLength(60),
    ]),
    email: this.fb.control('', [Validators.required, Validators.email]),
    password: this.fb.control('', [
      Validators.required,
      Validators.minLength(6),
      Validators.maxLength(40),
    ]),
  });

  loginMessage = signal<{ kind: 'success' | 'warning' | 'danger'; text: string } | null>(null);
  signupMessage = signal<{ kind: 'success' | 'warning' | 'danger'; text: string } | null>(null);

  /** Mensagem de erro individual para um campo de um dos formulários. */
  errorMessage(
    form: 'login' | 'signup',
    controlName: 'email' | 'password' | 'name',
  ): string {
    const control =
      form === 'login'
        ? controlName === 'email'
          ? this.loginForm.controls.email
          : this.loginForm.controls.password
        : controlName === 'name'
          ? this.signupForm.controls.name
          : controlName === 'email'
            ? this.signupForm.controls.email
            : this.signupForm.controls.password;

    if (!control.errors || !(control.touched || control.dirty)) return '';

    if (control.errors['required']) return 'Campo obrigatório.';
    if (control.errors['email']) return 'Informe um e-mail válido.';
    if (control.errors['minlength']) {
      const min = control.errors['minlength'].requiredLength as number;
      return `Digite pelo menos ${min} caracteres.`;
    }
    return '';
  }

  /**
   * Retorna o destino seguro após login. Lê `returnUrl` (preservado pelo
   * authGuard) ou cai em `/account`. Valida que é um caminho interno
   * (começa com `/`, não é `//host`, não contém `://`) para evitar
   * open-redirect via query string manipulada.
   */
  private safeReturnUrl(): string {
    const raw = this.route.snapshot.queryParamMap.get('returnUrl') ?? '/account';
    if (
      typeof raw !== 'string' ||
      !raw.startsWith('/') ||
      raw.startsWith('//') ||
      raw.includes('://') ||
      raw.includes('\\')
    ) {
      return '/account';
    }
    return raw;
  }

  /** Envio em andamento (desabilita botões para evitar duplo clique). */
  submitting = signal(false);

  doLogin(): Promise<void> {
    this.loginForm.markAllAsTouched();
    if (this.loginForm.invalid) {
      this.loginMessage.set({
        kind: 'warning',
        text: 'Verifique os campos destacados.',
      });
      return Promise.resolve();
    }

    const { email, password } = this.loginForm.getRawValue();
    this.submitting.set(true);
    return this.auth
      .loginAsync(email, password)
      .then((res) => {
        if (res.ok) {
          if (this.auth.isAdmin()) {
            // Administrador: a gestão fica no painel Filament (/admin), não na loja.
            this.loginMessage.set({
              kind: 'success',
              text: 'Login de administrador realizado! Abrindo o painel de gerenciamento...',
            });
            this.toast.success('Bem-vindo, administrador!');
            const painel = `${environment.apiBaseUrl ?? ''}/admin`;
            setTimeoutUntilDestroyed(this.destroyRef, () => window.open(painel, '_blank', 'noopener'), 700);
            setTimeoutUntilDestroyed(this.destroyRef, () => this.router.navigateByUrl(this.safeReturnUrl()), 900);
          } else {
            this.loginMessage.set({ kind: 'success', text: 'Login realizado! Redirecionando...' });
            this.toast.success(`Bem-vindo de volta!`);
            const dest = this.safeReturnUrl();
            setTimeoutUntilDestroyed(this.destroyRef, () => this.router.navigateByUrl(dest), 700);
          }
        } else {
          this.loginMessage.set({
            kind: 'warning',
            text: res.message ?? 'Nome de usuário ou senha incorretos.',
          });
          setTimeoutUntilDestroyed(this.destroyRef, () => this.loginMessage.set(null), 3000);
        }
      })
      .finally(() => this.submitting.set(false));
  }

  doSignup(): Promise<void> {
    this.signupForm.markAllAsTouched();
    if (this.signupForm.invalid) {
      this.signupMessage.set({
        kind: 'warning',
        text: 'Verifique os campos destacados.',
      });
      return Promise.resolve();
    }

    this.submitting.set(true);
    return this.auth
      .registerAsync(this.signupForm.getRawValue())
      .then(() => {
        this.signupMessage.set({ kind: 'success', text: 'Usuário cadastrado com sucesso!' });
        this.toast.success('Conta criada! Redirecionando...');
        setTimeoutUntilDestroyed(
          this.destroyRef,
          () => this.router.navigateByUrl(this.safeReturnUrl()),
          800,
        );
      })
      .catch((err: Error) => {
        this.signupMessage.set({
          kind: 'danger',
          text: err.message ?? 'Houve algum erro, desculpe-nos.',
        });
        setTimeoutUntilDestroyed(this.destroyRef, () => this.signupMessage.set(null), 4000);
      })
      .finally(() => this.submitting.set(false));
  }
}
