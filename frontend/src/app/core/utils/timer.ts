import { DestroyRef } from '@angular/core';

/**
 * Agenda um `setTimeout` que é cancelado automaticamente quando o
 * componente/serviço que o criou é destruído.
 *
 * Correção 2.7: temporizadores de UI (checkout, login, contato) não devem
 * sobreviver à navegação — sem isso, o usuário podia iniciar o pagamento,
 * sair da página e ainda assim ter o carrinho apagado 1,6s depois.
 */
export function setTimeoutUntilDestroyed(
  destroyRef: DestroyRef,
  handler: () => void,
  timeout: number,
): void {
  const id = setTimeout(() => handler(), timeout);
  destroyRef.onDestroy(() => clearTimeout(id));
}
