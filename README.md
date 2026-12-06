# C-Vendas — Plataforma E-commerce Completa

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)
[![CI](https://github.com/ocarloseduardo10/c-vendas/actions/workflows/ci.yml/badge.svg)](https://github.com/ocarloseduardo10/c-vendas/actions/workflows/ci.yml)

**Loja Angular 22 + Painel Administrativo Filament 5 + Backend Laravel 13 (API REST)**

Sistema único com banco centralizado: produtos, pedidos, blog, logística e
rastreamento gerenciados no painel Filament e consumidos automaticamente
pela loja Angular — sem duplicação de dados.

---

## 1. Visão geral da arquitetura

```
┌─────────────────────────────────────────────────────────────────┐
│                     SERVIDOR (Laravel 13)                        │
│                                                                  │
│  /shop/*          SPA Angular 22 (build publicado em public/shop) │
│  /admin/*         Painel administrativo Filament 5               │
│  /api/v1/*        API REST (Sanctum, rate-limit, CORS restrito)  │
│  /api/webhooks/*  Webhooks logísticos (HMAC-SHA256 por carrier)   │
│                                                                  │
│  ┌────────────────────────────────────────────────────────────┐  │
│  │  BANCO ÚNICO (SQLite em dev; MySQL/Postgres em produção)   │  │
│  │  users · products · categories · brands · orders           │  │
│  │  order_items · coupons · shipments · tracking_events        │  │
│  │  carriers · blog_posts · comments · stock_movements         │  │
│  │  settings · audit_logs · newsletter · addresses             │  │
│  └────────────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
```

**Princípios do projeto:**

- **Banco único e centralizado** — o painel e a loja leem/escrevem no mesmo banco.
  Produto criado no Filament aparece na loja; pedido feito na loja aparece no painel.
- **A loja nunca quebra sem backend** — a SPA funciona em modo standalone
  (catálogo local de demonstração) e "liga" a integração quando a API responde.
- **Nenhum dado sensível no cliente** — preços e totais são sempre recalculados no
  servidor; a loja nunca envia valores confiáveis de pagamento.
- **Nenhuma credencial fixa em código** — nem em seeders, nem no frontend,
  nem em documentação (ver seção 6).

### Estrutura do repositório (monorepo)

| Caminho | Descrição |
|---|---|
| `frontend/` | Loja — Angular 22 (standalone, signals, zoneless) |
| `monorepo/backend/` | Backend — Laravel 13 + Filament 5 (API + painel) |
| `serve.sh` | Launcher: sobe a plataforma completa na porta 3000 |

> O build da loja publicado em `monorepo/backend/public/shop` **não é
> versionado** (artefato de build) — gere com o comando da seção 5.

---

## 2. Pré-requisitos

- **PHP 8.3+** com extensões: `intl`, `gd`, `fileinfo`, `curl`, `mbstring`,
  `openssl`, `pdo_sqlite` (e `pdo_mysql`/`pdo_pgsql` se usar outro banco), `zip`
- **Composer 2**
- **Node.js 22+** (LTS) e **npm 10+**
- Extensão `intl` é **obrigatória** para o painel Filament (formatação de números)

---

## 3. Backend (API + painel administrativo)

```bash
cd monorepo/backend

composer install
cp .env.example .env          # .env NUNCA é versionado (ver .gitignore)
php artisan key:generate      # gera a APP_KEY local
touch database/database.sqlite
php artisan migrate --seed    # migra + dados de demonstração (ver seção 6)
php artisan admin:create      # cria o ADMINISTRADOR (senha via prompt oculto)
php artisan serve --port=8010
```

| URL | O que é |
|---|---|
| `http://localhost:8010/` | Redireciona para a loja |
| `http://localhost:8010/admin` | Painel administrativo Filament |
| `http://localhost:8010/api/v1/...` | API REST |

O CORS aceita as origens listadas em `FRONTEND_ORIGINS` (`.env`).

### Criação do administrador (procedimento seguro)

```bash
php artisan admin:create
```

O comando pede **nome, e-mail e senha** (entrada oculta, com confirmação e
validação). A senha é guardada apenas como **hash** — não fica em seeder,
código, `.env` versionado ou documentação. Aceita `--name/--email/--password`
para automação controlada.

---

## 4. Frontend (loja Angular 22)

```bash
cd frontend

npm ci                # dependências (package-lock.json versionado)
npm start             # dev server em http://localhost:4200
```

Com `ng serve`, a loja consome a API em `http://localhost:8010`
(veja `src/environments/environment.ts`; o CORS do backend precisa da origem
`http://localhost:4200` em `FRONTEND_ORIGINS`).

### Testes

```bash
npm test             # unitários (Vitest)
npm run lint         # ESLint
npm run e2e          # Playwright (smoke da loja em modo standalone)
```

---

## 5. Build da loja para produção (publica no Laravel)

O build gera os arquivos com hash e publica a SPA dentro do backend:

```bash
cd frontend
npm ci
npm run build -- --base-href /shop/

# publique o resultado no Laravel:
mkdir -p ../monorepo/backend/public/shop
cp -r dist/c-vendas/browser/* ../monorepo/backend/public/shop/
```

No Windows (PowerShell):

```powershell
New-Item -ItemType Directory -Force ../monorepo/backend/public/shop | Out-Null
Copy-Item -Recurse -Force dist/c-vendas/browser/* ../monorepo/backend/public/shop/
```

O `angular.json` já faz o `fileReplacements` → `environment.prod.ts`
(`apiBaseUrl: ''` — API na mesma origem). O middleware `FixStaticScriptName`
corrige o roteamento da SPA sob o servidor embutido do PHP.

### Tudo em um comando (demonstração)

```bash
./serve.sh    # sobe o Laravel na porta 3000 (loja em /shop, painel em /admin)
```

---

## 6. Dados de demonstração e segurança

- **Nenhuma credencial fixa em código**: o `UserSeeder` NÃO cria conta
  administrativa. Contas de teste (100% fictícias) recebem **senha aleatória**
  impressa uma única vez no console durante o seed.
- O administrador é sempre criado por `php artisan admin:create`.
- **Dados demo** (catálogo, blog, cupons, pedidos e contas fictícias) são
  criados apenas em ambientes `local`/`testing`. Controle explícito pela
  variável `SEED_DEMO_DATA` no `.env` (`true`/`false`).
- Segredos de webhook das transportadoras são gerados **aleatoriamente** no
  seed e gerenciados no painel (Logística → Transportadoras).
- O **modo offline** da loja (sem backend) aceita qualquer senha de 6+
  caracteres na conta de demonstração — apenas simulação local; a
  autenticação real acontece no backend (Sanctum).

### Segurança implementada no backend

- **Sanctum** para API; middleware `admin` protege o painel (RBAC com papéis
  `admin`/`customer` via spatie/laravel-permission).
- **Validação server-side** em todos os endpoints (Form Requests).
- **Preços/totais SEMPRE recalculados no servidor** (proteção contra price tampering).
- **Webhooks com HMAC-SHA256 + `hash_equals`** — secret exclusivo por transportadora.
- **CSRF** habilitado no painel; **CORS** restrito por `FRONTEND_ORIGINS`.
- **Rate limit** (`throttle:api` e `throttle:webhooks`).
- **Nenhum dado de cartão é armazenado** — método de pagamento apenas como rótulo.
- **Auditoria** de ações administrativas (`audit_logs`).

---

## 7. API REST (v1) — resumo

Autenticação: **Bearer token (Sanctum)**. Documentação completa dos endpoints
na tabela abaixo; exemplos com `curl` use seu próprio usuário criado via API
ou seed.

| Método | Endpoint | Descrição |
|---|---|---|
| POST | `/api/v1/auth/register` | Cadastro de cliente |
| POST | `/api/v1/auth/login` | Login (retorna token Sanctum) |
| POST | `/api/v1/auth/logout` | Revoga o token (auth) |
| GET | `/api/v1/auth/me` | Dados do usuário logado (auth) |
| GET | `/api/v1/categories` | Categorias com contagem |
| GET | `/api/v1/brands` | Marcas com contagem |
| GET | `/api/v1/products` | Catálogo publicado (filtros, busca, paginação) |
| GET | `/api/v1/products/{idOrSlug}` | Detalhe com variações e imagens |
| GET | `/api/v1/products/related/{idOrSlug}` | Relacionados |
| GET/POST | `/api/v1/products/{product}/comments` | Comentários aprovados / novo (auth, moderado) |
| POST | `/api/v1/orders` | Cria pedido (auth) — totais recalculados no servidor |
| GET | `/api/v1/orders` | Meus pedidos (auth) |
| GET | `/api/v1/orders/{number}` | Detalhe do pedido (auth, só do próprio cliente) |
| POST | `/api/v1/orders/coupon/validate` | Valida cupom (desconto calculado no servidor) |
| GET | `/api/v1/tracking/{code}` | Rastreamento público (código OU nº do pedido) |
| GET | `/api/v1/blog/posts` | Posts publicados (rascunhos nunca expostos) |
| GET | `/api/v1/blog/posts/{slug}` | Post por slug |
| GET | `/api/v1/blog/tags` | Tags existentes |
| POST | `/api/v1/newsletter` | Inscrição (dedupe) |
| POST | `/api/webhooks/logistics/{carrier}` | Webhook de eventos (HMAC) |

### Logística e rastreamento

1. Pedido pago no painel → admin registra envio (transportadora + código de rastreio).
2. A transportadora envia eventos para `POST /api/webhooks/logistics/{carrier}`
   assinados com HMAC-SHA256 do **secret da transportadora** (validado com
   `hash_equals`).
3. O evento atualiza o `Shipment`, grava o `TrackingEvent` e notifica o cliente.
4. `php artisan tracking:sync` consulta transportadoras;
   `shipments:check-delayed` detecta atrasos.

A página pública "Acompanhe seu pedido" (`/shop/rastreamento`) consulta por
código de rastreio ou número do pedido e mostra a linha do tempo **real** dos
eventos — a loja nunca inventa etapas nem previsões.

---

## 8. Variáveis de ambiente

Copie `.env.example` → `.env` (nunca versione o `.env`). Principais variáveis:

| Variável | Descrição |
|---|---|
| `APP_KEY` | Gerada por `php artisan key:generate` — **nunca versione** |
| `APP_ENV` | `local` / `testing` / `staging` / `production` |
| `APP_DEBUG` | `true` apenas em desenvolvimento |
| `DB_CONNECTION` | `sqlite` (dev) ou `mysql`/`pgsql` (produção) |
| `FRONTEND_ORIGINS` | Origens liberadas no CORS (separadas por vírgula) |
| `SEED_DEMO_DATA` | `true`/`false` — ativa/desativa dados de demonstração |
| `MAIL_*` | SMTP/Postmark em produção (`log` em dev) |
| `AWS_*` | Somente se usar storage S3 (vazio em dev) |

---

## 9. Testes

| Suíte | Comando | Onde |
|---|---|---|
| Backend (Pest) | `cd monorepo/backend && composer test` | 47 testes Feature |
| Loja unitários | `cd frontend && npm test` | Vitest |
| Loja E2E | `cd frontend && npm run e2e` | Playwright (smoke) |
| CI | push/PR na `main` | `.github/workflows/ci.yml` (lint + build + testes + e2e) |

---

## 10. Próximos passos para produção

1. **Pagamento real** — integrar gateway (Mercado Pago, Stripe, PagSeguro).
2. **E-mail transacional** — configurar SMTP/Postmark e templates.
3. **Fila** — rodar `queue:work` em produção (jobs já prontos).
4. **Agendador** — `schedule:run` no cron (`tracking:sync` e
   `shipments:check-delayed` já registrados em `routes/console.php`).
5. **Uploads** — migrar `FILESYSTEM_DISK` para S3/OSS.
6. **HTTPS + domínio** — loja em `/shop/` e painel em `/admin` no mesmo domínio.
7. **Dados de demonstração** — desativados por padrão fora de local/testing;
   em produção use apenas dados reais (e `admin:create` para o administrador).

---

## 11. Licenças e atribuições

- **Este projeto é licenciado sob a [Licença MIT](LICENSE)** — você pode usar,
  copiar, modificar e redistribuir, mantendo o aviso de copyright e a nota de
  licença. Veja o arquivo `LICENSE` para o texto completo.
- Dependências mantêm suas próprias licenças: Laravel (MIT), Filament (MIT),
  Angular (MIT), spatie/laravel-permission (MIT), Tailwind CSS (MIT),
  Chart.js (MIT), ECharts (Apache-2.0/BSD), entre outras — veja
  `composer.lock` / `package-lock.json` para a lista completa.
- **Imagens de demonstração** (`frontend/public/images/`, usadas no catálogo,
  blog e páginas institucionais) são recursos de demonstração: substitua por
  imagens com licença adequada (ex.: Unsplash/Pixabay) antes de uso comercial
  e mantenha os créditos exigidos pela licença de cada imagem.

---

## 12. Contribuindo

Contribuições são bem-vindas! Consulte o [CONTRIBUTING.md](CONTRIBUTING.md)
para montar o ambiente, rodar os testes (lint, Vitest, Playwright, Pest) e
enviar pull requests seguindo o padrão do projeto.

- **Bugs e funcionalidades** — abra uma issue usando os templates do
  repositório.
- **Vulnerabilidades de segurança** — NÃO use issues públicos; siga o
  [SECURITY.md](SECURITY.md) (divulgação responsável via GitHub Security
  Advisories).
- **Licença da contribuição** — ao contribuir, você concorda que sua
  contribuição será licenciada sob a mesma Licença MIT do projeto.
