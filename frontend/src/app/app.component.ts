import { Component } from '@angular/core';
import { RouterOutlet } from '@angular/router';

import { HeaderComponent } from './layout/header/header.component';
import { FooterComponent } from './layout/footer/footer.component';
import { ToastContainerComponent } from './shared/components/toast/toast-container.component';
import { ScrollUpComponent } from './shared/components/scroll-up/scroll-up.component';

/**
 * Componente raiz da aplicação C-Vendas.
 *
 * Define o esqueleto visual do e-vendas original:
 *   <header> → HeaderComponent
 *   <router-outlet> → troca conforme a rota
 *   <footer> → FooterComponent
 *   toasts → notificações globais
 *   scroll-up → botão "voltar ao topo"
 *
 * Modernização: rodapé, toasts e scroll-up são carregados com `@defer (on
 * idle)` — componentes secundários não bloqueiam a renderização inicial,
 * reduzindo o tempo até o conteúdo principal ficar visível (melhor LCP).
 * O rodapé tem um placeholder com altura reservada para evitar layout shift.
 */
@Component({
  selector: 'app-root',
  standalone: true,
  imports: [
    RouterOutlet,
    HeaderComponent,
    FooterComponent,
    ToastContainerComponent,
    ScrollUpComponent,
  ],
  template: `
    <app-header />
    <main class="app-main">
      <router-outlet />
    </main>
    @defer (on idle) {
      <app-footer />
    } @placeholder {
      <!-- reserva de espaço para o rodapé até ele carregar (evita CLS) -->
      <div class="app-footer-placeholder" aria-hidden="true"></div>
    }
    @defer (on idle) {
      <app-toast-container />
      <app-scroll-up />
    }
  `,
  styles: [
    `
      :host { display: block; min-height: 100vh; }
      .app-main { min-height: 60vh; }
      .app-footer-placeholder { min-height: 320px; }
    `,
  ],
})
export class AppComponent {}
