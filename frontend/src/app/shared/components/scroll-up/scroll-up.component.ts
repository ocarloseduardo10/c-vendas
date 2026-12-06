import { Component, signal, HostListener } from '@angular/core';

import { IconComponent } from '../icon/icon.component';

/**
 * Botão "voltar ao topo" — equivalente ao `jquery.scrollUp.min.js` do
 * projeto original. Aparece quando o usuário rola a página > 200px.
 *
 * Correção 2.1: ícone via SVG reutilizável (antes `.fa` só existia no CSS
 * do Header). Correção 2.4: fundo #B85B00 (4,63:1) em vez de #fe980f.
 *
 * Correção 3 (acessibilidade): agora é um <button type="button"> nativo —
 * antes era um <a> sem href com role="button", que não entrava na ordem
 * natural de foco do teclado. Botões nativos são focáveis e acionáveis com
 * Enter/Espaço sem JavaScript extra.
 *
 * Correção 6 (movimento): a animação `bounce` infinita respeita
 * `prefers-reduced-motion: reduce` — usuários que pedem redução de movimento
 * veem o botão estático (WCAG 2.2.2 / 2.3.3).
 */
@Component({
  selector: 'app-scroll-up',
  standalone: true,
  imports: [IconComponent],
  template: `
    @if (visible()) {
      <button type="button" class="scrollup" (click)="scrollTop($event)" aria-label="Voltar ao topo">
        <app-icon name="chevron-up" [size]="20" />
      </button>
    }
  `,
  styles: [
    `
      .scrollup {
        position: fixed;
        bottom: 12px;
        right: 12px;
        width: 42px;
        height: 42px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #b85b00;
        color: #fff;
        border: none;
        padding: 0;
        font: inherit;
        border-radius: 6px;
        z-index: 1000;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.18);
        animation: bounce 2s ease infinite;
      }
      .scrollup:hover { background: #a05100; color: #fff; }
      .scrollup:focus-visible { outline: 2px solid #fff; outline-offset: 2px; }
      @keyframes bounce {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-6px); }
      }
      @media (prefers-reduced-motion: reduce) {
        .scrollup { animation: none; }
      }
    `,
  ],
})
export class ScrollUpComponent {
  readonly visible = signal(false);

  @HostListener('window:scroll')
  onScroll(): void {
    this.visible.set(window.scrollY > 200);
  }

  scrollTop(event: Event): void {
    event.preventDefault();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }
}
