# Como contribuir com o C-Vendas

Obrigado pelo interesse em contribuir! Este documento explica como montar o
ambiente, rodar os testes e enviar sua contribuição seguindo o padrão do
projeto. O repositório é um monorepo: a loja Angular 22 em `frontend/` e o
backend Laravel 13 + Filament 5 em `monorepo/backend/`.

## Código de conduta

Seja respeitoso e profissional. Espera-se que toda interação nos issues e
pull requests mantenha um tom cordial e construtivo. Não será tolerado
comportamento ofensivo, assédio ou desrespeito.

## Pré-requisitos

- **PHP 8.3+** com as extensões `intl`, `gd`, `fileinfo`, `curl`, `mbstring`,
  `openssl`, `pdo_sqlite` e `zip`
- **Composer 2**
- **Node.js 22+** e **npm**
- **Git**

## Ambiente de desenvolvimento

### Backend (Laravel 13 + Filament 5)

```bash
cd monorepo/backend
composer install
cp .env.example .env          # nunca versione o .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed    # dados demo: apenas local/testing
```

> ⚠️ **Não existe credencial fixa neste projeto** — nem em seeders, nem no
> frontend, nem na documentação. O administrador do painel é criado com
> `php artisan admin:create` (senha via prompt oculto). Contas de demonstração
> recebem senha aleatória impressa apenas no console durante o seed.

### Frontend (Angular 22)

```bash
cd frontend
npm ci
npm start                     # http://localhost:4200
```

### Plataforma completa

```bash
bash serve.sh                 # loja + painel + API na porta 3000
```

## Testes

Todo PR deve passar pela CI (lint, build, testes unitários e E2E do frontend;
suíte Pest do backend). Rode localmente antes de abrir o PR:

```bash
# Frontend
cd frontend
npm run lint                  # ESLint + Prettier
npm test -- --watch=false     # Vitest
npm run build                 # build de produção
npm run e2e                   # Playwright (requer dev server)

# Backend
cd monorepo/backend
vendor/bin/pest              # suítes Unit + Feature (SQLite :memory:)
vendor/bin/pint --dirty      # formatação (PSR-12)
vendor/bin/pint --test --dirty
```

## Enviando sua contribuição

1. Faça um fork do repositório e crie uma branch a partir da `main`:
   `git checkout -b feat/minha-feature` (ou `fix/...`, `docs/...`).
2. Faça commits pequenos e atômicos com mensagens no padrão
   [Conventional Commits](https://www.conventionalcommits.org/pt-br/v1.0.0/)
   (`feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`).
3. Rode os testes e o lint localmente (veja acima).
4. Abra um Pull Request para a branch `main` descrevendo o problema e a
   solução. Se corrige um issue, referencie-o (ex.: `Closes #12`).

### Checklist do PR

- [ ] Código segue o estilo do projeto (Pint/ESLint/Prettier sem erros).
- [ ] Testes novos/ajustados cobrem a mudança.
- [ ] Nenhum segredo, credencial ou dado pessoal foi adicionado.
- [ ] Nenhum arquivo `.env` ou artefato de build foi versionado.
- [ ] Documentação atualizada, quando necessário.

## Segurança

**Não abra issue público para vulnerabilidades.** Consulte o arquivo
[SECURITY.md](SECURITY.md) para relatar problemas de segurança de forma
responsável.

## Licença

Ao contribuir, você concorda que sua contribuição será licenciada sob a
[Licença MIT](LICENSE), a mesma do projeto, sem custos adicionais ou
restrições para o mantenedor.
