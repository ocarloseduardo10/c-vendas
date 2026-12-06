import { Component, inject } from '@angular/core';
import { Router, RouterLink } from '@angular/router';

import {
  AuthService,
  CartService,
  FavoriteService,
  ProductService,
  ToastService,
} from '../../core/services';
import { IconComponent } from '../../shared/components/icon/icon.component';

/**
 * Favoritos — reproduz `favorites.blade.php` original.
 *
 * Listagem em tabela, com botão "Adicionar ao carrinho" e "Remover dos favoritos".
 * Persistência em localStorage, separada por usuário autenticado.
 */
@Component({
  selector: 'app-favorites',
  standalone: true,
  imports: [RouterLink, IconComponent],
  templateUrl: './favorites.component.html',
  styleUrls: ['./favorites.component.scss'],
})
export class FavoritesComponent {
  private readonly favoriteService = inject(FavoriteService);
  private readonly cartService = inject(CartService);
  private readonly auth = inject(AuthService);
  private readonly toast = inject(ToastService);
  private readonly router = inject(Router);

  readonly items = this.favoriteService.items;
  readonly count = this.favoriteService.count;

  readonly isAuthenticated = this.auth.isAuthenticated;

  remove(id: number): void {
    this.favoriteService.remove(id);
    this.toast.info('Item removido dos favoritos.');
  }

  addToCart(id: number, title: string): void {
    const ok = this.cartService.add(id);
    if (ok) {
      this.toast.success(`"${title}" adicionado ao carrinho.`);
    } else {
      this.toast.error('Não foi possível adicionar: produto esgotado ou não encontrado.');
    }
  }

  /** Preço unitário formatado em BRL a partir de `priceInCents`. */
  unitPrice(id: number): string {
    const item = this.items().find((i) => i.id === id);
    return item ? ProductService.formatBRL(item.product.priceInCents) : '';
  }

  addAllToCart(): void {
    if (this.items().length === 0) {
      this.toast.warning('Você não tem favoritos.');
      return;
    }
    let added = 0;
    for (const it of this.items()) {
      if (this.cartService.add(it.id)) added++;
    }
    if (added > 0) {
      this.toast.success(`${added} ${added === 1 ? 'item adicionado' : 'itens adicionados'} ao carrinho.`);
      this.router.navigate(['/cart']);
    } else {
      this.toast.error('Nenhum item pôde ser adicionado (esgotados ou indisponíveis).');
    }
  }
}
