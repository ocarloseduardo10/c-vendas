<?php

namespace App\Console\Commands;

use App\Logistics\ShippingManager;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Console\Command;

/**
 * Sincroniza o rastreamento junto às transportadoras CONFIGURADAS
 * (Melhor Envio / Karrio / Correios com contrato).
 *
 * Proteções contra consultas excessivas às APIs:
 *  - só envios EM ROTA e sem atualização há mais de 6 horas;
 *  - só drivers com credenciais configuradas (modo manual = webhook/painel);
 *  - máximo de 50 envios por execução;
 *  - falhas de API não derrubam a execução (registradas no log).
 */
class SyncTracking extends Command
{
    protected $signature = 'logistics:sync-tracking {--limit=50 : máximo de envios por execução}';

    protected $description = 'Sincroniza rastreamento junto às transportadoras configuradas';

    public function handle(ShippingManager $manager, TrackingService $tracking): int
    {
        $limit = (int) $this->option('limit');

        $shipments = Shipment::query()
            ->whereIn('status', [Shipment::STATUS_LABEL_CREATED, Shipment::STATUS_IN_TRANSIT, Shipment::STATUS_OUT_FOR_DELIVERY])
            ->where(fn ($q) => $q
                ->whereNull('last_event_at')
                ->orWhere('last_event_at', '<', now()->subHours(6)))
            ->whereNotNull('tracking_code')
            ->with(['carrier', 'order'])
            ->orderBy('last_event_at')
            ->limit(max(1, $limit))
            ->get();

        if ($shipments->isEmpty()) {
            $this->info('Nenhum envio precisa de sincronização agora.');

            return self::SUCCESS;
        }

        $updated = 0;
        $skipped = 0;

        foreach ($shipments as $shipment) {
            $driver = $manager->for($shipment->carrier);

            if (! $driver->isConfigured()) {
                $skipped++;
                continue;
            }

            try {
                $events = $driver->fetchTracking($shipment);

                foreach ($events as $event) {
                    $tracking->processEvent($shipment->carrier, $event);
                    $updated++;
                }
            } catch (\Throwable $e) {
                // API fora do ar / contrato inválido: registra e segue.
                $this->warn("[{$shipment->tracking_code}] {$e->getMessage()}");
                report($e);
            }
        }

        $this->info("Sincronização concluída: {$updated} evento(s) processado(s), {$skipped} envio(s) em modo manual.");

        return self::SUCCESS;
    }
}
