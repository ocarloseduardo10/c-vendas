import { ChangeDetectionStrategy, Component, computed, input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { CardModule } from '@openng/optimus-ui/card';

import { findInfoPage, INFO_PAGES } from './info.data';
import { IconComponent } from '../../shared/components/icon/icon.component';
import { RevealDirective } from '../../shared/directives/reveal.directive';

/**
 * Página institucional reutilizável (footer) — ex.: Termos de Uso, Privacidade.
 *
 * Renderizada a partir do `slug` (ligado ao input via withComponentInputBinding
 * a partir do `data.slug` da rota). Visual moderno com Tailwind CSS v4 +
 * Optimus UI (`p-card` nas seções), hero em gradiente, índice (TOC) lateral
 * fixo no desktop e tipografia responsiva (mobile-first).
 *
 * Se o slug não existir no catálogo, mostra um estado "não encontrada".
 */
@Component({
  selector: 'app-info-page',
  changeDetection: ChangeDetectionStrategy.OnPush,
  imports: [RouterLink, CardModule, IconComponent, RevealDirective],
  template: `
    @if (page(); as p) {
      <!-- Hero -->
      <header class="hero-gradient text-white">
        <div class="mx-auto max-w-5xl px-4 py-12 sm:px-6 sm:py-16">
          <nav class="mb-6 text-sm text-white/80" aria-label="Trilha de navegação">
            <a routerLink="/home" class="hover:text-white">Início</a>
            <span class="mx-2" aria-hidden="true">/</span>
            <span class="text-white">{{ p.title }}</span>
          </nav>
          <div class="flex items-start gap-4">
            <span
              class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-white/15 ring-1 ring-white/25 backdrop-blur"
            >
              <app-icon [name]="p.icon" [size]="24" />
            </span>
            <div>
              <h1 class="font-[var(--font-display)] text-3xl leading-tight sm:text-4xl">
                {{ p.title }}
              </h1>
              <p class="mt-2 max-w-2xl text-white/90">{{ p.subtitle }}</p>
              <p class="mt-3 text-xs text-white/70">Última atualização: {{ p.updated }}</p>
            </div>
          </div>
        </div>
      </header>

      <!-- Corpo -->
      <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
        <div class="grid gap-8 lg:grid-cols-[220px_1fr]">
          <!-- Índice lateral -->
          <aside class="hidden lg:block">
            <nav
              class="sticky top-6 rounded-2xl border border-[var(--color-border)] bg-white p-4 shadow-[var(--shadow-card)]"
              aria-label="Índice desta página"
            >
              <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-[var(--color-ink-muted)]">
                Nesta página
              </h2>
              <ol class="space-y-2 text-sm">
                @for (s of p.sections; track s.heading) {
                  <li>
                    <a
                      [href]="'#' + slugAnchor(s.heading)"
                      class="text-[var(--color-ink-soft)] transition-colors hover:text-brand-ink"
                    >{{ s.heading }}</a>
                  </li>
                }
              </ol>

              <h2 class="mb-2 mt-6 text-xs font-semibold uppercase tracking-wide text-[var(--color-ink-muted)]">
                Outras páginas
              </h2>
              <ul class="space-y-2 text-sm">
                @for (other of otherPages(); track other.slug) {
                  <li>
                    <a
                      [routerLink]="['/' + other.slug]"
                      class="text-[var(--color-ink-soft)] transition-colors hover:text-brand-ink"
                    >{{ other.title }}</a>
                  </li>
                }
              </ul>
            </nav>
          </aside>

          <!-- Seções em p-card (Optimus UI) -->
          <article class="min-w-0 space-y-6">
            @for (s of p.sections; track s.heading; let i = $index) {
              <section [id]="slugAnchor(s.heading)" class="scroll-mt-24" appReveal [delay]="(i % 4) * 80">
                <p-card
                  [header]="s.heading"
                  styleClass="!rounded-2xl !border !border-[var(--color-border)] !shadow-[var(--shadow-card)]"
                >
                  <div class="space-y-3 text-[15px] leading-relaxed text-[var(--color-ink-soft)] sm:text-base">
                    @for (para of s.body; track $index) {
                      <p>{{ para }}</p>
                    }
                  </div>
                </p-card>
              </section>
            }

            <div class="flex flex-wrap gap-3 pt-2">
              <a
                routerLink="/contatos"
                class="inline-flex items-center gap-2 rounded-full bg-brand-dark px-5 py-2.5 text-sm font-medium text-white shadow-[var(--shadow-card)] transition hover:bg-[var(--color-btn-bg-hover)]"
              >
                <app-icon name="mail" [size]="16" /> Fale conosco
              </a>
              <a
                routerLink="/home"
                class="inline-flex items-center gap-2 rounded-full border border-[var(--color-border)] bg-white px-5 py-2.5 text-sm font-medium text-[var(--color-ink)] transition hover:border-brand-ink hover:text-brand-ink"
              >
                <app-icon name="chevron-left" [size]="16" /> Voltar à loja
              </a>
            </div>
          </article>
        </div>
      </div>
    } @else {
      <div class="mx-auto max-w-xl px-4 py-20 text-center">
        <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-[var(--color-brand-soft)] text-brand-ink">
          <app-icon name="help-circle" [size]="28" />
        </span>
        <h1 class="mt-4 font-[var(--font-display)] text-3xl text-[var(--color-ink)]">Página não encontrada</h1>
        <p class="mt-2 text-[var(--color-ink-soft)]">A página que você procura não existe ou foi movida.</p>
        <a routerLink="/home" class="mt-6 inline-flex items-center gap-2 rounded-full bg-brand-dark px-5 py-2.5 text-sm font-medium text-white">
          <app-icon name="house" [size]="16" /> Ir para a loja
        </a>
      </div>
    }
  `,
})
export class InfoPageComponent {
  /** Slug da página (ligado ao `data.slug` da rota via input binding). */
  readonly slug = input<string>();

  readonly page = computed(() => findInfoPage(this.slug()));

  /** Outras páginas institucionais (menu lateral). */
  readonly otherPages = computed(() =>
    INFO_PAGES.filter((p) => p.slug !== this.slug()),
  );

  /** Gera um id âncora estável a partir do título da seção. */
  slugAnchor(heading: string): string {
    return heading
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-|-$/g, '');
  }
}
