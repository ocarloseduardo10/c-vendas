# Política de segurança

## Versões suportadas

| Versão | Suportada |
|--------|-----------|
| main   | ✅        |

## Relatando uma vulnerabilidade

Encontrou um problema de segurança? **Não abra um issue público** — isso
poderia expor outros usuários. Em vez disso:

1. Use a aba **Security → Report a vulnerability** (GitHub Security
   Advisories) deste repositório, ou
2. Abra um security advisory privado em
   `https://github.com/ocarloseduardo10/c-vendas/security/advisories/new`.

O relatório deve incluir, quando possível: descrição do problema, passos para
reprodução, impacto avaliado e, se houver, prova de conceito. Você receberá
uma confirmação de recebimento em até 7 dias e um acompanhamento com a
avaliação e o prazo de correção.

## Escopo do projeto

Ao avaliar e relatar vulnerabilidades, considere as premissas do sistema:

- **Autenticação** — Laravel Sanctum (Bearer tokens) para a API da loja;
  sessão para o painel Filament. Nenhuma credencial é fixada em código,
  seeders ou frontend.
- **Webhooks logísticos** — assinatura HMAC-SHA256 por transportadora; o
  segredo de cada carrier é aleatório e gerenciado pelo painel.
- **CORS** — restrito às origens de `FRONTEND_ORIGINS` (nunca `*`).
- **Modo standalone da loja** — a SPA tem um modo offline de demonstração que
  NÃO é mecanismo de autenticação real; qualquer operação sensível é validada
  no servidor.

## Boas práticas ao rodar o projeto

- Nunca versione `.env` — use `.env.example` como base.
- Rode `php artisan key:generate` em cada instalação.
- Crie o administrador com `php artisan admin:create` (prompt oculto), nunca
  com senhas em seeders.
- Em produção, mantenha `APP_DEBUG=false` e dados de demonstração
  desativados (padrão fora de local/testing).
