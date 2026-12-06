import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, throwError } from 'rxjs';

import { apiState } from './api-state';
import { ToastService } from '../services/toast.service';

/**
 * Interceptor HTTP da loja:
 *
 *  1. ANEXA o token Bearer (Sanctum) em TODAS as chamadas à API
 *     (`/api/v1/...`) quando o usuário está autenticado;
 *  2. NORMALIZA erros: mapeia 401 → limpa credenciais e mantém a loja
 *     utilizável (o usuário só é deslogado quando o TOKEN expira — erros
 *     de rota pública continuam funcionando);
 *  3. Sessão expirada → aviso único e redirecionamento leve.
 */
export const apiInterceptor: HttpInterceptorFn = (req, next) => {
  const token = apiState.token();

  const authReq =
    token && req.url.includes('/api/')
      ? req.clone({ setHeaders: { Authorization: `Bearer ${token}` } })
      : req;

  return next(authReq).pipe(
    catchError((error: unknown) => {
      // Só reage a chamadas da nossa API — recursos externos (fonts, imagens)
      // não deslogam ninguém.
      const isApiCall = req.url.includes('/api/');

      if (isApiCall && error instanceof HttpErrorResponse) {
        if (error.status === 401 && apiState.hasToken()) {
          // Token inválido/expirado: limpa a sessão integrada e avisa.
          apiState.setToken(null);
          const toast = inject(ToastService);
          const router = inject(Router);
          toast.info('Sua sessão expirou. Entre novamente para continuar.');
          router.navigate(['/login']);
        }
      }

      return throwError(() => error);
    }),
  );
};
