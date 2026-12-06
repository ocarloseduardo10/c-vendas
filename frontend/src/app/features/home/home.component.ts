import {
  Component,
  computed,
  DestroyRef,
  inject,
  input,
  OnInit,
  signal,
} from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { CarouselModule } from '@openng/optimus-ui/carousel';
import { DrawerModule } from '@openng/optimus-ui/drawer';

import { Product } from '../../core/models';
import { ProductService } from '../../core/services';
import { ProductCardComponent } from '../../shared/components/product-card/product-card.component';
import { IconComponent } from '../../shared/components/icon/icon.component';
import { RevealDirective } from '../../shared/directives/reveal.directive';

/**
 * Página inicial — reproduz o `home.blade.php` original, modernizada.
 *
 * Layout moderno (Tailwind + PrimeNG):
 *  - Hero carousel redesenhado: banner em gradiente, tipografia de display,
 *    indicadores em pílula, setas circulares e botão de pausa acessível.
 *  - Sidebar de categorias/marcas (mantida).
 *  - Grid de itens.
 *  - Carrossel de recomendados agora usa o componente <p-carousel> do
 *    PrimeNG (responsivo via responsiveOptions), com cards do app.
 *
 * A rotação automática respeita `prefers-reduced-motion` e tem botão de
 * pausa (WCAG 2.2.2); o temporizador é encerrado no destroy (DestroyRef).
 */
@Component({
  selector: 'app-home',
  standalone: true,
  imports: [ProductCardComponent, IconComponent, RouterLink, CarouselModule, DrawerModule, RevealDirective],
  templateUrl: './home.component.html',
  styleUrls: ['./home.component.scss'],
})
export class HomeComponent implements OnInit {
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly productsService = inject(ProductService);
  private readonly destroyRef = inject(DestroyRef);

  /**
   * Recebe `categoria` do path param via signal input
   * (`withComponentInputBinding()`). Equivalente a ler `$categoria` no
   * Laravel. Pode ser uma categoria OU uma marca (slug).
   */
  readonly categoria = input<string | undefined>();

  /** Slide atual do carousel (0-based). */
  readonly currentSlide = signal(0);

  /** Drawer de categorias off-canvas (mobile). */
  readonly categoryDrawerVisible = signal(false);

  /**
   * Rotação automática pausada? (correção 3 — acessibilidade)
   * Inicia PAUSADA quando o usuário pede redução de movimento.
   */
  readonly autoplayPaused = signal(false);

  /** Identificador do intervalo da rotação automática (null = parada). */
  private autoplayId: ReturnType<typeof setInterval> | null = null;

  readonly slides = [
    {
      title: 'C-Vendas',
      subtitle: 'Novidades da Estação',
      text: 'Peças com caimento impecável e preços justos. Escolha o que combina com você e vista-se bem todos os dias.',
      img: 'images/hero.jpg',
      pricing: 'images/pricing.png',
    },
    {
      title: 'C-Vendas',
      subtitle: 'Essenciais Atemporais',
      text: 'Camisas, polos e vestidos que atravessam estações. Base de guarda-roupa com qualidade que dura.',
      img: 'images/blog1.jpg',
      pricing: 'images/pricing.png',
    },
    {
      title: 'C-Vendas',
      subtitle: 'Elegância para Eventos',
      text: 'Do jantar ao casamento: vestidos midi, alfaiataria e trench coats para ocasiões memoráveis.',
      img: 'images/blog2.jpg',
      pricing: 'images/pricing.png',
    },
  ];

  /** Categorias comerciais e marcas vindas do ProductService. */
  readonly categories = this.productsService.categories;
  readonly brands = this.productsService.brands;

  /** Índice atual do carousel de recomendados. */
  readonly recommendedIndex = signal(0);

  /** Itens recomendados (do service). */
  readonly recommended = this.productsService.recommended;

  /**
   * Itens filtrados pelo slug atual. O slug pode ser categoria OU marca —
   * os filtros são independentes: se o slug estiver entre as marcas, filtra
   * por `brand`; senão, por `categorySlug`.
   */
  readonly items = computed<Product[]>(() => {
    const slug = this.categoria();
    if (!slug || slug === 'all') {
      return this.productsService.listByCategory(null);
    }
    const isBrand = this.brands().some((b) => b.slug === slug);
    if (isBrand) {
      return this.productsService.listByBrand(slug);
    }
    return this.productsService.listByCategory(slug);
  });

  /** Título dinâmico da seção de itens. */
  readonly itemsTitle = computed(() => {
    const slug = this.categoria();
    if (!slug || slug === 'all') return 'Todos os Itens';
    const brand = this.brands().find((b) => b.slug === slug);
    if (brand) return brand.label;
    const category = this.categories().find((c) => c.slug === slug);
    if (category) return category.name;
    // Fallback: slug capitalizado.
    return slug
      .split('-')
      .map((w) => w.charAt(0).toUpperCase() + w.slice(1))
      .join(' ');
  });

  ngOnInit(): void {
    // Auto-play do carousel — só se o usuário NÃO pediu para
    // reduzir movimento (preferência de acessibilidade WCAG). Mesmo assim,
    // o botão de pausa fica disponível (correção 3).
    const prefersReduced =
      typeof window !== 'undefined' &&
      window.matchMedia &&
      window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (prefersReduced) {
      this.autoplayPaused.set(true); // começa pausado; usuário pode retomar.
      return;
    }

    this.startAutoplay();
  }

  /** Alterna a rotação automática do carousel (botão de pausa). */
  toggleAutoplay(): void {
    this.autoplayPaused.update((paused) => !paused);
    if (this.autoplayPaused()) {
      this.stopAutoplay();
    } else {
      this.startAutoplay();
    }
  }

  private startAutoplay(): void {
    if (this.autoplayId !== null) return; // já está rodando.
    this.autoplayId = setInterval(() => this.nextSlide(), 6000);
    // Encerra o temporizador quando o componente é destruído.
    this.destroyRef.onDestroy(() => this.stopAutoplay());
  }

  private stopAutoplay(): void {
    if (this.autoplayId === null) return;
    clearInterval(this.autoplayId);
    this.autoplayId = null;
  }

  /** Navega para uma categoria/marca (mesmo padrão do `/home/{slug}`). */
  goCategory(slug: string): void {
    this.router.navigate(['/home', slug]);
  }

  /** Vai para a listagem completa. */
  goAllProducts(): void {
    this.router.navigate(['/list-products']);
  }

  nextSlide(): void {
    this.currentSlide.update((i) => (i + 1) % this.slides.length);
  }
  prevSlide(): void {
    this.currentSlide.update((i) => (i - 1 + this.slides.length) % this.slides.length);
  }
  goToSlide(i: number): void {
    this.currentSlide.set(i);
  }

  /** Carousel de itens recomendados — usa o <p-carousel> do PrimeNG. */
  readonly recommendedPerPage = 3;
  readonly recommendedPages = computed(() => {
    const all = this.recommended();
    const perPage = this.recommendedPerPage;
    const pages: Product[][] = [];
    for (let i = 0; i < all.length; i += perPage) {
      pages.push(all.slice(i, i + perPage));
    }
    return pages.length ? pages : [[]];
  });
  readonly currentRecommendedPage = computed(() => this.recommendedPages()[this.recommendedIndex()] ?? []);

  /** Pontos de quebra responsivos para o p-carousel dos recomendados. */
  readonly responsiveOptions = [
    { breakpoint: '1280px', numVisible: 3, numScroll: 3 },
    { breakpoint: '1024px', numVisible: 2, numScroll: 2 },
    { breakpoint: '640px', numVisible: 1, numScroll: 1 },
  ];

  nextRecommended(): void {
    this.recommendedIndex.update((i) => (i + 1) % this.recommendedPages().length);
  }
  prevRecommended(): void {
    this.recommendedIndex.update(
      (i) => (i - 1 + this.recommendedPages().length) % this.recommendedPages().length,
    );
  }
}
