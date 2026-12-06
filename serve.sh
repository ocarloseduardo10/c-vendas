#!/usr/bin/env bash
#
# Launcher do C-Vendas — sobe a plataforma completa na porta 3000.
#
#   http://localhost:3000            → redireciona para a loja (/shop/)
#   http://localhost:3000/shop/      → loja Angular 22 (SPA servida pelo Laravel)
#   http://localhost:3000/admin      → painel administrativo Filament
#   http://localhost:3000/api/v1/... → API REST (Sanctum)
#
# Uso:  ./serve.sh          (a partir da raiz do repositório)
#
# Requisitos: PHP 8.3+ (ext. pdo_sqlite, intl, gd, fileinfo, curl, mbstring,
# openssl, zip) e Composer. O build da loja em public/shop é gerado pelo
# frontend (ver README, seção "Build da loja") — o script avisa se faltar.
#
set -euo pipefail

PORT="${PORT:-3000}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
BACKEND="$SCRIPT_DIR/monorepo/backend"
SHOP="$BACKEND/public/shop"
LOG="$SCRIPT_DIR/serve.log"

# Guard: não sobe duas instâncias na mesma porta.
if curl -sf "http://localhost:$PORT/api/v1/categories" >/dev/null 2>&1; then
  echo "Servidor já está rodando na porta $PORT."
  exit 0
fi

# Build da loja publicado? (artefato não versionado — gere com o frontend)
if [ ! -f "$SHOP/index.html" ]; then
  echo "AVISO: monorepo/backend/public/shop ainda não existe (build da loja)."
  echo "Gere com:  cd frontend && npm ci && npm run build -- --base-href /shop/"
  echo "           mkdir -p ../monorepo/backend/public/shop && cp -r dist/c-vendas/browser/* ../monorepo/backend/public/shop/"
  echo "Prosseguindo sem a loja estática (API e painel continuam funcionando)..."
fi

cd "$BACKEND"

# .env ausente? Cria a partir do exemplo e gera a APP_KEY local.
if [ ! -f .env ]; then
  cp .env.example .env
  php artisan key:generate --force >/dev/null
  sed -i.bak "s|^APP_URL=.*|APP_URL=http://localhost:$PORT|" .env && rm -f .env.bak
  printf '\nFRONTEND_ORIGINS=http://localhost:4200,http://localhost:%s\n' "$PORT" >> .env
fi

# Banco ausente? Recria com migrations + seeders de demonstração.
if [ ! -f database/database.sqlite ]; then
  touch database/database.sqlite
  php artisan migrate:fresh --seed --force
  echo
  echo ">>> Crie o administrador do painel agora (senha via prompt oculto):"
  echo ">>>     php artisan admin:create"
  echo
fi

php artisan optimize:clear >/dev/null 2>&1 || true

echo "Subindo Laravel em http://localhost:$PORT (log: serve.log)"
exec php artisan serve --host=0.0.0.0 --port="$PORT" >>"$LOG" 2>&1
