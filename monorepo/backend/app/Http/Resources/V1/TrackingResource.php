<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rastreamento de envio serializado — alimenta a página "Acompanhe seu
 * pedido" da loja Angular (linha do tempo com etapas, código, transportadora,
 * previsão e histórico de movimentações).
 */
class TrackingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var \App\Models\Shipment $this */

        // Mapeia cada etapa canônica da linha do tempo para o estado atual.
        $steps = collect(\App\Models\Shipment::TIMELINE_STEPS)
            ->map(function (array $step, string $key) {
                $isCurrent = in_array($this->status, $step['shipmentStatuses'], true);
                $currentStepOrder = $this->currentStepOrder();
                $stepOrder = array_search($key, array_keys(\App\Models\Shipment::TIMELINE_STEPS), true);

                return [
                    'key' => $key,
                    'label' => $step['label'],
                    'description' => $this->stepDescription($key),
                    'done' => $currentStepOrder > $stepOrder || $this->status === \App\Models\Shipment::STATUS_DELIVERED,
                    'current' => $isCurrent,
                ];
            })
            ->values()
            ->all();

        return [
            'orderNumber' => $this->order?->number,
            'orderStatus' => $this->order?->status,
            'carrierName' => $this->carrier?->name,
            'trackingCode' => $this->tracking_code,
            'status' => $this->status,
            'statusLabel' => $this->status_label,
            'headline' => $this->headline(),
            'service' => $this->service,
            'estimatedDelivery' => $this->estimated_delivery?->toDateString(),
            'shippedAt' => $this->shipped_at?->toIso8601String(),
            'deliveredAt' => $this->delivered_at?->toIso8601String(),
            'isDelayed' => $this->is_delayed,
            'steps' => $steps,
            'events' => $this->events->map(fn ($event) => [
                'id' => $event->id,
                'status' => $event->status,
                'description' => $event->description,
                'location' => $event->location,
                'occurredAt' => $event->occurred_at?->toIso8601String(),
            ])->all(),
        ];
    }
}
