<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Agendamento — C-Vendas
|--------------------------------------------------------------------------
|
| Registre o agendador no cron do servidor (produção):
|   * * * * * cd /caminho/do/backend && php artisan schedule:run >> /dev/null 2>&1
|
*/

/*
 * Alerta de entregas atrasadas: todos os dias às 08:00, verifica envios
 * cuja previsão venceu e que ainda não foram entregues; notifica a equipe
 * (e-mail do painel) uma única vez por envio (delay_notified_at).
 */
Schedule::command('logistics:check-delays')->dailyAt('08:00');

/*
 * Sincronização de rastreamento: a cada 6h, consulta os drivers logísticos
 * configurados (Melhor Envio / Karrio / Correios) para envios em trânsito
 * SEM atualização recente — com cache e retentativas controladas.
 * Drivers sem credenciais (modo manual) são ignorados.
 */
Schedule::command('logistics:sync-tracking')->everySixHours();
