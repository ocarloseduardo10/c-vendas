import { Injectable, computed, effect, inject, signal } from '@angular/core';

import { ApiService } from '../api/api.service';
import { apiAsset } from '../api/api-state';
import { BLOG_POSTS, BlogPost } from '../data/seed.data';

/**
 * Serviço do BLOG — melhorado com integração ao painel Filament.
 *
 * Quando o backend Laravel está ONLINE, os posts vêm da API
 * (`GET /api/v1/blog/posts`) — o que o administrador PUBLICAR no painel
 * aparece na loja automaticamente. Rascunhos ficam visíveis apenas no painel.
 *
 * Quando o backend está OFFLINE, a loja segue com os posts do seed local —
 * o blog nunca fica em branco.
 *
 * Recursos novos: filtro por TAG, busca por texto e tempo de leitura.
 */
@Injectable({ providedIn: 'root' })
export class BlogService {
  private readonly api = inject(ApiService);

  /** Posts ativos (API quando online; seed local quando offline). */
  private readonly _posts = signal<BlogPost[]>(structuredClone(BLOG_POSTS));

  readonly posts = this._posts.asReadonly();

  /** Tags disponíveis (calculadas dos posts ativos). */
  readonly tags = computed<string[]>(() =>
    [...new Set(this._posts().map((p) => p.tag).filter(Boolean))].sort(),
  );

  /** Tag selecionada no filtro (null = todas). */
  private readonly _activeTag = signal<string | null>(null);
  readonly activeTag = this._activeTag.asReadonly();

  /** Termo de busca. */
  private readonly _search = signal('');
  readonly search = this._search.asReadonly();

  /** Posts após filtro de tag + busca (mais recentes primeiro). */
  readonly filteredPosts = computed<BlogPost[]>(() => {
    const tag = this._activeTag();
    const q = this._search().trim().toLowerCase();

    return this._posts()
      .filter((p) => (tag ? p.tag === tag : true))
      .filter((p) =>
        q
          ? `${p.title} ${p.excerpt} ${p.body.join(' ')}`.toLowerCase().includes(q)
          : true,
      )
      .sort((a, b) => (b.createdAt ?? '').localeCompare(a.createdAt ?? ''));
  });

  constructor() {
    this.loadFromApi();

    // Mantém o filtro consistente se a tag ativa sumir da lista.
    effect(() => {
      const current = this._activeTag();
      if (current && !this.tags().includes(current)) {
        this._activeTag.set(null);
      }
    });
  }

  /** Carrega posts publicados do backend (se disponível). */
  private async loadFromApi(): Promise<void> {
    const response = await this.api.get<{
      data: Record<string, unknown>[];
    }>('/api/v1/blog/posts?per_page=50');

    if (!response?.data?.length) return;

    const posts: BlogPost[] = response.data
      .map((raw): BlogPost => ({
        id: raw['id'] as number,
        slug: raw['slug'] as string,
        title: raw['title'] as string,
        excerpt: raw['excerpt'] as string,
        body: (raw['body'] as string[]) ?? [],
        author: raw['author'] as string,
        date: raw['date'] as string,
        createdAt: raw['createdAt'] as string,
        img: apiAsset(raw['img'] as string),
        tag: raw['tag'] as string,
      }))
      .filter((p) => p.slug && p.title);

    if (posts.length > 0) {
      this._posts.set(posts);
    }
  }

  /** Post por slug (para a rota /blog/:slug). */
  bySlug(slug: string): BlogPost | undefined {
    return this._posts().find((p) => p.slug === slug);
  }

  /** Posts adjacentes (navegação anterior/próximo). */
  adjacent(slug: string): { prev?: BlogPost; next?: BlogPost } {
    const list = this._posts();
    const index = list.findIndex((p) => p.slug === slug);
    if (index < 0) return {};
    return {
      prev: index > 0 ? list[index - 1] : undefined,
      next: index < list.length - 1 ? list[index + 1] : undefined,
    };
  }

  /** Posts RELACIONADOS (mesma tag, sem o próprio). */
  related(slug: string, limit = 2): BlogPost[] {
    const current = this.bySlug(slug);
    if (!current) return [];

    return this._posts()
      .filter((p) => p.slug !== slug && (p.tag ? p.tag === current.tag : true))
      .slice(0, limit);
  }

  /** Tempo de leitura estimado (200 palavras/min). */
  readingMinutes(post: BlogPost): number {
    const words = post.body.join(' ').trim().split(/\s+/).length;
    return Math.max(1, Math.ceil(words / 200));
  }

  /** Seleciona uma tag no filtro (null limpa). */
  setTag(tag: string | null): void {
    this._activeTag.set(this._activeTag() === tag ? null : tag);
  }

  /** Atualiza o termo de busca. */
  setSearch(term: string): void {
    this._search.set(term);
  }
}
