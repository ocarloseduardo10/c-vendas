<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\User;
use App\Support\DemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Criação de usuários.
 *
 * SEGURANÇA — nenhuma credencial fixa no código-fonte:
 *
 *  - ADMINISTRADOR do painel: criado de forma segura e interativa com
 *    `php artisan admin:create` (a senha é digitada no prompt e guardada
 *    apenas como hash). Este seeder NUNCA cria um administrador com senha
 *    conhecida — nem em demonstração.
 *
 *  - CONTAS DE DEMONSTRAÇÃO (100% fictícias): criadas somente quando os
 *    dados demo estão habilitados (ambientes local/testing, ou
 *    SEED_DEMO_DATA=true). As senhas são ALEATÓRIAS e impressas uma única
 *    vez no console durante o seed — não ficam registradas em arquivo,
 *    código ou banco legível.
 *
 *  - Em produção (demo desativado) o seeder não cria usuários; crie o
 *    administrador com `php artisan admin:create`.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (! DemoData::enabled()) {
            $this->command?->info('Usuários: dados de demonstração desativados neste ambiente.');
            $this->command?->info('Crie o administrador do painel com `php artisan admin:create`.');

            return;
        }

        // ---- Cliente de demonstração (conta comum da loja; dados fictícios) ----
        $clienteSenha = Str::random(12);
        $customer = User::updateOrCreate(
            ['email' => 'cliente@teste.com'],
            [
                'name' => 'Cliente Demo',
                'password' => Hash::make($clienteSenha),
                'phone' => '(61) 99999-0000',
                'is_active' => true,
            ],
        );
        $customer->assignRole('customer');

        // Endereço de entrega fictício do cliente de demonstração.
        Address::updateOrCreate(
            ['user_id' => $customer->id, 'cep' => '70000-000'],
            [
                'recipient' => 'Cliente Demo',
                'phone' => '(61) 99999-0000',
                'street' => 'Rua Exemplo da Demonstração',
                'number' => 'S/N',
                'complement' => 'Bloco A',
                'district' => 'Centro',
                'city' => 'Brasília',
                'uf' => 'DF',
                'is_default' => true,
            ],
        );

        // ---- Cliente histórico fictício (alimenta métricas do dashboard) ----
        $mariaSenha = Str::random(12);
        $maria = User::updateOrCreate(
            ['email' => 'maria.silva@teste.com'],
            [
                'name' => 'Maria Silva',
                'password' => Hash::make($mariaSenha),
                'phone' => '(11) 99999-0000',
                'is_active' => true,
            ],
        );
        $maria->assignRole('customer');

        $this->command?->warn('Senhas de demonstração geradas ALEATORIAMENTE (exibidas somente agora; não são salvas em arquivo):');
        $this->command?->table(
            ['Conta (fictícia)', 'E-mail', 'Senha gerada'],
            [
                ['Cliente demo (loja)', 'cliente@teste.com', $clienteSenha],
                ['Cliente histórico (dashboard)', 'maria.silva@teste.com', $mariaSenha],
            ],
        );
        $this->command?->info('Administrador do painel: crie com `php artisan admin:create` (nunca por seeder).');
    }
}
