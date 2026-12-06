import { Component, computed, inject } from '@angular/core';
import { RouterLink } from '@angular/router';

import { ProductService } from '../../core/services';
import { ProductCardComponent } from '../../shared/components/product-card/product-card.component';
import { IconComponent } from '../../shared/components/icon/icon.component';
import { RevealDirective } from '../../shared/directives/reveal.directive';

/**
 * Moda do Momento — no original era só `<h1 class="text-center">Moda do Momento</h1>`.
 * Aqui construímos uma página real com hero em gradiente e blocos de moda
 * (Novidades, Promoções, Mais Vistos) com animação reveal ao scrollar.
 */
@Component({
  selector: 'app-moda-do-momento',
  standalone: true,
  imports: [RouterLink, ProductCardComponent, IconComponent, RevealDirective],
  templateUrl: './moda-do-momento.component.html',
  styleUrls: ['./moda-do-momento.component.scss'],
})
export class ModaDoMomentoComponent {
  private readonly products = inject(ProductService);

  /** Novidades — produtos com state === 'new'. */
  readonly novidades = computed(() =>
    this.products.products().filter((p) => p.state === 'new'),
  );

  /** Promoções — produtos com state === 'sale'. */
  readonly promocoes = computed(() =>
    this.products.products().filter((p) => p.state === 'sale'),
  );

  /** Mais vistos — primeiros 4 do catálogo. */
  readonly maisVistos = computed(() => this.products.products().slice(0, 4));

  /** Blocos (Novidades / Promoções / Mais Vistos) para o template. */
  readonly blocos = computed(() => [
    { key: 'novidades', title: 'Novidades', dot: 'bg-emerald-500', items: this.novidades() },
    { key: 'promocoes', title: 'Promoções', dot: 'bg-rose-500', items: this.promocoes() },
    { key: 'mais-vistos', title: 'Mais Vistos', dot: 'bg-brand', items: this.maisVistos() },
  ]);
}
