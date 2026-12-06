import { Component, computed, inject, input } from '@angular/core';
import { RouterLink } from '@angular/router';

import { BlogPost } from '../../core/data/seed.data';
import { BlogService } from '../../core/services/blog.service';
import { IconComponent } from '../../shared/components/icon/icon.component';
import { RevealDirective } from '../../shared/directives/reveal.directive';

/**
 * Página de leitura do post do blog (`/blog/:slug`).
 *
 * Os posts vêm do `BlogService` — quando o backend está ONLINE, o conteúdo
 * publicado no painel Filament aparece automaticamente aqui (rascunhos
 * ficam visíveis apenas no painel). Quando OFFLINE, os posts locais do
 * seed mantêm o blog no ar.
 *
 * A URL pública usa o SLUG do post (legível e SEO-friendly). O slug vem do
 * roteador via `withComponentInputBinding` como signal input. Layout com
 * hero em gradiente, capa, corpo com tipografia confortável, tempo de
 * leitura, posts relacionados (mesma tag) e navegação anterior/próximo.
 */
@Component({
  selector: 'app-blog-post',
  standalone: true,
  imports: [RouterLink, IconComponent, RevealDirective],
  templateUrl: './blog-post.component.html',
  styleUrl: './blog-post.component.scss',
})
export class BlogPostComponent {
  private readonly blogService = inject(BlogService);

  /** Exposto para o template (tempo de leitura dos relacionados). */
  readonly blog = this.blogService;

  /** Slug do post via rota (withComponentInputBinding). */
  readonly slug = input.required<string>();

  /** Post correspondente ao slug (undefined se inexistente). */
  readonly post = computed<BlogPost | undefined>(() => this.blogService.bySlug(this.slug()));

  /** Posts adjacentes para navegação "anterior/próximo" (por data). */
  readonly adjacent = computed<{ prev?: BlogPost; next?: BlogPost }>(() =>
    this.blogService.adjacent(this.slug()),
  );

  /** Posts relacionados (mesma tag, sem o próprio). */
  readonly related = computed<BlogPost[]>(() => this.blogService.related(this.slug(), 2));

  /** Tempo de leitura estimado (minutos). */
  readonly readingMinutes = computed(() =>
    this.post() ? this.blogService.readingMinutes(this.post()!) : 0,
  );
}
