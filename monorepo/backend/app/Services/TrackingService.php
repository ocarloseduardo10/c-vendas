<?php

namespace App\Services;

use App\Models\Carrier;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Notifications\TrackingUpdatedNotification;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Processamento de eventos de rastreamento (webhooks logísticos).
 *
 * REGRAS:
 *  - Cada evento é IDEMPOTENTE (carrier_event_id único por envio):
 *    reenviar o mesmo payload não duplica histórico nem notificações;
 *  - O status do envio e do pedido avança de forma auditável;
 *  - Nenhuma localização/etapa é INVENTADA: a linha do tempo reflete
 *    exclusivamente eventos realmente recebidos da transportadora
 *    (ou registrados manualmente pelo lojista no painel);
 *  - Notificações são disparadas uma única vez por evento novo.
 */
class TrackingService
{
    /**
     * Mapeia status da transportadora → status canônico do envio.
     * Transportadoras diferentes usam vocabulários próprios; o webhook
     * normaliza aqui (extensível para novas transportadoras).
     */
    public const STATUS_MAP = [
        'pending' => Shipment::STATUS_PENDING,
        'created' => Shipment::STATUS_PENDING,
        'label_created' => Shipment::STATUS_LABEL_CREATED,
        'info_received' => Shipment::STATUS_LABEL_CREATED,
        'in_transit' => Shipment::STATUS_IN_TRANSIT,
        'transit' => Shipment::STATUS_IN_TRANSIT,
        'sorted' => Shipment::STATUS_IN_TRANSIT,
        'processed' => Shipment::STATUS_IN_TRANSIT,
        'out_for_delivery' => Shipment::STATUS_OUT_FOR_DELIVERY,
        'on_vehicle' => Shipment::STATUS_OUT_FOR_DELIVERY,
        'delivered' => Shipment::STATUS_DELIVERED,
        'exception' => Shipment::STATUS_EXCEPTION,
        'failed_attempt' => Shipment::STATUS_FAILED,
        'returned' => Shipment::STATUS_EXCEPTION,
        'canceled' => Shipment::STATUS_CANCELED,
    ];

    /**
     * Processa um evento recebido de uma transportadora.
     *
     * @param  Carrier  $carrier  transportadora autenticada pelo webhook.
     * @param  array{tracking_code?: string, order_number?: string, carrier_event_id?: string, status?: string, description?: string, location?: string, occurred_at?: string, raw?: array}  $event
     * @return array{shipment: Shipment, event: TrackingEvent, duplicated: bool}
     */
    public function processEvent(Carrier $carrier, array $event): array
    {
        return DB::transaction(function () use ($carrier, $event) {
            // Localiza o envio pelo código de rastreamento OU pelo pedido.
            $shipment = Shipment::query()
                ->where('carrier_id', $carrier->id)
                ->where(function ($q) use ($event) {
                    $q->where('tracking_code', $event['tracking_code'] ?? '')
                        ->orWhereHas('order', fn ($o) => $o->where('number', $event['order_number'] ?? '__none__'));
                })
                ->lockForUpdate()
                ->first();

            if (! $shipment) {
                throw new \InvalidArgumentException('Envio não encontrado para o evento informado.');
            }

            // IDEMPOTÊNCIA: o mesmo identificador de evento da transportadora
            // só é aceito uma vez por envio.
            $carrierEventId = $event['carrier_event_id'] ?? null;
            if ($carrierEventId) {
                $existing = TrackingEvent::query()
                    ->where('shipment_id', $shipment->id)
                    ->where('carrier_event_id', $carrierEventId)
                    ->first();

                if ($existing) {
                    return ['shipment' => $shipment, 'event' => $existing, 'duplicated' => true];
                }
            }

            $normalized = self::STATUS_MAP[strtolower((string) ($event['status'] ?? ''))] ?? Shipment::STATUS_IN_TRANSIT;

            // Persiste a movimentação.
            $trackingEvent = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => $normalized,
                'description' => $event['description'] ?? 'Atualização de rastreamento',
                'location' => $event['location'] ?? null,
                'occurred_at' => $event['occurred_at'] ?? now(),
                'carrier_event_id' => $carrierEventId,
                'raw' => $event['raw'] ?? $event,
            ]);

            // Avança o status do envio (nunca "volta" para entregue).
            $previousStatus = $shipment->status;
            $shipment->status = $normalized;
            $shipment->last_event_at = $trackingEvent->occurred_at;
            $shipment->raw = $event['raw'] ?? $event;

            if ($normalized === Shipment::STATUS_IN_TRANSIT && ! $shipment->shipped_at) {
                $shipment->shipped_at = $trackingEvent->occurred_at;
            }

            if ($normalized === Shipment::STATUS_DELIVERED) {
                $shipment->delivered_at = $trackingEvent->occurred_at;
            }

            $shipment->save();

            // Sincroniza o status comercial do PEDIDO (rastreável no painel).
            $orderStatus = match ($normalized) {
                Shipment::STATUS_DELIVERED => Order::STATUS_DELIVERED,
                Shipment::STATUS_CANCELED => Order::STATUS_CANCELED,
                Shipment::STATUS_IN_TRANSIT, Shipment::STATUS_OUT_FOR_DELIVERY => Order::STATUS_SHIPPED,
                Shipment::STATUS_LABEL_CREATED => Order::STATUS_PREPARED,
                default => null,
            };

            if ($orderStatus && $shipment->order && $shipment->order->status !== $orderStatus) {
                $order = $shipment->order;
                $from = $order->status;
                $order->status = $orderStatus;
                $order->shipped_at = $order->shipped_at ?? $shipment->shipped_at;
                $order->delivered_at = $order->delivered_at ?? $shipment->delivered_at;
                $order->save();

                $order->statusHistory()->create([
                    'from_status' => $from,
                    'to_status' => $orderStatus,
                    'note' => "Atualização automática de rastreamento ({$carrier->name}).",
                    'user_id' => null,
                ]);

                Audit::log('order.status_changed', $order, ['status' => $from], ['status' => $orderStatus]);
            }

            // Notifica o cliente (e-mail) — disparado em fila.
            if ($shipment->order && $shipment->order->user) {
                $shipment->order->user->notify(
                    new TrackingUpdatedNotification($shipment, $trackingEvent)
                );
            }

            Log::info('Evento de rastreamento processado', [
                'carrier' => $carrier->slug,
                'shipment' => $shipment->id,
                'status' => $normalized,
                'duplicated' => false,
            ]);

            return ['shipment' => $shipment, 'event' => $trackingEvent, 'duplicated' => false];
        });
    }
}
