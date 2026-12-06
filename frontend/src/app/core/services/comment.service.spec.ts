import { describe, it, expect, beforeEach } from 'vitest';
import { TestBed } from '@angular/core/testing';
import { provideZonelessChangeDetection } from '@angular/core';

import { CommentService } from './comment.service';

/** Aguarda a execução dos `effect()` de persistência (assíncronos no modo zoneless). */
const flushEffects = () => new Promise((r) => setTimeout(r, 10));

describe('CommentService', () => {
  let service: CommentService;

  beforeEach(() => {
    localStorage.clear();
    TestBed.configureTestingModule({
      providers: [provideZonelessChangeDetection()],
    });
    service = TestBed.inject(CommentService);
  });

  it('publica comentário com autor, texto e data', () => {
    const comment = service.post(1, 'Carlos', 'Ótimo produto!');
    expect(comment.productId).toBe(1);
    expect(comment.user).toBe('Carlos');
    expect(comment.text).toBe('Ótimo produto!');
    expect(comment.createdAt).toBeTruthy();
  });

  it('persiste comentários por produto em localStorage', async () => {
    service.post(1, 'Carlos', 'Comentário do produto 1');
    service.post(2, 'Ana', 'Comentário do produto 2');
    await flushEffects();
    const saved = JSON.parse(
      localStorage.getItem('c-vendas.comments.v1') ?? '[]',
    );
    expect(saved).toHaveLength(2);
  });

  it('filtra comentários por produto', () => {
    service.post(1, 'Carlos', 'Do produto 1');
    service.post(2, 'Ana', 'Do produto 2');
    service.post(1, 'Bia', 'Do produto 1 de novo');

    const ofProduct1 = service.comments().filter((c) => c.productId === 1);
    expect(ofProduct1).toHaveLength(2);
    expect(ofProduct1.every((c) => c.productId === 1)).toBe(true);
  });

  it('IDs são crescentes e coerentes com o que já está salvo', () => {
    const first = service.post(1, 'A', 'primeiro');
    const second = service.post(1, 'B', 'segundo');
    expect(second.id).toBe(first.id + 1);
  });
});
