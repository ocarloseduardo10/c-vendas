import { Component, inject } from '@angular/core';
import { ToastService } from '../../../core/services';

/**
 * Container global de toasts.
 *
 * Renderiza a lista de notificações do `ToastService`. Cada toast some
 * sozinho após 3s. Substitui os `setTimeout` + alertas do jQuery original.
 */
@Component({
  selector: 'app-toast-container',
  standalone: true,
  template: `
    <div class="toast-container" aria-live="polite">
      @for (t of toast.toasts(); track t.id) {
        <div class="toast-item toast-{{ t.kind }} fade-in" role="alert">
          <span class="toast-text">{{ t.text }}</span>
          <button class="toast-close" (click)="toast.dismiss(t.id)" aria-label="Fechar">&times;</button>
        </div>
      }
    </div>
  `,
  styleUrls: ['./toast-container.component.scss'],
})
export class ToastContainerComponent {
  readonly toast = inject(ToastService);
}
