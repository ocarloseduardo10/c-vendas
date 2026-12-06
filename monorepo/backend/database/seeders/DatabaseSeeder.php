<?php

namespace Database\Seeders;

use App\Support\DemoData;
use Illuminate\Database\Seeder;

/**
 * Seeder principal.
 *
 * Estrutural (sempre): papéis/permissões (RoleSeeder), usuários conforme
 * ambiente (UserSeeder) e configuração/transportadoras da loja
 * (StoreSetupSeeder — segredos de webhook sempre aleatórios).
 *
 * Demonstração (apenas local/testing, ou SEED_DEMO_DATA=true): catálogo,
 * blog, cupons e pedidos fictícios. Em produção nada de demonstração é
 * criado — o administrador é criado com `php artisan admin:create`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            StoreSetupSeeder::class,
        ]);

        if (DemoData::enabled()) {
            $this->call([
                CatalogSeeder::class,
                BlogPostSeeder::class,
                DemoOrderSeeder::class,
            ]);

            $this->command?->info('Dados de demonstração criados (catálogo, blog e pedidos fictícios).');

            return;
        }

        $this->command?->warn('Dados de demonstração DESATIVADOS (ambiente '.app()->environment().' — use SEED_DEMO_DATA=true para forçar).');
        $this->command?->warn('Crie o administrador do painel com `php artisan admin:create`.');
    }
}
