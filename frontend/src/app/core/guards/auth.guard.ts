import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';

import { AuthService } from '../services';

/**
 * Guard de autenticação funcional (Angular 19).
 *
 * Reproduz o middleware `auth` do Laravel aplicado em `AccountController`.
 * Se o usuário não estiver logado, redireciona para `/login` preservando a
 * URL originalmente solicitada em `returnUrl` (para voltar depois).
 *
 * Importante: este guard protege APENAS a navegação da SPA. Não substitui
 * autorização no servidor — qualquer autenticação real deve validar a sessão
 * no backend antes de operações sensíveis (pagamentos, pedidos, etc.).
 */
export const authGuard: CanActivateFn = (_route, state) => {
  const auth = inject(AuthService);
  const router = inject(Router);

  if (auth.isAuthenticated()) {
    return true;
  }

  // state.url contém a URL que o usuário tentou acessar (ex.: "/payment").
  return router.createUrlTree(['/login'], {
    queryParams: { returnUrl: state.url },
  });
};
