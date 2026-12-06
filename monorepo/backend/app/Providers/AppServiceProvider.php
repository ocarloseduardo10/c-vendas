<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Number;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureNumberFormatting();
        $this->configureRateLimiting();
    }

    /**
     * Formatação de números do Laravel/Filament.
     *
     * Quando a extensão intl do PHP NÃO está disponível (ex.: binário PHP
     * estático usado em demonstração), usamos o polyfill symfony/polyfill-intl-icu
     * — que só suporta o locale "en". Nesse caso fixamos o locale do helper
     * Number em "en" (o painel continua em português; apenas separadores
     * numéricos gerados internamente mudam: 1,234.56).
     *
     * Com PHP completo (produção), intl nativo usa o locale pt_BR: 1.234,56.
     * Nossos widgets e recursos usam sempre o helper App\Support\Money,
     * que formata em pt-BR de forma independente do intl.
     */
    private function configureNumberFormatting(): void
    {
        if (! extension_loaded('intl')) {
            Number::useLocale('en');
        }
    }

    /**
     * Rate limiting: proteção contra força bruta e abuso da API/webhooks.
     */
    private function configureRateLimiting(): void
    {
        // Endpoints públicos de catálogo: 120 req/min por IP.
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        // Login/cadastro: 10 tentativas/min por IP + email.
        RateLimiter::for('auth', function (Request $request) {
            $key = strtolower((string) $request->input('email', $request->ip()));

            return Limit::perMinute(10)->by($key.'|'.$request->ip());
        });

        // Webhooks de logística: 60/min por IP (eventos chegam em lote).
        RateLimiter::for('webhooks', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });
    }
}
