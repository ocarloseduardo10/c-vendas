import { Injectable, computed, effect, signal } from '@angular/core';

const NEWSLETTER_KEY = 'c-vendas.newsletter.v1';

/** Expressão regular de validação de e-mail (compatível com Validators.email). */
const EMAIL_RE =
  /^[a-zA-Z0-9.!#$%&'*+/=?^_`{|}~-]+@[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)+$/;

export type NewsletterResult =
  | { ok: true; message: string }
  | { ok: false; message: string };

/**
 * Serviço de newsletter (demonstração local).
 *
 * Antes, o formulário do rodapé não cadastrava nada — o botão apenas
 * existia. Agora o e-mail é validado, persistido no localStorage e
 * duplicatas são detectadas.
 *
 * AVISO: cadastro local de demonstração. Em produção isto seria um serviço
 * de e-mail marketing com confirmação por double opt-in.
 */
@Injectable({ providedIn: 'root' })
export class NewsletterService {
  private readonly _emails = signal<string[]>(this.loadEmails());

  /** E-mails inscritos (somente leitura). */
  readonly emails = this._emails.asReadonly();

  /** Quantidade de inscritos. */
  readonly count = computed(() => this._emails().length);

  constructor() {
    effect(() => this.saveEmails(this._emails()));
  }

  /** Valida o formato do e-mail (exposto para formulários). */
  static isValidEmail(email: string): boolean {
    return EMAIL_RE.test(email.trim());
  }

  /**
   * Cadastra um e-mail na newsletter local.
   * @returns resultado com mensagem pronta para exibição.
   */
  subscribe(email: string): NewsletterResult {
    const normalized = email.trim().toLowerCase();

    if (!normalized) {
      return { ok: false, message: 'Informe seu endereço de e-mail.' };
    }
    if (!NewsletterService.isValidEmail(normalized)) {
      return {
        ok: false,
        message: 'E-mail inválido. Verifique o formato (ex.: nome@dominio.com).',
      };
    }
    if (this._emails().includes(normalized)) {
      return {
        ok: false,
        message: 'Este e-mail já está inscrito na newsletter.',
      };
    }

    this._emails.update((list) => [...list, normalized]);
    return {
      ok: true,
      message: 'Inscrição realizada! (demonstração — cadastro local)',
    };
  }

  // ----------------- Persistência -----------------

  private loadEmails(): string[] {
    if (typeof localStorage === 'undefined') return [];
    try {
      const raw = localStorage.getItem(NEWSLETTER_KEY);
      if (!raw) return [];
      const parsed = JSON.parse(raw);
      return Array.isArray(parsed) ? (parsed as string[]) : [];
    } catch {
      return [];
    }
  }

  private saveEmails(emails: string[]): void {
    if (typeof localStorage === 'undefined') return;
    try {
      localStorage.setItem(NEWSLETTER_KEY, JSON.stringify(emails));
    } catch {
      /* quota cheia — ignorado */
    }
  }
}
