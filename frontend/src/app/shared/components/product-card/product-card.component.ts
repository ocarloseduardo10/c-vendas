import { Component, computed, inject, input } from '@angular/core';
import { NgOptimizedImage } from '@angular/common';
import { RouterLink } from '@angular/router';
import { ButtonModule } from '@openng/optimus-ui/button';
import { TagModule } from '@openng/optimus-ui/tag';

import { Product } from '../../../core/models';
import {
  AuthService,
  CartService,
  FavoriteService,
  ProductService,
  ToastService,
} from '../../../core/services';
import { IconComponent } from '../icon/icon.component';

/**
 * Card de produto — refatorado para um visual moderno (mobile-first) com
 * Tailwind CSS v4 + componentes Optimus UI (p-button, p-tag).
 *
 * Características do novo card:
 *  - Flutuante: `rounded-2xl`, `shadow-sm` → `hover:shadow-xl` com leve
 *    elevação (`hover:-translate-y-1`).
 *  - Imagem com zoom suave no hover (`group-hover:scale-110`) via
 *    NgOptimizedImage (`fill` + `sizes` + `priority` controlado).
 *  - Badge de estado (Novo/Oferta) com `p-tag`.
 *  - Selo "Esgotado" sobreposto quando estoque = 0.
 *  - Botão de ação com largura total (`p-button` + `styleClass="w-full"`).
 *  - Favoritos como botão de ícone (apenas logado).
 *
 * Standalone + `inject()` + signals (`input`/`computed`).
 */
@Component({
  selector: 'app-product-card',
  standalone: true,
  imports: [
    RouterLink,
    NgOptimizedImage,
    ButtonModule,
    TagModule,
    IconComponent,
  ],
  templateUrl: './product-card.component.html',
  styleUrls: ['./product-card.component.scss'],
})
export class ProductCardComponent {
  /** Produto recebido do pai via signal input. */
  readonly product = input.required<Product>();

  /** Marca a imagem como prioritária (acima da dobra) para o NgOptimizedImage. */
  readonly priority = input<boolean>(false);

  private readonly cart = inject(CartService);
  private readonly favorite = inject(FavoriteService);
  private readonly auth = inject(AuthService);
  private readonly toast = inject(ToastService);

  readonly isAuthenticated = this.auth.isAuthenticated;
  readonly isFavorite = computed(() => this.favorite.has(this.product().id));
  readonly inCart = computed(() => this.cart.has(this.product().id));

  readonly img = computed(() => this.product().img || 'images/product1.jpg');
  readonly state = computed(() => this.product().state);
  readonly formattedPrice = computed(() =>
    ProductService.formatBRL(this.product().priceInCents),
  );
  /** Preço cheio riscado (só existe em oferta). */
  readonly listPrice = computed(() => {
    const list = this.product().listPriceInCents;
    return list && list > this.product().priceInCents
      ? ProductService.formatBRL(list)
      : null;
  });
  /** Percentual de desconto arredondado (ex.: −15%). */
  readonly discountPct = computed(() => {
    const list = this.product().listPriceInCents;
    if (!list || list <= this.product().priceInCents) return null;
    return Math.round((1 - this.product().priceInCents / list) * 100);
  });
  readonly stock = computed(() => this.product().stock);
  readonly soldOut = computed(() => this.stock() <= 0);
  /** Estoque baixo (≤ 5) para selo de urgência. */
  readonly lowStock = computed(() => this.stock() > 0 && this.stock() <= 5);

  /** Rótulo + severidade do p-tag conforme o estado do produto. */
  readonly tag = computed<{ label: string; severity: 'info' | 'warn' | undefined } | null>(() => {
    switch (this.state()) {
      case 'new':
        return { label: 'Novo', severity: 'info' };
      case 'sale':
        return { label: 'Oferta', severity: 'warn' };
      default:
        return null;
    }
  });

  addToCart(): void {
    const ok = this.cart.add(this.product().id);
    if (ok) {
      this.toast.success(`"${this.product().title}" adicionado ao carrinho.`);
    } else if (this.soldOut()) {
      this.toast.warning(`"${this.product().title}" está esgotado.`);
    } else {
      this.toast.warning(
        `Limite de estoque atingido para "${this.product().title}".`,
      );
    }
  }

  toggleFavorite(): void {
    if (!this.isAuthenticated()) {
      this.toast.warning('Faça login para adicionar aos favoritos.');
      return;
    }
    this.favorite.toggle(this.product().id);
    if (this.isFavorite()) {
      this.toast.success(`"${this.product().title}" adicionado aos favoritos.`);
    } else {
      this.toast.info(`"${this.product().title}" removido dos favoritos.`);
    }
  }
}
