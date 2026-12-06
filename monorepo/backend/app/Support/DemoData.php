<?php

namespace App\Support;

use Illuminate\Support\Facades\App;

/**
 * Controle explícito de ativação dos dados de demonstração (seeders).
 *
 * O catálogo de demonstração (produtos, blog, cupons, pedidos e contas de
 * teste fictícias) só é criado em ambientes NÃO produtivos:
 *
 *  - local / testing        → dados demo ATIVADOS (padrão);
 *  - qualquer outro env    → dados demo DESATIVADOS;
 *  - SEED_DEMO_DATA=true|false → sobrescreve o padrão em QUALQUER ambiente
 *    (use `false` para um banco local só com dados reais, ou `true` ao
 *    preparar um ambiente de staging para demonstração).
 *
 * Regra de segurança: nenhum seeder cria usuário com senha conhecida —
 * contas de demonstração recebem senha aleatória impressa apenas no
 * console, e o administrador real é criado com `php artisan admin:create`.
 */
class DemoData
{
    public static function enabled(): bool
    {
        $override = env('SEED_DEMO_DATA');

        if (is_string($override) && $override !== '') {
            return filter_var(strtolower($override), FILTER_VALIDATE_BOOL);
        }

        return App::environment(['local', 'testing']);
    }
}
