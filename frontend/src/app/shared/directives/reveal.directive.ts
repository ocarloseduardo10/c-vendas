import {
  afterNextRender,
  Directive,
  ElementRef,
  inject,
  input,
  OnDestroy,
} from '@angular/core';

/**
 * `appReveal` — animação de entrada "reveal on scroll".
 *
 * Adiciona a classe `.reveal` ao host (opacidade 0 + translado, definidos em
 * `styles.css`) e, quando o elemento entra no viewport via `IntersectionObserver`,
 * adiciona `.is-visible` para disparar a transação. O `[delay]` (ms) permite
 * escalonar (stagger) listas de cards.
 *
 * Respeita `prefers-reduced-motion` (WCAG 2.3.3): nesse caso o elemento aparece
 * imediatamente, sem animação.
 *
 * Uso:
 *   <h2 appReveal>Título</h2>
 *   <div appReveal [delay]="120">...</div>
 */
@Directive({
  selector: '[appReveal]',
  standalone: true,
})
export class RevealDirective implements OnDestroy {
  /** Atraso da transição em milissegundos (stagger). */
  readonly delay = input<number>(0);

  private readonly host = inject<ElementRef<HTMLElement>>(ElementRef);
  private observer?: IntersectionObserver;

  constructor() {
    afterNextRender(() => {
      const el = this.host.nativeElement;
      el.classList.add('reveal');

      const d = this.delay();
      if (d > 0) {
        el.style.transitionDelay = `${d}ms`;
      }

      // Sem motion → mostra de imediato.
      const reduceMotion =
        typeof matchMedia === 'function' &&
        matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (reduceMotion || typeof IntersectionObserver === 'undefined') {
        el.classList.add('is-visible');
        return;
      }

      this.observer = new IntersectionObserver(
        (entries) => {
          for (const entry of entries) {
            if (entry.isIntersecting) {
              el.classList.add('is-visible');
              this.observer?.disconnect();
              this.observer = undefined;
            }
          }
        },
        { threshold: 0.12, rootMargin: '0px 0px -8% 0px' },
      );
      this.observer.observe(el);
    });
  }

  ngOnDestroy(): void {
    this.observer?.disconnect();
  }
}
