<?php

namespace App\Console\Commands;

use App\Models\Shipment;
use App\Notifications\DelayedShipmentNotification;
use Illuminate\Console\Command;

/**
 * Identifica envios ATRASADOS (previsão vencida, não entregues) e notifica
 * a equipe da loja — uma única vez por envio (delay_notified_at).
 *
 * Executado diariamente pelo agendador (routes/console.php).
 */
class CheckDelayedShipments extends Command
{
    protected $signature = 'logistics:check-delays';

    protected $description = 'Identifica entregas atrasadas e notifica a equipe da loja';

    public function handle(): int
    {
        $delayed = Shipment::query()
            ->delayed()
            ->with(['order', 'carrier'])
            ->get();

        if ($delayed->isEmpty()) {
            $this->info('Nenhuma entrega atrasada no momento.');

            return self::SUCCESS;
        }

        $notified = 0;

        foreach ($delayed as $shipment) {
            // Notifica uma única vez por envio.
            if ($shipment->delay_notified_at) {
                continue;
            }

            $shipment->forceFill(['delay_notified_at' => now()])->save();

            $shipment->order?->user?->notify(new DelayedShipmentNotification($shipment));

            $notified++;
        }

        $this->table(
            ['Envio', 'Código', 'Transportadora', 'Previsão', 'Status'],
            $delayed->map(fn (Shipment $s) => [
                '#'.$s->order?->number,
                $s->tracking_code ?? '—',
                $s->carrier?->name ?? '—',
                $s->estimated_delivery?->format('d/m/Y') ?? '—',
                $s->status_label,
            ])->all(),
        );

        $this->info("{$delayed->count()} entrega(s) atrasada(s); {$notified} notificação(ões) enviada(s).");

        return self::SUCCESS;
    }
}
