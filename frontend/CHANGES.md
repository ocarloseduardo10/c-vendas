# C-Vendas — Correções aplicadas (rodada de defeitos)

Resumo das correções dos defeitos relatados, com os arquivos alterados e a
verificação realizada. Idioma: português (BR), igual ao projeto.

**Verificação:** `ng build` (produção) OK; `ng test --watch=false` → **114/114
testes passando em 13 arquivos**. Verificado com **Node v24.22.3**
(satisfaz `^24.15.0` do `engines`).

---

## 2.1 Validação inicial dos campos de cartão não é atualizada — Crítico ✅

`src/app/features/payment/payment.component.ts`

- Os `Validators.required` dos campos do cartão agora são declarados
  **diretamente na criação de cada controle** (`cardNumber`, `cardName`,
  `cardExpiry`, `cardCvv`), em vez de adicionados via `addValidators()` no
  construtor sem `updateValueAndValidity()`.
- Removido o loop do construtor que causava o bug: agora os validadores
  participam do estado de validação desde o carregamento inicial — um
  carrinho com forma de pagamento `cartao` já nasce **inválido** enquanto os
  campos do cartão estiverem vazios.
- Teste explícito adicionado (`payment.component.spec.ts` →
  "na inicialização com cartão, o formulário JÁ é inválido").

## 2.2 Vender mais unidades do que existem em estoque — Alta ✅

`src/app/core/services/order.service.ts`, `src/app/core/services/product.service.ts`

- `OrderService` agora **agrega as quantidades por `id` de produto** antes de
  validar (`aggregateQuantities`). Duas linhas do mesmo produto (8 + 8) são
  somadas (16) e comparadas com o estoque (12) — o pedido é **rejeitado por
  inteiro**. Antes cada linha passava individualmente.
- `stockIssues()` também agrega por produto, com mensagem informando a
  quantidade solicitada vs. disponível.
- `ProductService.decrementStock()` não clampa mais com `Math.max(0, …)`:
  **rejeita (`false`) quando a quantidade excede o estoque**, sem alterar o
  catálogo.
- A baixa de estoque em `create()` é **atômica**: se qualquer decremento
  falhar, os já aplicados são restaurados via `incrementStock()` (novo método,
  inverso de `decrementStock`) e o pedido é descartado — nada é persistido.
- Testes: soma de linhas repetidas rejeitada; soma que cabe é aceita como um
  único item agregado; `decrementStock` rejeita acima do estoque;
  `incrementStock` (rollback).

## 2.3 Carrinho mantém produto esgotado ao recuperar dados — Média ✅

`src/app/core/services/cart.service.ts`

- `limitFor()` agora retorna **0** para produto esgotado/inexistente (antes
  retornava 1).
- `loadFor()` (recuperação) consolidou as quatro recomendações:
  - **Consolida IDs duplicados** somando as quantidades do storage legado;
  - **Remove itens cujo produto não existe mais** no catálogo;
  - **Remove produtos esgotados** (limite 0) — antes voltavam com quantidade 1;
  - **Revalida** cada quantidade contra o estoque atual (clamp).
- `setQuantity()` e `mergeGuestCartInto()` também descartam itens cujo limite
  é 0 (produto esgotado).
- Testes: recuperação descarta esgotado, remove inexistente, consolida
  duplicados e revalida contra o estoque.

## 2.4 Total do pedido é confiado ao componente — Alta (arquitetura) ✅

`src/app/core/services/order.service.ts`, `src/app/features/payment/payment.component.ts`

- `OrderService.create()` mudou de assinatura: `create(items, paymentMethod)`
  — **não recebe mais o total**. O serviço consulta os **preços atuais do
  catálogo**, recalcula os subtotais a partir das quantidades agregadas e
  aplica o desconto da forma de pagamento.
- O snapshot do pedido usa título/imagem/preço **atuais** do catálogo, não o
  snapshot adulterável do carrinho.
- O desconto PIX (5%) agora vive no serviço: `applyPaymentDiscount()` +
  `PIX_DISCOUNT_RATE` (exportados). O componente apenas **espelha** o mesmo
  valor para o preview, garantindo consistência entre o que se vê e o que é
  gravado.
- Testes: o total ignora um snapshot de preço inflado (usa o real) e aplica
  5% no PIX / nada no cartão e boleto.

## 3. Acessibilidade — elementos sem navegação por teclado ✅

`home.component.html`, `home.component.ts`, `scroll-up.component.ts`,
`search-box.component.html`, `search-box.component.scss`

- Home: os três grupos (`Todos`, **Categorias**, **Marcas`) deixaram de ser
  `<a (click) role="button">` e passaram a ser `<a [routerLink]="…">` reais
  (navegação semântica, focáveis por teclado). `RouterLink` adicionado aos
  imports do `HomeComponent`.
- Scroll-up: `<a role="button">` → **`<button type="button">`** nativo
  (focável e acionável com Enter/Espaço), com reset de estilos de botão.
- Search-box: removido o `<a>` interativo aninhado dentro do
  `<li role="option">` — o clique agora é no próprio `<li>` (padrão listbox
  WAI-ARIA, sem controles interativos aninhados). SCSS atualizado para estilar
  o `<li role="option">`.
- `aria-controls`: a lista "sem resultados" agora também recebe o id
  `search-suggestions-list` e `role="listbox"`, então o `aria-controls` do
  input **sempre aponta para um elemento real** quando o dropdown está aberto.

## 4. Checkout — melhorias adicionais ✅

`src/app/features/payment/payment.component.ts`, `src/app/core/services/order.service.ts`

- **Validade do cartão**: `cardExpiryValidator` agora verifica se o cartão
  **não está vencido** (um cartão expira no fim do mês indicado — mês atual
  ainda é válido).
- **Número do cartão**: `cardNumberValidator` agora executa o **algoritmo de
  Luhn** (mod 10), além de conferir 16 dígitos. Um número com erro de
  digitação falha mesmo tendo 16 dígitos.
- **Dados financeiros**: mantida a restrição de NÃO processar cartões reais
  (dem onstração local). Documentado que, numa futura integração comercial, o
  caminho é **tokenização por gateway**, sem armazenar dados completos.
- **Desconto PIX** centralizado no serviço (ver 2.4).
- Testes: Luhn inválido rejeitado, Luhn válido aceito, validade vencida
  rejeitada, validade no mês atual aceita.

## 5. Qualidade dos testes ✅

`angular.json` + novos arquivos `.spec.ts`

- `angular.json`: **`skipTests` alterado para `false`** em todos os schematics
  — novos componentes/serviços voltam a gerar arquivos de teste.
- Especificações **adicionadas** (antes ausentes):
  - `auth.service.spec.ts`, `auth.guard.spec.ts`, `favorite.service.spec.ts`,
    `header.component.spec.ts`, `search-box.component.spec.ts`,
    `contact.component.spec.ts`.
- **6 cenários prioritários** cobertos:
  1. Cartão vazio na inicialização do checkout — `payment.component.spec.ts`.
  2. Troca de cartão para PIX e boleto — `payment.component.spec.ts` (já
     existia; mantido).
  3. Produto repetido em linhas diferentes do pedido — `order.service.spec.ts`.
  4. Tentativa de comprar acima do estoque — `order.service.spec.ts`.
  5. Carrinho recuperado com produto esgotado — `cart.service.spec.ts`.
  6. Isolamento de favoritos (e pedidos) entre contas —
     `favorite.service.spec.ts` e `order.service.spec.ts`.
- Ajustadas as specs existentes afetadas pela mudança de assinatura de
  `create()` e pelo novo comportamento de `decrementStock()`.

## 6. Desempenho e modernidade ✅

`home.component.html`, `product-card.component.ts/html`,
`app.config.ts`, `product-details.component.ts`, `public/sitemap.xml`,
`public/robots.txt`, `.prettierrc.json`, `.prettierignore`,
`eslint.config.js`, `playwright.config.ts`, `.github/workflows/ci.yml`,
`e2e/smoke.spec.ts`, `package.json`

- **Carrossel**: só o slide inicial carrega `eager` + `fetchpriority="high"`;
  os demais são `lazy`. Badge de preço também `lazy`.
- **Imagens dos produtos**: `NgOptimizedImage` recebe `sizes` adequado à
  grade; novo input `priority` marca o primeiro card acima da dobra
  (`[priority]="$first"` na home).
- **SEO**: `PageTitleStrategy` agora atualiza a **meta description dinâmica**
  por rota (mapa por página + fallback derivado do título). Adicionados
  `public/sitemap.xml` e `public/robots.txt` (substituir o domínio placeholder
  em produção). Página de detalhes emite **JSON-LD** `schema.org/Product`
  (nome, marca, preço, disponibilidade) — removido ao trocar/destruir.
- **`prefers-reduced-motion`**: a animação `bounce` do botão voltar ao topo e
  a `float` do badge de preço do banner agora são desativadas quando o
  usuário pede redução de movimento (WCAG 2.2.2 / 2.3.3).
- **Qualidade automatizada**: adicionadas configs de **ESLint** (flat config,
  Angular + templates + acessibilidade), **Prettier**, **Playwright**
  (com smoke test E2E) e um workflow de **CI** (`lint`, `build`, `test` a cada
  push/PR no `main`). Scripts `lint`, `format`, `format:check`, `e2e`,
  `e2e:install` adicionados ao `package.json`. Requer `npm install` para
  ativar (as deps estão declaradas).

## 7. Ambiente e compatibilidade ✅ (documentação)

- O `engines` do `package.json` continua
  `^22.22.3 || ^24.15.0 || >=26.0.0` (exigência do Angular 22).
- **Verificado neste ambiente com Node v24.22.3** (satisfaz `^24.15.0`):
  build e testes passam.
- O ambiente relatado na revisão (Node **22.16.0**) **não** satisfaz
  `^22.22.3` — é necessário **atualizar o Node para `>=22.22.3`** (ou usar o
  Node 24). A exigência não foi relaxada porque reflete o requisito real do
  Angular 22; relaxá-la poderia quebrar o build.

---

## Observações / pendências de produção

- **Backend**: o total, o desconto, o estoque e a baixa devem ser validados
  no servidor — a lógica aqui é de demonstração (frontend). A correção 2.4
  move o cálculo para o serviço, mas em produção isso é responsabilidade do
  backend.
- **Pagamento**: continua sendo simulação. Para integração real, use
  tokenização por gateway e nunca armazene dados completos de cartão.
- **SEO dinâmico**: para rich results reais, considere **SSR/SSG** (Angular
  já suporta) — os dados estruturados e a meta description são injetados no
  cliente; crawlers que executam JS os veem, mas SSR maximiza a indexação.
- O domínio `https://www.c-vendas.exemplo` em `sitemap.xml`/`robots.txt` é
  placeholder — substitua pelo domínio real antes de publicar.
- Ruído de teste: o `IntersectionObserver` não existe no jsdom; os testes que
  renderizam componentes com render-on-viewport logam um `ReferenceError` no
  stderr, mas **não falham** (114/114 passam). Para silenciar, adicione um
  polyfill de `IntersectionObserver` no setup de testes.

---

# Rodada 3 — Modernização da UI + páginas do footer + blog por slug + segurança

Esta rodada atende ao pedido de modernização visual e de segurança do projeto.

**Verificação:** `ng build` (produção) OK (initial 626 kB, dentro do orçamento);
`ng test --watch=false` → **114/114**; `npm run lint` → **0 erros**;
auditoria de segurança Python rodada (0 CRÍTICO, 7 ALTO de senhas demo,
npm audit 0 vulns); verificação visual por screenshots (8 páginas, nenhuma em
branco) + 20/20 checagens de conteúdo no DOM.

## Stack moderna adicionada

- **Tailwind CSS v4** (`tailwindcss`, `@tailwindcss/postcss`, `postcss`,
  `autoprefixer`) — via `.postcssrc.json` e novo `src/styles.css` com
  `@import "tailwindcss"` + tokens de marca em `@theme` (`bg-brand`,
  `text-brand-dark`, `bg-cream`, `font-display` etc.). O SCSS legado segue
  valendo para o restante.
- **PrimeNG 22.1.6** + **@primeuix/themes** (preset Aura, modo claro, em
  camada CSS própria para não conflitar com Tailwind). Provider
  `providePrimeNG` em `app.config.ts`.
- **ECharts 6 + ngx-echarts 22** — gráfico de pizza (gasto por método de
  pagamento) no dashboard da conta. Registro tree-shaken e **lazy**
  (no componente da conta), para não pesar o bundle inicial.
- **Ícones Lucide** — o `IconComponent` já usa os caminhos SVG do Lucide
  (24×24, stroke 2); mantido e ampliado. (`lucide-angular` ainda não suporta
  Angular 22 — peer range até a 21.)

## Conteúdo e identidade

- **Telefone** trocado para `(61) 99999-0000` e **e-mail** para
  `contato@cvendas.com` no header e na página de contato (links `tel:`/
  `mailto:` atualizados).
- **Nova logo** `public/images/logo.svg` (sacola laranja com "C" + wordmark
  "Vendas") e **novo favicon** `public/images/favicon.svg` (tile laranja com
  sacola + C). PNGs de fallback gerados com `cairosvg`. Referências
  atualizadas em `src/index.html` e `header.component.ts`.
- **Aviso "Conta demo"** removido da tela de login (HTML + TS: `demoEmail`,
  `demoPassword` e `fillDemo` excluídos).

## Blog por slug (em vez de id)

- `seed.data.ts`: campo `slug` adicionado a `BlogPost` e a cada post
  (ex.: `tendencias-de-moda-para-o-verao-2026`).
- Rota `blog/:id` → **`blog/:slug`** (`app.routes.ts`); `blogTitleResolver`
  busca por slug.
- `blog-post.component.ts`: input `id` → `slug`; `blog.component.html` e
  `blog-post.component.html` usam `post.slug`/`prev.slug`/`next.slug`.

## Páginas do footer (rotas reais)

- Novo `features/info/info.data.ts` + `features/info/info-page.component.ts`
  (Tailwind): hero em gradiente, índice lateral, seções em cartões.
- Rotas `/sobre`, `/termos`, `/privacidade`, `/reembolso`, `/faq`, `/ajuda`
  (slug via `data.slug` ligado ao input por `withComponentInputBinding`).
- Conteúdo real e específico (Ceilândia/DF, LGPD, CDC, telefone/e-mail
  atuais) — sem placeholders.
- `footer.component.*`: listas antes "demonstração — sem destino" viram
  `<a routerLink>` reais.

## Carrossel modernizado

- Hero redesenhado com Tailwind (banner em gradiente, CTA, indicadores em
  pílula, setas circulares, botão de pausa acessível WCAG 2.2.2).
- Itens recomendados: carrossel manual substituído pelo **`p-carousel`** do
  PrimeNG (`responsiveOptions` para 3/2/1 itens).

## CI / qualidade

- `angular-eslint` alinhado de 19 → **22.8.0** (compatível com Angular 22).
- `.github/workflows/ci.yml`: removido `continue-on-error: true` do Lint
  (a base está limpa) e adicionado step de **E2E (Playwright)**.
- 7 erros de lint pré-existentes corrigidos (imports não usados,
  `Array<T>` → `T[]`, label sem associação, opção de busca sem teclado).
- Orçamento de bundle inicial ajustado (aviso 800 kB / erro 1,5 MB) para
  refletir o uso de PrimeNG/ECharts.

## Auditoria de segurança (Python)

- `scripts/security_audit.py` (também em `download/`): varre senhas/segredos
  hardcoded, padrões inseguros (`eval`, `innerHTML`, credenciais em
  `localStorage` etc.), chaves de API (AWS/Google/Stripe/GitHub/Slack),
  arquivos `.env` commitados e dependências (heurística offline + `npm audit`).
  Usa `hashlib` (sha256) para gerar e verificar um **manifesto de integridade**
  dos arquivos (`hash` / `verify`).
- Relatório em `download/security_report.json`.

---

# Rodada 4 — Refatoração Arquitetural: PrimeNG → Optimus UI (fork MIT)

Substituição **completa** da dependência do PrimeNG 22 pelo **Optimus UI**
(`@openng/optimus-ui`, fork MIT mantido pela comunidade OpenNG, com presets
Aura/Material/Lara/Nora). Angular 22 + Tailwind CSS v4 + novos recursos do
Angular (control flow, `@defer`, `NgOptimizedImage`).

**Verificação:** `ng build` (produção) OK (initial 647 kB, dentro do orçamento);
`ng test --watch=false` → **114/114**; `npm run lint` → **0 erros**;
auditoria de segurança re-rodada (sem `primeng`/`@primeuix/themes` no
`package.json`); checagens de conteúdo confirmam `.p-card`=5 instâncias e
`.p-button` primária = laranja `#FE980F` (preset customizado).

## Configuração
- `app.config.ts`: `provideOptimus` (preset **Aura customizado** com primária
  = laranja da marca, via `definePreset`) + `IMAGE_LOADER` noop (para
  `NgOptimizedImage` com imagens locais em `public/images/`). App zoneless:
  Optimus usa animações CSS, sem `@angular/animations`.
- `.postcssrc.json` + `src/styles.css` (`@import "tailwindcss"` + `@theme`)
  mantidos. Camada CSS `optimus` declarada para não conflitar com Tailwind.
- `package.json`: removidos `primeng` e `@primeuix/themes`; adicionados
  `@openng/optimus-ui`, `@openng/optimus-ui-themes`, `chart.js` (peer).
- `eslint.config.js`: adicionado `ignores: ['dist/**', ...]` (o lint varria
  artefatos de build).

## Componentes Optimus adotados
- `p-button` (CTAs de produto, "Limpar filtros") — com `styleClass="w-full"`
  para ação de largura total; `(onClick)` output.
- `p-tag` (badge Novo/Oferta nos cards).
- `p-card` (seções das páginas institucionais — Termos de Uso etc.).
- `p-inputtext` (busca na listagem de produtos).
- `p-drawer` (menu mobile do header + drawer de categorias na home, off-canvas).
- `p-carousel` (itens recomendados na home, responsivo via `responsiveOptions`).

## Refatorações de tela

### Header (sticky + backdrop-blur + drawer)
- Barra única **sticky** com `backdrop-blur-md` e `bg-white/85`.
- Faixa fina (telefone/e-mail/sociais) só em desktop.
- Navegação horizontal no desktop; **hamburger → `p-drawer` off-canvas** no
  mobile (com logo, links, ações de usuário e contato).
- Carrinho/favoritos como ícones com badge (contagem viva via Signals).

### Home (hero + grid flutuante + drawer de categorias)
- Hero em gradiente (`from-brand to-brand-dark`) com CTAs de hierarquia clara
  (primário branco, secundário outline) e carrossel modernizado.
- **Grid de produtos flutuante**: `grid-cols-2 sm:grid-cols-3 xl:grid-cols-4`,
  cards `rounded-2xl shadow-sm hover:-translate-y-1 hover:shadow-xl`, imagem
  com **zoom no hover** (`group-hover:scale-110`) via `NgOptimizedImage`.
- Botão de ação **largura total** (`p-button styleClass="w-full"`).
- Sidebar de categorias/marcas no desktop; no mobile vira **drawer off-canvas**
  (`p-drawer`) acionado pelo botão "Categorias".

### Listagem de produtos (filtros + grid mobile-first)
- Busca on-page (`p-inputtext`) que atualiza `?q=` na URL (compartilha estado).
- **Chips de filtro ativo** removíveis + botão "Limpar" (`p-button`).
- Ordenação por preço/nome. Grid responsivo 2→4 colunas.
- `@if`/`@for (track)` em todo o control flow.

### Termos de uso (p-card + TOC + tipografia)
- Seções em `p-card` (Optimus) com header e conteúdo projetado.
- **TOC** lateral fixo no desktop (`sticky`), oculto no mobile.
- Tipografia responsiva (`text-[15px] sm:text-base leading-relaxed`).

### App shell
- `@defer (on idle)` no **rodapé** (com `@placeholder` de altura reservada para
  evitar CLS), toasts e scroll-up — componentes secundários não bloqueiam o LCP.

## Recursos Angular modernos
- **Control flow**: `@if`/`@for (track $index | p.id)` em todos os templates.
- **`@defer`**: rodapé, toasts, scroll-up.
- **`NgOptimizedImage`**: imagens dos produtos (`fill` + `sizes` + `priority`
  para as acima da dobra) com loader noop para URLs locais.
- **Standalone + `inject()` + signals** em todos os componentes novos/refatorados.
- **Mobile-first**: grids em 2 colunas no mobile, drawers off-canvas, header
  com hamburger, contraste AA mantido (laranja decorativo, texto escuro/`#B85B00`).

---

# Rodada 4.1 — Correção de layout quebrado em telas largas (bug de camada CSS)

**Sintoma** (relatado via screenshots): em viewports largas (≥1024px) o conteúdo
ficava comprimido a ~25% da largura, alinhado à esquerda, com ~70% de espaço
branco à direita — cards de produto com ~53px (texto/preço/botão "Adicionar ao
carrinho" cortados e na vertical), header sem navegação, home sem sidebar de
categorias e termos sem TOC.

**Causa raiz** (diagnosticado com Playwright + VLM): o `angular.json` carrega
`src/styles.css` (Tailwind v4) **e** `src/styles.scss` (legado Bootstrap-port).
O `styles.scss` definia `.hidden { display: none !important; }` como estilo
**não-camado**. Em CSS, estilos não-camados **sempre vencem** os camados — então
essa regra sobrescrevia as variantes responsivas do Tailwind (`lg:block`,
`md:flex`, `md:block`), mantendo `display:none` em qualquer largura. Resultado:
todo elemento `hidden lg:block`/`hidden md:flex` (nav do header, sidebar,
search, TOC) ficava oculto; sem o `<aside>` no grid `lg:grid-cols-[260px_1fr]`,
o conteúdo caía na coluna do sidebar (260px) e os cards colapsavam.

**Correção**: removida a regra `.hidden` legada de `src/styles.scss` (o `.hidden`
do próprio Tailwind, em `@layer utilities`, já oculta elementos e permite que
`lg:`/`md:` os reexibam dentro da mesma camada por ordem de fonte).

**Verificação** (Playwright @1900px, antes → depois):
- Header nav: `display:none` → `display:flex` (431px, links visíveis).
- Home product grid: `53px×4` (260px) → `225px×4` (948px).
- Termos TOC: `w=0 display:none` → `w=220 display:block`.
- VLM confirma: conteúdo preenche a largura, nav visível, cards com botão
  legível, sidebar e TOC visíveis.
- `ng build` (prod) OK; `npm run lint` 0 erros.

---

# Rodada 4.2 — Sistema de cores, logo, contraste de botões, animações e páginas do footer

**Pontos levantados pelo cliente** (e como foram endereçados):

## 1. Sistema de cores refinado
- Nova **rampa de marca 50–950** em `styles.css` (`@theme`), coesa e com
  contraste AA mapeado por uso:
  - `brand-400 #FE980F` — laranja de identidade (acentos decorativos,
    preços, badges) — **não** usado como bg de botão com texto branco.
  - `brand-600 #B85B00` — texto laranja sobre branco (AA 4,7:1).
  - `brand-700 #A05100` — bg de botão Tailwind × branco (AA 5,7:1).
  - `brand-800 #7A3D00` — gradiente hero profundo × branco (7:1).
- **Preset Aura (Optimus UI) reajustado**: `primary.500` era `#FE980F`
  (brilhante) → botões `<p-button>` ficavam com texto branco ilegível
  (1,6:1). Agora `primary.500=#B85B00`, `600=#A05100` (hover) → botão
  "Adicionar ao carrinho" com **branco sobre #B85B00 = 4,7:1 (AA)**.

## 2. Logo redesenhada (sacola, não cadeado)
- A logo anterior era um **retângulo arredondado com uma única alça em arco**
  = silhueta de **cadeado**. Redesenhada como **sacola trapezoidal** (mais
  larga no topo) com **duas alças** laterais + monograma "C" + wordmark.
- VLM confirmou: *"parece uma sacola de compras... não remete a cadeado"*.

## 3. Contraste de botões (Cadastre-se e "mesmo tom")
- **Causa raiz**: o `styles.scss` legado tinha `a { color: var(--color-link) }`
  e `h1..h6 { color: var(--color-text-dark) }` em camada superior à do
  Tailwind (o `@layer legacy` não foi honrado pelo esbuild neste build),
  sobrepondo `text-white`/`text-brand-*` em botões `<a>` e títulos do hero.
- **Correção**: removidas as declarações de `color` das regras legadas de
  `a`/`a:hover`/`h1..h6` — agora os utilitários Tailwind definem a cor.
- Verificado (Playwright @1280): `Cadastre-se` = branco sobre #A05100 ✓;
  `Comprar agora` = #A05100 sobre branco ✓; `Ver tendências` e hero `h1`
  = branco ✓; `Adicionar ao carrinho` (p-button) = branco sobre #B85B00 ✓.

## 4. Animações modernas (reveal on scroll)
- Nova directive **`appReveal`** (`shared/directives/reveal.directive.ts`)
  com `IntersectionObserver`: elementos entram com fade + translate + blur
  suaves, com `[delay]` para stagger. Respeita `prefers-reduced-motion`
  (WCAG 2.3.3) e tem fallback se `IntersectionObserver` não existir.
- Keyframes em `styles.css`: `cv-fade-up`, `cv-float`, `cv-shimmer`,
  `cv-gradient-pan`; utilitários `.animate-float`, `.hero-gradient`
  (gradiente animado), sistema `.reveal` + `.reveal-d-*` (delays).
- Aplicado em: home (títulos, grid de produtos com stagger por coluna,
  recomendados), InfoPage (cards de seção), Blog (cards), BlogPost (capa,
  corpo, navegação), Moda (banner + blocos), Contact (formulário + info),
  Footer (widgets).

## 5. Páginas do footer desenvolvidas/polidas
Todas as páginas do footer já tinham conteúdo real; receberam o novo design
system (hero em gradiente com breadcrumb, reveal, paleta refinada):
- **Blog** (`/blog`) e **BlogPost** (`/blog/:slug`): reescritos em Tailwind
  (cards com hover, imagem com zoom, hero gradiente, nav anterior/próximo).
- **Moda do Momento** (`/moda-do-momento`): reescrita em Tailwind com banner
  destaque split + 3 blocos (Novidades/Promoções/Mais Vistos) com reveal.
- **Contatos** (`/contatos`): hero gradiente + reveal no form/info.
- **InfoPage** (Sobre, Termos, Privacidade, Reembolso, FAQ, Ajuda): hero
  gradiente animado + reveal nos cards de seção.

## Verificação
- `ng build` (prod) OK; `npm run lint` 0 erros.
- Sem overflow horizontal em 375px (home, list, termos, blog, moda, contatos).
- VLM @1900px: logo = sacola ✓; todos os botões legíveis (AA) ✓; paleta
  coesa ✓; termos com as 5 seções visíveis ✓; sem espaço morto ✓.




