import {
  ApplicationConfig,
  inject,
  Injectable,
  provideZonelessChangeDetection,
} from '@angular/core';
import { IMAGE_LOADER, ImageLoaderConfig } from '@angular/common';
import { Meta, Title } from '@angular/platform-browser';
import {
  provideRouter,
  withComponentInputBinding,
  withInMemoryScrolling,
  TitleStrategy,
  RouterStateSnapshot,
} from '@angular/router';
// Optimus UI (fork MIT do PrimeNG) — substitui completamente o PrimeNG 22.
import { provideOptimus } from '@openng/optimus-ui/config';
import { definePreset } from '@openng/optimus-ui-themes';
import Aura from '@openng/optimus-ui-themes/aura';

import { routes } from './app.routes';

/**
 * Preset Aura customizado com a paleta PRIMÁRIA = laranja da marca C-Vendas.
 * O Aura vem com primária verde por padrão; sobrescrevemos a rampa 50–950
 * para o laranja de identidade (#FE980F) e tons derivados, alinhando botões,
 * tags e componentes do Optimus à identidade visual da loja.
 */
const CvPreset = definePreset(Aura, {
  semantic: {
    primary: {
      50: '#FFF7ED',
      100: '#FFEDD5',
      200: '#FED7AA',
      300: '#FDBA74',
      400: '#FE980F',   /* laranja de identidade (acentos claros) */
      500: '#B85B00',   /* bg de botão Optimus × branco = 4,7:1 (AA) */
      600: '#A05100',   /* hover do botão × branco = 5,7:1 (AA) */
      700: '#7A3D08',
      800: '#5C2E06',
      900: '#3B1B03',
      950: '#2A1302',
    },
  },
});

/**
 * Loader "noop" para o NgOptimizedImage: as imagens dos produtos vivem em
 * `public/images/` e são servidas como URLs relativas. Sem um loader
 * customizado, a diretiva exigiria URLs absolutas; este loader devolve o
 * `src` inalterado, permitindo usar `ngSrc="images/produto.jpg"`.
 */
const localImageLoader = (config: ImageLoaderConfig): string => config.src;

/**
 * Estratégia customizada de título — substitui a estratégia padrão do Angular
 * para compor um título dinâmico por rota a partir do campo `title` da rota.
 *
 * Correção 2.2 (títulos duplicados): as rotas declaravam o título COM a marca
 * (ex.: `C-Vendas | Início`) e esta estratégia acrescentava ` | C-Vendas`
 * novamente, gerando `C-Vendas | Início | C-Vendas` na aba do navegador.
 *
 * Agora: as rotas declaram APENAS o título da página (ex.: `Início`) e esta
 * estratégia é a ÚNICA responsável por acrescentar ` | C-Vendas`.
 *
 * Correção 6 (SEO): além do título, esta estratégia atualiza a META DESCRIPTION
 * dinamicamente por rota. Antes só existia a descrição genérica fixa no
 * index.html; agora cada página pública tem uma descrição relevante para
 * mecanismos de busca e compartilhamentos sociais.
 */
@Injectable({ providedIn: 'root' })
class PageTitleStrategy extends TitleStrategy {
  private readonly title = inject(Title);
  private readonly meta = inject(Meta);

  /** Descrições fixas das páginas estáticas mais relevantes. */
  private readonly descriptions: Record<string, string> = {
    Início: 'C-Vendas: as melhores modas do momento. Compre online roupas e acessórios com os melhores preços do mercado.',
    'Todos os Produtos': 'Catálogo completo da C-Vendas: camisas, polos, camisetas, vestidos, ternos e calçados das melhores marcas.',
    Carrinho: 'Revise os itens do seu carrinho de compras na C-Vendas antes de finalizar o pedido.',
    Favoritos: 'Sua lista de produtos favoritos na C-Vendas.',
    Pagamento: 'Finalize seu pedido na C-Vendas: cartão, boleto ou PIX (com 5% de desconto).',
    Login: 'Acesse sua conta C-Vendas para acompanhar pedidos e favoritos.',
    'Minha Conta': 'Veja seu histórico de pedidos e dados de conta na C-Vendas.',
    Contatos: 'Fale com a C-Vendas: telefone, e-mail e endereço para atendimento.',
    Blog: 'Blog C-Vendas: tendências de moda, guis de estilo e dicas de guarda-roupa.',
    'Moda do Momento': 'Moda do momento na C-Vendas: os looks e peças em destaque desta estação.',
  };

  override updateTitle(state: RouterStateSnapshot): void {
    const routeTitle = this.buildTitle(state);
    const base = 'C-Vendas';
    if (routeTitle) {
      this.title.setTitle(`${routeTitle} | ${base}`);
      this.updateDescription(routeTitle);
    } else {
      this.title.setTitle(`${base} | As Melhores Modas do Momento`);
      this.updateDescription('Início');
    }
  }

  /**
   * Atualiza (ou cria) a meta description. Páginas dinâmicas (detalhes de
   * produto / post do blog) recebem uma descrição derivada do título.
   */
  private updateDescription(routeTitle: string): void {
    const fixed = this.descriptions[routeTitle];
    const content =
      fixed ??
      `${routeTitle} na loja C-Vendas — compre online com os melhores preços do mercado.`;
    this.meta.updateTag({ name: 'description', content });
  }
}

/**
 * Configuração raiz da aplicação C-Vendas.
 *
 * - provideZonelessChangeDetection: aplicação SEM zone.js (Angular 22) —
 *   todo o estado é gerenciado com Signals, então a detecção de mudanças
 *   é acionada por signals/events sem o patch de Zone.
 * - withComponentInputBinding: permite que parâmetros de rota virem `input()` signals nos componentes.
 * - withInMemoryScrolling: ao navegar, sobe para o topo e reseta a posição de scroll.
 * - TitleStrategy customizada: títulos dinâmicos por rota para SEO/acessibilidade.
 */
export const appConfig: ApplicationConfig = {
  providers: [
    provideZonelessChangeDetection(),
    // Optimus UI v2 (fork MIT do PrimeNG) — preset Aura, apenas modo claro,
    // numa camada CSS própria para não conflitar com os utilitários do
    // Tailwind v4. App zoneless: Optimus usa animações CSS (@primeuix/motion),
    // sem depender de @angular/animations.
    provideOptimus({
      theme: {
        preset: CvPreset,
        options: {
          darkModeSelector: false,
          cssLayer: {
            name: 'optimus',
            order: 'theme, base, optimus, utilities',
          },
        },
      },
    }),
    // NgOptimizedImage com loader noop — imagens locais em public/images.
    { provide: IMAGE_LOADER, useValue: localImageLoader },
    // ECharts (ngx-echarts) é registrado no componente da conta (lazy),
    // para não pesar o bundle inicial — só carrega quando o dashboard abre.
    provideRouter(
      routes,
      withComponentInputBinding(),
      withInMemoryScrolling({ scrollPositionRestoration: 'top', anchorScrolling: 'enabled' }),
    ),
    { provide: TitleStrategy, useClass: PageTitleStrategy },
  ],
};
