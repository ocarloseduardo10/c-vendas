# C-Vendas

Reimplementação moderna do projeto **e-vendas** (Laravel 5 + jQuery) usando **Angular 22**.

> App de e-commerce com catálogo, carrinho, favoritos, login, conta, pagamento e
> busca por autocomplete, mantendo a identidade visual original (laranja
> `#FE980F` + creme `#F0F0E9`) mas reescrito com a stack mais moderna do Angular.

## Requisitos

| Ferramenta  | Versão exigida                          |
| ----------- | --------------------------------------- |
| Node.js     | `^22.22.3` ou `^24.15.0` (ou superior)  |
| npm         | 10+                                     |
| TypeScript  | `~6.0` (instalado automaticamente)      |

As versões seguem a tabela oficial de compatibilidade do Angular 22.

## O que o projeto faz

O `c-vendas` reproduz todas as funcionalidades do `e-vendas` original:

| Rota Angular             | Rota Laravel original          | Descrição                                            |
| ------------------------ | ------------------------------ | ---------------------------------------------------- |
| `/`                      | `/`                            | Home com slider + categorias + produtos              |
| `/home`                  | `/home`                        | Home (mesma página, sem filtro de categoria)         |
| `/home/:categoria`       | `/home/{categoria}`            | Home filtrada por categoria **ou** marca             |
| `/list-products`         | `/list-products`               | Listagem completa, com busca e ordenação             |
| `/product-details/:id`   | `/product-details/{products}`  | Detalhes + comentários + relacionados                |
| `/cart`                  | `/cart`                        | Carrinho com quantidade +/- e total                  |
| `/favorites`             | `/favorites`                   | Favoritos (localStorage)                             |
| `/login`                 | `/login`                       | Login + cadastro lado a lado                         |
| `/account`               | `/account` (protegido)         | Painel do usuário + histórico de pedidos (authGuard) |
| `/contatos`              | `/contatos`                    | Formulário de contato + info                         |
| `/blog`                  | `/blog`                        | Blog com posts de moda                               |
| `/blog/:id`              | —                              | Página de leitura do post (link "Ler mais")          |
| `/moda-do-momento`       | `/moda-do-momento`             | Novidades, promoções e mais vistos                   |
| `/payment`               | `/payment` (protegido)         | **Checkout simulado** (demonstração — ver abaixo)    |

> Nota: o carousel "Itens Recomendados" é parte da home, não uma rota separada.

## Stack & destaques Angular 22

- **Standalone components** (sem NgModules).
- **Signals** para todo o estado reativo (cart, favorites, auth, search,
  carrossel, paginação de recomendados).
- **Zoneless** (`provideZonelessChangeDetection`) — o projeto não usa mais
  `zone.js`; toda a detecção de mudança vem de Signals/eventos.
- **`computed()`** para estados derivados (totais, contagem de badges, filtros).
- **`effect()`** para persistência automática em `sessionStorage`/`localStorage`
  (mesmas chaves do `cart.js` original: `itens` e `favorite`).
- **`input()` signals** + `withComponentInputBinding()` para ler parâmetros de
  rota direto no componente (ex.: `id` em `/product-details/:id`).
- **Reactive Forms tipados** (`NonNullableFormBuilder` + `Validators.required` /
  `email` / `minLength`) com mensagens de erro individuais por campo nos
  formulários de contato, login, cadastro e checkout.
- **`CanActivateFn`** (functional guard) para proteger rotas autenticadas.
- **Lazy loading** via `loadComponent` em todas as rotas — bundle inicial menor.
- **Novo control flow** (`@if`, `@for`) em todos os templates.
- **`@defer (on idle / on viewport)`** para componentes secundários (toasts,
  scroll-up, mapa de contatos) e imagens fora da dobra.
- **`NgOptimizedImage`** nas imagens dos produtos (modo `fill` + lazy).
- **Títulos de página por rota** via `TitleStrategy`: as rotas declaram só o
  título da página e a estratégia compõe `<título> | C-Vendas` — rotas
  dinâmicas (produto/categoria/post) usam `title: ResolveFn<string>`.
- **Ícones SVG reutilizáveis** (`app-icon`): kit inline no estilo Lucide
  (traço 2px, 24×24) — não depende de fontes de ícone e funciona em qualquer
  página (corrige os `.fa` que só existiam no CSS do Header).
- **Vitest** como runner de testes (`ng test`), substituindo o Karma — suíte
  cobre carrinho, catálogo, pedidos, comentários, newsletter e timers.
- **`inject()`** em vez de construtores grandes.

## Arquitetura

```
src/app/
├── app.component.ts        # raiz: header + router-outlet + footer (+ @defer: toast, scroll-up)
├── app.config.ts           # providers (zoneless + router + TitleStrategy)
├── app.routes.ts           # todas as rotas com loadComponent (lazy) e títulos
│
├── core/                   # camada de domínio (sem UI)
│   ├── models/             # Product, User, CartItem, Category, Brand, Order
│   ├── services/           # Product, Cart, Favorite, Auth, Toast,
│   │                       # Order, Comment, Newsletter (signals + localStorage)
│   ├── guards/             # authGuard (CanActivateFn)
│   ├── utils/              # timer.ts (setTimeoutUntilDestroyed via DestroyRef)
│   └── data/               # seed.data.ts (produtos/categorias/marcas/posts/usuários)
│
├── layout/                 # shell fixo da aplicação
│   ├── header/             # 3 faixas + nav sticky + SearchBox + redes sociais
│   └── footer/             # widgets + newsletter funcional + copyright
│
├── shared/                 # componentes reutilizáveis
│   └── components/
│       ├── product-card/    # card de produto (NgOptimizedImage + estoque)
│       ├── search-box/      # autocomplete (título, descrição, marca, categoria)
│       ├── icon/            # kit de ícones SVG (estilo Lucide)
│       ├── toast/           # container de notificações
│       └── scroll-up/       # botão voltar ao topo
│
└── features/               # telas (cada uma carregada lazy)
    ├── home/               # slider + sidebar (categorias × marcas) + produtos + recomendados
    ├── products/           # list-products + product-details
    ├── cart/               # cart + favorites
    ├── auth/               # login + signup (reactive forms)
    ├── account/            # painel do usuário + histórico de pedidos (guard)
    ├── contact/            # formulário de contato (reactive forms)
    ├── blog/               # listagem de posts + post completo (/blog/:id)
    ├── moda/               # moda do momento (novidades/promoções)
    └── payment/            # checkout simulado (reactive forms + OrderService)
```

## O que mudou em relação ao e-vendas original

- Antes: jQuery + AJAX carregando partes HTML (`ajaxPages.js`). Agora: SPA
  com rotas e lazy loading. O carousel da home usa um `setInterval` de 6s
  para o auto-play — limpo via `DestroyRef` quando o componente é destruído
  e desativado quando o usuário prefere `prefers-reduced-motion`. Todos os
  demais timers de UI (checkout, login, contato) usam
  `setTimeoutUntilDestroyed()` e são cancelados na navegação.
- Antes: estado de carrinho/favoritos espalhado em `sessionStorage`/`localStorage`
  lido por jQuery. Agora: serviços Angular com Signals + `effect()` de
  persistência automática. Favoritos E carrinho são particionados por
  usuário: cada conta tem a própria chave de armazenamento e, no login, o
  carrinho de convidado é MESCLADO no carrinho da conta (quantidades
  somadas, limitadas ao estoque); no logout, o carrinho recarrega o estado
  de convidado.
- Antes: blade `@if(Auth::check())`. Agora: `authGuard` funcional + signal
  `authService.isAuthenticated`. O guard preserva a URL original em `returnUrl`.
- Categorias × marcas separadas: o seed original usava `categoria === brand`
  (ex.: `gucci`). Agora existem categorias comerciais independentes
  (Camisas, Camisetas, Vestidos, Ternos, Calçados...) com id, slug e nome —
  as recomendações de produtos relacionados seguem a categoria real.
- Funcionalidades antes fictícias agora operam localmente: blog com página de
  leitura (`/blog/:id`), newsletter com cadastro/dedupe em localStorage,
  comentários persistidos por produto, busca em título + descrição + marca +
  categoria, pedidos com histórico e baixa de estoque simulada. Cada pedido
  registra o `userId` de quem o criou e "Minha Conta" lista apenas o
  histórico do usuário autenticado; o checkout valida o estoque de TODOS os
  itens e rejeita o pedido inteiro se um único item estiver insuficiente,
  além de possuir guarda contra submissões duplicadas.
- Design mantém a paleta laranja/creme do original, com contraste WCAG AA:
  textos laranja sobre claro usam `#B85B00` (4,63:1) / `#A05100` (5,00:1 sobre
  creme); botões usam fundo `#B85B00` com texto branco; sobre o laranja da
  identidade o texto é escuro `#363432` (5,73:1). O `#FE980F` fica reservado
  para elementos decorativos.
- Acessibilidade: navegação principal ÚNICA e sticky (menu + busca),
  controles do carrossel como `<button>` nativos com botão de pausa da
  rotação automática (WCAG 2.2.2), busca com padrão ARIA combobox completo
  (setas, `aria-activedescendant`, Escape) e "Sair" como `<button>`.

## Limites de segurança — LEIA ANTES DE USAR EM PRODUÇÃO

Este projeto é uma **demonstração**. Não está pronto para produção. Os
dados (produtos, usuários, favoritos, carrinho, pedidos) são armazenados
localmente no navegador e **NÃO** são validados por um servidor.

| Área         | Situação atual (demonstração)                        | O que uma loja real precisaria                              |
| ------------ | ----------------------------------------------------- | ------------------------------------------------------------ |
| Usuários     | Mock em localStorage (senhas em texto puro)           | Backend com hash bcrypt/argon2                               |
| Sessão       | Objeto `user` em localStorage (editável no DevTools)  | Cookies HttpOnly, Secure, SameSite + CSRF                    |
| Autorização  | `authGuard` Angular (protege apenas navegação)        | Autorização no servidor em cada operação sensível            |
| Produtos     | Catálogo estático em `seed.data.ts`                   | API + banco de dados                                         |
| Preços       | Calculados no navegador a partir de `priceInCents`    | Preço confirmado no servidor no momento do pedido            |
| Estoque      | Simulado no navegador (campo `stock` + baixa local)   | Controle transacional no servidor                            |
| Pedidos      | Persistidos no localStorage com número `DEMO-XXXXXX`, isolados por `userId` | Pedido persistido no banco e integrado ao gateway |
| Pagamento    | Simulação (`setTimeoutUntilDestroyed`), sem gateway   | Gateway com tokenização (Stripe, PagarMe, etc.)              |
| Contato      | Formulário validado localmente, sem envio             | API de e-mail ou mensagens                                   |
| Newsletter   | Cadastro local (localStorage), sem double opt-in      | Serviço de e-mail marketing com confirmação                  |
| Comentários  | Persistidos apenas no navegador                       | API de reviews com moderação                                 |

### Recomendações para uma versão comercial

1. **Backend com autenticação real**: senhas com hash, sessões por cookies
   HttpOnly + CSRF, rate-limit em tentativas de login.
2. **Gateway de pagamento com tokenização**: os dados do cartão NUNCA devem
   passar pelo Angular em produção. Use Stripe Elements, PagarMe, etc.
3. **Preços e estoque confirmados no servidor** antes de criar o pedido.
4. **Favoritos e carrinho sincronizados com a conta** no backend.
5. **Proteção contra open-redirect**: o `safeReturnUrl()` do `LoginComponent`
   já valida que `returnUrl` é um caminho interno — mantenha essa validação
   ao adicionar novos fluxos de redirecionamento.

> O `authGuard` Angular protege apenas a navegação da SPA. Ele **não**
> substitui a autorização no servidor. Qualquer pessoa pode editar o
> `localStorage` via DevTools e contornar o guard.

### Modernização avaliada (e não incluída por enquanto)

- **SSR/prerender**: recomendado para SEO em uma loja real; exige migrar o
  acesso a `sessionStorage`/`localStorage` para guards de plataforma e
  adicionar `@angular/ssr`. Avaliado, adiado para não arriscar a estabilidade
  desta revisão.
- **Signal Forms**: a base de formulários usa Reactive Forms tipados (estáveis
  e amplamente suportados); a migração para Signal Forms pode ser feita
  gradualmente nos formulários novos.
- **lucide-angular**: a versão atual da biblioteca ainda declara suporte até
  o Angular 21. Por isso o projeto usa um kit próprio de SVGs inline no
  estilo Lucide (`app-icon`), sem dependência externa.

## Como rodar

```bash
npm install     # instala as dependências
npm start       # dev server em http://localhost:4200
npm run build   # build de produção em dist/
npm test        # testes unitários com Vitest (ng test)
```

## Conta de demonstração (modo offline)

A loja funciona em modo standalone quando o backend está indisponível. Nesse
modo, a conta de demonstração **não possui senha fixa** — não há credenciais
gravadas no código-fonte. No login offline, a conta demo aceita qualquer senha
de 6+ caracteres (apenas simulação local; a autenticação real acontece no
backend Laravel, via Sanctum).

- E-mail da conta demo: `demo@cvendas.local`
- Para alterar a conta padrão, edite `SEED_USERS` em `src/app/core/data/seed.data.ts`
  (nunca adicione senhas ou credenciais reais nesse arquivo).

## Licença

A loja C-Vendas é licenciada sob a [Licença MIT](../LICENSE). As dependências
(Angular, Tailwind CSS, Chart.js, ECharts etc.) mantêm suas próprias
licenças — veja `package-lock.json` para a lista completa.
