<?php

namespace App\Logistics\Drivers;

use App\Logistics\LogisticsException;
use App\Logistics\ShippingDriver;
use App\Models\Shipment;
use Illuminate\Support\Facades\Http;

/**
 * Driver Karrio (https://github.com/karrioapi/karrio — gateway logístico
 * multi-transportadora, self-hosted ou karrio.io).
 *
 * Configure no .env:
 *   KARRIO_URL=https://karrio.suaempresa.com  (ou https://api.karrio.io)
 *   KARRIO_TOKEN=...
 *
 * O Karrio abstrai várias transportadoras (inclusive Correios via
 * conectores) — o rastreamento volta normalizado pelo TrackingService.
 */
class KarrioDriver implements ShippingDriver
{
    public function __construct(
        private ?string $url = null,
        private ?string $token = null,
    ) {
        $this->url ??= rtrim((string) (config('services.karrio.url') ?: env('KARRIO_URL')), '/');
        $this->token ??= config('services.karrio.token') ?: env('KARRIO_TOKEN');
    }

    public function name(): string
    {
        return 'karrio';
    }

    public function isConfigured(): bool
    {
        return ! empty($this->url) && ! empty($this->token);
    }

    public function quote(array $shipment): array
    {
        $response = $this->client()->post('/v1/rates', [
            'shipper' => ['postal_code' => $shipment['cep_origem']],
            'recipient' => ['postal_code' => $shipment['cep_destino']],
            'parcels' => array_map(fn ($item) => [
                'weight' => max(0.1, ($item['weight_g'] ?? 300) / 1000),
                'width' => $item['width_cm'] ?? 15,
                'height' => $item['height_cm'] ?? 10,
                'length' => $item['length_cm'] ?? 20,
            ], $shipment['items']),
        ])->throw();

        $quotes = [];

        foreach ($response->json('rates', []) as $rate) {
            $quotes[] = [
                'service' => $rate['service'] ?? 'Serviço',
                'carrier' => $rate['carrier_name'] ?? 'Karrio',
                'price_cents' => (int) round((float) ($rate['total_charge'] ?? $rate['charge'] ?? 0) * 100),
                'delivery_days' => (int) ($rate['transit_days'] ?? 5),
            ];
        }

        return $quotes;
    }

    public function purchaseLabel(array $payload): array
    {
        $response = $this->client()->post('/v1/shipments', $payload)->throw();

        return [
            'tracking_code' => (string) $response->json('tracking_number'),
            'label_url' => $response->json('label_url') ?? null,
        ];
    }

    public function fetchTracking(Shipment $shipment): array
    {
        $carrierSlug = $shipment->carrier?->slug ?? 'generic';
        $response = $this->client()
            ->get("/v1/tracking", [
                'tracking_number' => $shipment->tracking_code,
                'carrier_name' => $carrierSlug,
            ])
            ->throw();

        $events = [];

        foreach ($response->json('tracking.events', []) as $event) {
            $events[] = [
                'status' => (string) ($event['status'] ?? 'in_transit'),
                'description' => (string) ($event['description'] ?? 'Movimentação registrada'),
                'location' => $event['location'] ?? null,
                'occurred_at' => (string) ($event['date'] ?? now()->toIso8601String()),
                'carrier_event_id' => isset($event['id']) ? (string) $event['id'] : null,
            ];
        }

        return $events;
    }

    private function client(): \Illuminate\Http\Client\PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new LogisticsException('Karrio não configurado: defina KARRIO_URL e KARRIO_TOKEN no .env.');
        }

        return Http::baseUrl($this->url)
            ->withToken($this->token)
            ->acceptJson()
            ->timeout(20)
            ->retry(2, 500);
    }
}
