import { Component, inject } from '@angular/core';
import { Router, RouterLink } from '@angular/router';

import { AuthService, CartService, ProductService, ToastService } from '../../core/services';
import { IconComponent } from '../../shared/components/icon/icon.component';

/**
 * Carrinho de compras — reproduz o `cart.blade.php` original.
 *
 * Funcionalidades mantidas do `script.js` + `cart.js`:
 *  - Tabela com imagem, descrição, preço, quantidade (+/-), total e remover.
 *  - Cálculo de total por item e total geral reativo.
 *  - Botão "Ir para o caixa" que abre a tela de pagamento.
 *
 * O `CartService` respeita o estoque do catálogo: `increment()` limita a
 * quantidade e `setQuantity()` trata `<= 0` removendo o item (correção 2.6).
 */
@Component({
  selector: 'app-cart',
  standalone: true,
  imports: [RouterLink, IconComponent],
  templateUrl: './cart.component.html',
  styleUrls: ['./cart.component.scss'],
})
export class CartComponent {
  private readonly cartService = inject(CartService);
  private readonly auth = inject(AuthService);
  private readonly toast = inject(ToastService);
  private readonly router = inject(Router);

  readonly items = this.cartService.items;
  readonly total = this.cartService.total;
  readonly totalNumber = this.cartService.totalNumber;
  readonly count = this.cartService.count;

  readonly isAuthenticated = this.auth.isAuthenticated;

  increment(id: number): void {
    const ok = this.cartService.increment(id);
    if (!ok) {
      const item = this.items().find((i) => i.id === id);
      this.toast.warning(
        item
          ? `Limite de estoque (${item.product.stock}) atingido para "${item.product.title}".`
          : 'Limite de estoque atingido.',
      );
    }
  }

  decrement(id: number): void {
    this.cartService.decrement(id);
  }

  setQuantity(id: number, event: Event): void {
    const value = Number((event.target as HTMLInputElement).value);
    if (!Number.isNaN(value)) {
      // `<= 0` remove o item (comportamento do serviço, correção 2.6).
      this.cartService.setQuantity(id, value);
    }
  }

  remove(id: number): void {
    this.cartService.remove(id);
    this.toast.info('Item removido do carrinho.');
  }

  clear(): void {
    this.cartService.clear();
    this.toast.info('Carrinho esvaziado.');
  }

  /** Estoque restante do produto (usado no `max` do input de quantidade). */
  stockOf(id: number): number {
    return this.items().find((i) => i.id === id)?.product.stock ?? 0;
  }

  /** Preço unitário formatado em BRL a partir de `priceInCents`. */
  unitPrice(id: number): string {
    const item = this.items().find((i) => i.id === id);
    return item ? ProductService.formatBRL(item.product.priceInCents) : '';
  }

  itemTotal(id: number): string {
    const item = this.items().find((i) => i.id === id);
    return item ? this.cartService.itemTotal(item) : '';
  }

  checkout(): void {
    if (!this.isAuthenticated()) {
      this.toast.warning('Faça login para finalizar a compra.');
      this.router.navigate(['/login'], { queryParams: { returnUrl: '/payment' } });
      return;
    }
    this.router.navigate(['/payment']);
  }
}
