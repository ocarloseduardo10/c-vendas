import { Injectable, computed, effect, signal } from '@angular/core';

export interface ProductComment {
  id: number;
  productId: number;
  user: string;
  text: string;
  /** Data em ISO 8601. */
  createdAt: string;
}

const COMMENTS_KEY = 'c-vendas.comments.v1';

/**
 * Serviço de comentários de produtos (demonstração local).
 *
 * Antes, os comentários viviam apenas na memória do componente de detalhes
 * e desapareciam ao navegar/recarregar. Agora são persistidos no
 * localStorage por produto — funcionalidade local equivalente ao que, em
 * produção, seria uma API de reviews.
 */
@Injectable({ providedIn: 'root' })
export class CommentService {
  private nextId = 1;

  private readonly _comments = signal<ProductComment[]>(this.loadComments());

  /** Todos os comentários (mais recente primeiro). */
  readonly comments = this._comments.asReadonly();

  constructor() {
    effect(() => this.saveComments(this._comments()));
    // IDs crescentes coerentes com o que já está persistido.
    const maxId = this._comments().reduce((m, c) => Math.max(m, c.id), 0);
    this.nextId = maxId + 1;
  }

  /** Comentários de um produto (mais recente primeiro). */
  forProduct(productId: number) {
    return computed(() =>
      this._comments().filter((c) => c.productId === productId),
    );
  }

  /** Publica um comentário. Retorna o comentário criado. */
  post(productId: number, user: string, text: string): ProductComment {
    const comment: ProductComment = {
      id: this.nextId++,
      productId,
      user: user.trim() || 'Usuário',
      text: text.trim(),
      createdAt: new Date().toISOString(),
    };
    this._comments.update((list) => [comment, ...list]);
    return comment;
  }

  /** Formata a data do comentário (ex.: `20 de nov. de 2026`). */
  static formatDate(iso: string): string {
    const d = new Date(iso);
    return `${d.getDate()} ${d.toLocaleString('pt-BR', {
      month: 'short',
    })} ${d.getFullYear()}`;
  }

  // ----------------- Persistência -----------------

  private loadComments(): ProductComment[] {
    if (typeof localStorage === 'undefined') return [];
    try {
      const raw = localStorage.getItem(COMMENTS_KEY);
      if (!raw) return [];
      const parsed = JSON.parse(raw);
      return Array.isArray(parsed) ? (parsed as ProductComment[]) : [];
    } catch {
      return [];
    }
  }

  private saveComments(comments: ProductComment[]): void {
    if (typeof localStorage === 'undefined') return;
    try {
      localStorage.setItem(COMMENTS_KEY, JSON.stringify(comments));
    } catch {
      /* quota cheia — ignorado */
    }
  }
}
