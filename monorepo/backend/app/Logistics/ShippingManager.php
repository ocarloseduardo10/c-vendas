<?php

namespace App\Logistics;

use App\Logistics\Drivers\CorreiosDriver;
use App\Logistics\Drivers\KarrioDriver;
use App\Logistics\Drivers\ManualDriver;
use App\Logistics\Drivers\MelhorEnvioDriver;
use App\Models\Carrier;

/**
 * Registro de drivers logísticos da plataforma.
 *
 * Extensão para novas transportadoras: crie uma classe que implemente
 * ShippingDriver e registre em self::DRIVERS — o restante (webhook,
 * timeline, notificações) é reutilizado como está.
 */
class ShippingManager
{
    /**
     * Drivers disponíveis: chave = slug em carriers.config.driver.
     *
     * @var class-string<ShippingDriver>[]
     */
    public const DRIVERS = [
        'manual' => ManualDriver::class,
        'correios' => CorreiosDriver::class,
        'melhor_envio' => MelhorEnvioDriver::class,
        'karrio' => KarrioDriver::class,
    ];

    /** Driver para uma transportadora registrada (config.driver). */
    public function for(Carrier $carrier): ShippingDriver
    {
        return $this->driver($carrier->driver);
    }

    /** Instância de um driver pelo nome. */
    public function driver(string $name): ShippingDriver
    {
        $class = self::DRIVERS[$name] ?? ManualDriver::class;

        return app($class);
    }

    /** Todos os drivers registrados. */
    public function all(): array
    {
        return collect(self::DRIVERS)
            ->map(fn ($class) => app($class))
            ->all();
    }

    /** Drivers ATIVOS (configurados) — usados pelo comando de sincronização. */
    public function configured(): array
    {
        return collect($this->all())
            ->filter(fn (ShippingDriver $driver) => $driver->isConfigured() && ! $driver instanceof ManualDriver)
            ->values()
            ->all();
    }
}
