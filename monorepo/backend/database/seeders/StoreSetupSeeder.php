<?php

namespace Database\Seeders;

use App\Models\Carrier;
use App\Models\Coupon;
use App\Models\Setting;
use App\Support\DemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Transportadoras, cupons e configurações iniciais da loja.
 *
 * Segurança: TODO segredo de webhook é gerado aleatoriamente no seed
 * (nunca determinístico). Consulte/redefina cada secret em
 * Logística → Transportadoras no painel.
 */
class StoreSetupSeeder extends Seeder
{
    public function run(): void
    {
        // ------------------------------------------------------------------
        // Transportadoras — cada uma com o PRÓPRIO segredo de webhook.
        // ------------------------------------------------------------------
        $carriers = [
            [
                'name' => 'Correios',
                'slug' => 'correios',
                'driver' => 'correios',
                'supports_tracking' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Melhor Envio',
                'slug' => 'melhor-envio',
                'driver' => 'melhor_envio',
                'supports_tracking' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Jadlog',
                'slug' => 'jadlog',
                'driver' => 'manual',
                'supports_tracking' => true,
                'is_active' => true,
            ],
        ];

        foreach ($carriers as $carrier) {
            Carrier::updateOrCreate(
                ['slug' => $carrier['slug']],
                [
                    'name' => $carrier['name'],
                    'is_active' => $carrier['is_active'],
                    'supports_tracking' => $carrier['supports_tracking'],
                    // Segredo ALEATÓRIO por transportadora — nenhum valor
                    // fixo/padrão em código. Gerencie pelo painel (Logística
                    // → Transportadoras) para consultar ou redefinir.
                    'webhook_secret' => Str::random(32),
                    'config' => ['driver' => $carrier['driver']],
                ],
            );
        }

        $this->command?->info('Transportadoras: 3 segredos de webhook gerados aleatoriamente (gerencie em Logística → Transportadoras).');

        if (! DemoData::enabled()) {
            $this->seedSettings();
            $this->command?->info('Cupons de demonstração desativados neste ambiente.');

            return;
        }

        // ------------------------------------------------------------------
        // Cupons de demonstração (apenas local/testing ou SEED_DEMO_DATA).
        // ------------------------------------------------------------------
        $coupons = [
            // 10% de desconto, mínimo R$ 100, válidos por 90 dias.
            ['code' => 'BEMVINDO10', 'type' => 'percent', 'value' => 10, 'min' => 10000, 'days' => 90],
            // Frete grátis (R$ 24,90 fixos), mínimo R$ 200.
            ['code' => 'FRETEGRATIS', 'type' => 'fixed', 'value' => 2490, 'min' => 20000, 'days' => 60],
            // 15% para a primeira compra, 100 usos.
            ['code' => 'PRIMEIRA15', 'type' => 'percent', 'value' => 15, 'min' => 15000, 'days' => 30],
        ];

        foreach ($coupons as $coupon) {
            Coupon::updateOrCreate(
                ['code' => $coupon['code']],
                [
                    'type' => $coupon['type'],
                    'value' => $coupon['value'],
                    'min_subtotal_cents' => $coupon['min'],
                    'starts_at' => now()->startOfDay(),
                    'ends_at' => now()->addDays($coupon['days'])->endOfDay(),
                    'usage_limit' => 500,
                    'is_active' => true,
                ],
            );
        }

        $this->seedSettings();

        $this->command?->info('Configuração: 3 transportadoras, 3 cupons demo, 13 settings.');
    }

    /**
     * Configurações padrão da loja (identidade, entrega, pagamento, e-mail).
     * Valores fictícios — personalize no painel (Configurações da loja).
     */
    private function seedSettings(): void
    {
        $settings = [
            'store_name' => ['C-Vendas', 'identity'],
            'store_slogan' => ['As Melhores Modas do Momento', 'identity'],
            'store_email' => ['contato@cvendas.com', 'identity'],
            'store_phone' => ['(61) 99999-0000', 'identity'],
            'store_logo_path' => ['images/logo-c-vendas.png', 'identity'],
            'store_primary_color' => ['#FE980F', 'identity'],
            'shipping_default_fee_cents' => ['2490', 'shipping'],
            'shipping_free_above_cents' => ['29900', 'shipping'],
            'shipping_origin_cep' => ['70000-000', 'shipping'],
            'payment_pix_discount_percent' => ['5', 'payment'],
            'payment_methods' => ['pix,cartao,boleto', 'payment'],
            'mail_from_address' => ['no-reply@cvendas.local', 'email'],
            'mail_contact_to' => ['contato@cvendas.com', 'email'],
        ];

        foreach ($settings as $key => [$value, $group]) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => $group],
            );
        }
    }
}
