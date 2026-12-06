import { Component, computed, DestroyRef, effect, inject, input, signal } from '@angular/core';
import { DOCUMENT } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';

import {
  AuthService,
  CartService,
  CommentService,
  FavoriteService,
  ProductService,
  ToastService,
} from '../../core/services';
import { Product } from '../../core/models';
import { IconComponent } from '../../shared/components/icon/icon.component';

/**
 * Detalhes do produto — reproduz o `product-details.blade.php` original:
 *   - Imagem grande à esquerda.
 *   - Título, preço, "ir para o caixa", disponibilidade, condição, marca.
 *   - Aba de comentários (somente visível se logado).
 *
 * Correção 2.5: "Produtos relacionados" agora usa a CATEGORIA real (campo
 * `categorySlug`) — antes, como `categoria === brand`, as recomendações
 * eram essencialmente por marca. Se faltarem itens da categoria, completa
 * com produtos da mesma marca (ver `ProductService.related()`).
 *
 * Comentários: persistidos em localStorage pelo `CommentService` (antes
 * existiam apenas na memória do componente e sumiam ao navegar/recarregar).
 *
 * Recebe o `id` da rota via signal input (`withComponentInputBinding`).
 */
@Component({
  selector: 'app-product-details',
  standalone: true,
  imports: [RouterLink, FormsModule, IconComponent],
  templateUrl: './product-details.component.html',
  styleUrls: ['./product-details.component.scss'],
})
export class ProductDetailsComponent {
  private readonly productsService = inject(ProductService);
  private readonly cart = inject(CartService);
  private readonly favorite = inject(FavoriteService);
  private readonly auth = inject(AuthService);
  private readonly commentsService = inject(CommentService);
  private readonly toast = inject(ToastService);
  private readonly router = inject(Router);
  private readonly doc = inject(DOCUMENT);
  private readonly destroyRef = inject(DestroyRef);

  /** ID do produto, ligado ao path param `:id` via withComponentInputBinding. */
  readonly id = input.required<number | string>();

  /**
   * Correção 6 (SEO): emite dados estruturados JSON-LD (schema.org/Product)
   * para a página de detalhes, sempre que o produto exibido muda. Isso permite
   * que mecanismos de busquem exibam rich results (preço, disponibilidade,
   * marca). O script é removido ao trocar de produto e ao destruir o
   * componente, evitando resíduos no <head>.
   */
  private jsonLdEl: HTMLScriptElement | null = null;

  constructor() {
    effect(() => this.syncProductJsonLd(this.product()));

    this.destroyRef.onDestroy(() => {
      this.jsonLdEl?.remove();
      this.jsonLdEl = null;
    });
  }

  /** ID já convertido para number (route params chegam como string). */
  readonly numericId = computed(() => Number(this.id()));

  /** Produto encontrado (undefined se não existir). */
  readonly product = computed(() =>
    this.productsService.findById(this.numericId()),
  );

  /** Nome legível da categoria real do produto. */
  readonly categoryName = computed(() => {
    const p = this.product();
    return p ? this.productsService.categoryName(p.categorySlug) : '';
  });

  /** Nome legível da marca (ex.: `dolce-e-cabbana` → `Dolce E Cabbana`). */
  brandLabel(slug: string): string {
    return slug
      .split('-')
      .map((w) => w.charAt(0).toUpperCase() + w.slice(1))
      .join(' ');
  }

  /** Outros produtos relacionados — mesma categoria primeiro, depois marca. */
  readonly related = computed(() => {
    const p = this.product();
    return p ? this.productsService.related(p.id, 4) : [];
  });

  readonly isAuthenticated = this.auth.isAuthenticated;
  readonly userName = this.auth.userName;

  /** Estoque do produto. */
  readonly stock = computed(() => this.product()?.stock ?? 0);
  readonly soldOut = computed(() => this.stock() <= 0);

  readonly isFavorite = computed(() => {
    const p = this.product();
    return p ? this.favorite.has(p.id) : false;
  });

  readonly inCart = computed(() => {
    const p = this.product();
    return p ? this.cart.has(p.id) : false;
  });

  /** Preço formatado em BRL a partir de `priceInCents` (inteiro). */
  readonly formattedPrice = computed(() => {
    const p = this.product();
    return p ? ProductService.formatBRL(p.priceInCents) : '';
  });

  /** Preço cheio riscado (só em oferta). */
  readonly listPrice = computed(() => {
    const p = this.product();
    if (!p?.listPriceInCents || p.listPriceInCents <= p.priceInCents) return null;
    return ProductService.formatBRL(p.listPriceInCents);
  });

  /** Percentual de desconto (só em oferta). */
  readonly discountPct = computed(() => {
    const p = this.product();
    if (!p?.listPriceInCents || p.listPriceInCents <= p.priceInCents) return null;
    return Math.round((1 - p.priceInCents / p.listPriceInCents) * 100);
  });

  /** Texto do comentário (textarea) — controlado por signal. */
  readonly comment = signal('');

  /** Comentários do produto — persistidos no navegador (CommentService). */
  readonly comments = computed(() => {
    const productId = this.numericId();
    return this.commentsService
      .comments()
      .filter((c) => c.productId === productId);
  });

  addToCart(): void {
    const p = this.product();
    if (!p) return;
    const ok = this.cart.add(p.id);
    if (ok) {
      this.toast.success(`"${p.title}" adicionado ao carrinho.`);
    } else if (p.stock <= 0) {
      this.toast.warning(`"${p.title}" está esgotado.`);
    } else {
      this.toast.warning(`Limite de estoque atingido para "${p.title}".`);
    }
  }

  toggleFavorite(): void {
    if (!this.isAuthenticated()) {
      this.toast.warning('Faça login para adicionar aos favoritos.');
      return;
    }
    const p = this.product();
    if (!p) return;
    this.favorite.toggle(p.id);
    if (this.isFavorite()) {
      this.toast.success(`"${p.title}" adicionado aos favoritos.`);
    } else {
      this.toast.info(`"${p.title}" removido dos favoritos.`);
    }
  }

  goToCart(): void {
    this.router.navigate(['/cart']);
  }

  postComment(): void {
    const text = this.comment().trim();
    if (text.length < 3) {
      this.toast.warning('Escreva um comentário antes de enviar.');
      return;
    }
    const p = this.product();
    if (!p) return;
    this.commentsService.post(p.id, this.userName() ?? 'Usuário', text);
    this.comment.set('');
    this.toast.success('Comentário publicado!');
  }

  /** Hora atual (HH:MM) exibida no form de comentário. */
  now(): string {
    const d = new Date();
    return d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
  }

  /** Formata a data ISO de um comentário para exibição. */
  formatDate(iso: string): string {
    return CommentService.formatDate(iso);
  }

  /** Helper exposto ao template para formatar preços em centavos. */
  formatPrice(priceInCents: number): string {
    return ProductService.formatBRL(priceInCents);
  }

  // ----------------- SEO: dados estruturados (correção 6) -----------------

  /** Sincroniza o script JSON-LD do produto no <head>. */
  private syncProductJsonLd(p: Product | undefined): void {
    this.jsonLdEl?.remove();
    this.jsonLdEl = null;
    if (!p) return;

    const data = {
      '@context': 'https://schema.org/',
      '@type': 'Product',
      name: p.title,
      image: [this.absoluteUrl(p.img)],
      description: p.description,
      sku: String(p.id),
      brand: { '@type': 'Brand', name: this.brandLabel(p.brand) },
      category: this.productsService.categoryName(p.categorySlug),
      offers: {
        '@type': 'Offer',
        url: this.absoluteUrl(`/product-details/${p.id}`),
        priceCurrency: 'BRL',
        price: (p.priceInCents / 100).toFixed(2),
        availability:
          p.stock > 0
            ? 'https://schema.org/InStock'
            : 'https://schema.org/OutOfStock',
      },
    };

    const el = this.doc.createElement('script');
    el.type = 'application/ld+json';
    el.text = JSON.stringify(data);
    this.doc.head.appendChild(el);
    this.jsonLdEl = el;
  }

  /** Converte um caminho relativo em URL absoluta (necessária no JSON-LD). */
  private absoluteUrl(path: string): string {
    if (typeof window === 'undefined') return path;
    try {
      return new URL(path, window.location.origin).href;
    } catch {
      return path;
    }
  }
}
