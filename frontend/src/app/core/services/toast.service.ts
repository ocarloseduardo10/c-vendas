import { Injectable, signal } from '@angular/core';

export type ToastKind = 'success' | 'warning' | 'danger' | 'info';

export interface ToastMessage {
  id: number;
  kind: ToastKind;
  text: string;
}

/**
 * Serviço simples de notificações "toast" usando Signals.
 *
 * Substitui os `setTimeout` + `.alert-warning` do jQuery original por uma
 * abordagem reativa, persistindo os toasts em um signal de array.
 * Auto-remoção após 3s.
 */
@Injectable({ providedIn: 'root' })
export class ToastService {
  private nextId = 1;
  private readonly _toasts = signal<ToastMessage[]>([]);

  readonly toasts = this._toasts.asReadonly();

  show(text: string, kind: ToastKind = 'info', timeout = 3000): void {
    const id = this.nextId++;
    this._toasts.update((list) => [...list, { id, kind, text }]);
    if (timeout > 0) {
      setTimeout(() => this.dismiss(id), timeout);
    }
  }

  success(text: string, timeout = 3000): void { this.show(text, 'success', timeout); }
  warning(text: string, timeout = 3000): void { this.show(text, 'warning', timeout); }
  error(text: string, timeout = 3000): void { this.show(text, 'danger', timeout); }
  info(text: string, timeout = 3000): void { this.show(text, 'info', timeout); }

  dismiss(id: number): void {
    this._toasts.update((list) => list.filter((t) => t.id !== id));
  }
}
