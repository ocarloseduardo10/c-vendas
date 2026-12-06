import { Component, inject } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';

import { BlogPost } from '../../core/data/seed.data';
import { BlogService } from '../../core/services/blog.service';
import { IconComponent } from '../../shared/components/icon/icon.component';
import { RevealDirective } from '../../shared/directives/reveal.directive';

/**
 * Página de Blog — listagem de posts gerenciados no painel Filament.
 *
 * Quando o backend está ONLINE, exibe o que o administrador PUBLICOU
 * (rascunhos ficam só no painel). Quando OFFLINE, usa os posts locais
 * do seed — o blog nunca fica em branco.
 *
 * Recursos: filtro por TAG, busca por texto, tempo de leitura e
 * ordenação por data de publicação (mais recentes primeiro).
 */
@Component({
  selector: 'app-blog',
  standalone: true,
  imports: [FormsModule, RouterLink, IconComponent, RevealDirective],
  templateUrl: './blog.component.html',
  styleUrl: './blog.component.scss',
})
export class BlogComponent {
  private readonly blog = inject(BlogService);

  /** Posts após filtro de tag + busca. */
  readonly posts = this.blog.filteredPosts;

  /** Tags disponíveis para o filtro. */
  readonly tags = this.blog.tags;

  /** Tag selecionada (null = todas). */
  readonly activeTag = this.blog.activeTag;

  /** Termo de busca. */
  readonly search = this.blog.search;

  /** Total de posts publicados (sem filtro). */
  readonly total = () => this.blog.posts().length;

  /** Seleciona/cancela a tag do filtro. */
  setTag(tag: string | null): void {
    this.blog.setTag(tag);
  }

  /** Atualiza o termo de busca. */
  setSearch(term: string): void {
    this.blog.setSearch(term);
  }

  /** Tempo de leitura estimado do post (minutos). */
  readingMinutes(post: BlogPost): number {
    return this.blog.readingMinutes(post);
  }
}
