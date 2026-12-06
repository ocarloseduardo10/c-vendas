import { Component, computed, DestroyRef, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { InputTextModule } from '@openng/optimus-ui/inputtext';
import { ButtonModule } from '@openng/optimus-ui/button';

import { Product } from '../../core/models';
import { ProductService } from '../../core/services';
import { ProductCardComponent } from '../../shared/components/product-card/product-card.component';
import { IconComponent } from '../../shared/components/icon/icon.component';

/**
 * Listagem completa de produtos — refatorada mobile-first com Tailwind +
 * componentes Optimus UI (p-inputtext, p-tag, p-button).
 *
 * Recursos:
 *  - Busca on-page (`p-inputtext`) que atualiza `?q=` na URL (compartilha
 *    estado com a busca do header e com a home).
 *  - Filtros por categoria/marca vindos de `?categoria=`/`?marca=`.
 *  - Tags (`p-tag`) mostrando os filtros ativos, com remoção individual.
 *  - Ordenação por preço/nome.
 *  - Grid responsivo (2 cols no mobile → 4 no desktop).
 *  - `@if`/`@for (track)` do novo control flow.
 *
 * Standalone + `inject()` + signals.
 */
@Component({
  selector: 'app-product-list',
  standalone: true,
  imports: [
    FormsModule,
    RouterLink,
    InputTextModule,
    ButtonModule,
    ProductCardComponent,
    IconComponent,
  ],
  templateUrl: './product-list.component.html',
  styleUrls: ['./product-list.component.scss'],
})
export class ProductListComponent {
  private readonly productsService = inject(ProductService);
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly destroyRef = inject(DestroyRef);

  readonly query = signal<string>('');
  readonly categoria = signal<string>('');
  readonly marca = signal<string>('');
  readonly sort = signal<'padrao' | 'preco-asc' | 'preco-desc' | 'nome'>('padrao');

  /** Lista final exibida (filtrada + ordenada). */
  readonly items = computed<Product[]>(() => {
    let list = this.productsService.products();
    const q = this.query().trim().toLowerCase();
    const cat = this.categoria().trim();
    const brand = this.marca().trim();
    if (cat && cat !== 'all') {
      list = list.filter((p) => p.categorySlug === cat);
    }
    if (brand && brand !== 'all') {
      list = list.filter((p) => p.brand === brand);
    }
    if (q) {
      list = this.productsService.search(q);
      if (cat && cat !== 'all') {
        list = list.filter((p) => p.categorySlug === cat);
      }
      if (brand && brand !== 'all') {
        list = list.filter((p) => p.brand === brand);
      }
    }
    const sorted = [...list];
    switch (this.sort()) {
      case 'preco-asc':
        sorted.sort((a, b) => a.priceInCents - b.priceInCents);
        break;
      case 'preco-desc':
        sorted.sort((a, b) => b.priceInCents - a.priceInCents);
        break;
      case 'nome':
        sorted.sort((a, b) => a.title.localeCompare(b.title));
        break;
    }
    return sorted;
  });

  /** Filtros ativos como lista de {key, label} para renderizar p-tag. */
  readonly activeFilters = computed(() => {
    const out: { key: 'q' | 'categoria' | 'marca'; label: string }[] = [];
    const q = this.query().trim();
    const cat = this.categoria().trim();
    const brand = this.marca().trim();
    if (q) out.push({ key: 'q', label: `“${q}”` });
    if (cat && cat !== 'all') {
      const c = this.productsService.categories().find((x) => x.slug === cat);
      out.push({ key: 'categoria', label: c?.name ?? cat });
    }
    if (brand && brand !== 'all') {
      const b = this.productsService.brands().find((x) => x.slug === brand);
      out.push({ key: 'marca', label: b?.label ?? brand });
    }
    return out;
  });

  constructor() {
    this.route.queryParamMap
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe((params) => {
        this.query.set(params.get('q') ?? '');
        this.categoria.set(params.get('categoria') ?? '');
        this.marca.set(params.get('marca') ?? '');
      });
  }

  setSort(mode: 'padrao' | 'preco-asc' | 'preco-desc' | 'nome'): void {
    this.sort.set(mode);
  }

  /** Busca on-page: atualiza `?q=` na URL (merge com demais filtros). */
  search(term: string): void {
    void this.router.navigate([], {
      relativeTo: this.route,
      queryParams: { q: term.trim() || null },
      queryParamsHandling: 'merge',
    });
  }

  /** Remove um filtro individual (limpa o respectivo query param). */
  removeFilter(key: 'q' | 'categoria' | 'marca'): void {
    void this.router.navigate([], {
      relativeTo: this.route,
      queryParams: { [key]: null },
      queryParamsHandling: 'merge',
    });
  }

  /** Limpa todos os filtros de uma vez. */
  clearFilters(): void {
    void this.router.navigate([], {
      relativeTo: this.route,
      queryParams: { q: null, categoria: null, marca: null },
    });
  }
}
