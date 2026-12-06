import { Component, inject, signal } from '@angular/core';
import { Router, RouterLink, RouterLinkActive } from '@angular/router';
import { DrawerModule } from '@openng/optimus-ui/drawer';

import { environment } from '../../../environments/environment';
import { AuthService, CartService, FavoriteService } from '../../core/services';
import { SearchBoxComponent } from '../../shared/components/search-box/search-box.component';
import { IconComponent } from '../../shared/components/icon/icon.component';

/**
 * Header modernizado — barra única **sticky** com `backdrop-blur` (Tailwind).
 *
 * Estrutura:
 *   1. Faixa fina (desktop): telefone, e-mail e redes sociais.
 *   2. Barra principal sticky: logo + navegação (desktop) + busca + ações
 *      de usuário/carrinho. No mobile, a navegação vira um **drawer
 *      off-canvas** (`p-drawer` do Optimus UI) acionado pelo hamburger.
 *
 * Toda a contagem de carrinho/favoritos vem de Signals (reatividade nativa).
 * Standalone + `inject()`.
 */
@Component({
  selector: 'app-header',
  standalone: true,
  imports: [
    RouterLink,
    RouterLinkActive,
    DrawerModule,
    SearchBoxComponent,
    IconComponent,
  ],
  templateUrl: './header.component.html',
  styleUrls: ['./header.component.scss'],
})
export class HeaderComponent {
  private readonly auth = inject(AuthService);
  private readonly cart = inject(CartService);
  private readonly favorite = inject(FavoriteService);
  private readonly router = inject(Router);

  /** Drawer mobile aberto/fechado (controla o p-drawer). */
  readonly drawerVisible = signal(false);

  readonly userName = this.auth.userName;
  readonly isAuthenticated = this.auth.isAuthenticated;
  /** Administrador logado? Exibe o atalho para o painel Filament. */
  readonly isAdmin = this.auth.isAdmin;

  /** URL do painel administrativo (mesmo servidor da API em dev). */
  readonly adminUrl = `${(environment.apiBaseUrl ?? '')}/admin`;

  readonly cartCount = this.cart.count;
  readonly favoriteCount = this.favorite.count;

  /** Caminho estático para o logo (SVG vetorial — nítido em qualquer tela). */
  readonly logo = 'images/logo.svg';

  /** Links principais do menu. */
  readonly mainLinks = [
    { path: '/home', label: 'Início' },
    { path: '/list-products', label: 'Produtos' },
    { path: '/blog', label: 'Blog' },
    { path: '/moda-do-momento', label: 'Moda do Momento' },
    { path: '/contatos', label: 'Contatos' },
  ];

  /** Abre o drawer mobile. */
  openDrawer(): void {
    this.drawerVisible.set(true);
  }

  /** Fecha o drawer (ao navegar ou clicar fora). */
  closeDrawer(): void {
    this.drawerVisible.set(false);
  }

  /** Logout: limpa a sessão e volta para a home. */
  logout(): void {
    this.auth.logout();
    this.closeDrawer();
    this.router.navigateByUrl('/');
  }
}
