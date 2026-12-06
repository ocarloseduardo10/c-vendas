# C-Vendas — Backend (Laravel 13 + Filament 5)

API REST + painel administrativo do e-commerce C-Vendas. A loja Angular 22
(pasta `../frontend`) consome esta API e o build dela é publicado em
`public/shop` (ver README raiz).

> Documentação completa do monorepo (instalação, build da loja, API,
> arquitetura): **README.md na raiz do repositório.**

## Stack

- **PHP 8.3+** (extensões: `intl`, `gd`, `fileinfo`, `curl`, `mbstring`,
  `openssl`, `pdo_sqlite`, `zip`)
- **Laravel 13** + **Sanctum** (autenticação da API por Bearer token)
- **Filament 5** (painel administrativo em `/admin`)
- **spatie/laravel-permission** (RBAC: papéis `admin` / `customer`)
- **SQLite** em desenvolvimento (MySQL/PostgreSQL em produção)

## Instalação (resumo)

```bash
composer install
cp .env.example .env          # .env NUNCA é versionado
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan admin:create      # cria o administrador (senha via prompt oculto)
php artisan serve --port=8010
```

Painel: `http://localhost:8010/admin` — acesse com o e-mail/senha definidos
no `admin:create`. Não existe senha padrão: **nenhuma credencial é fixa em
seeders, código ou documentação.**

## Dados de demonstração

Os seeders criam catálogo, blog, cupons, pedidos e contas **fictícias** apenas
em ambientes `local`/`testing` (ou com `SEED_DEMO_DATA=true` no `.env`), com
senhas aleatórias exibidas uma única vez no console. Em produção nada de
demonstração é criado.

## Testes

```bash
composer test        # Pest — suítes Unit e Feature
```

## Licença

O backend C-Vendas é licenciado sob a [Licença MIT](../../LICENSE). As
dependências (Laravel, Filament, Sanctum, spatie/laravel-permission etc.)
mantêm suas próprias licenças — veja `composer.lock` para a lista completa.
