<?php

namespace App\Logistics\Drivers;

use App\Logistics\LogisticsException;
use App\Logistics\ShippingDriver;
use App\Models\Shipment;
use Illuminate\Support\Facades\Http;

/**
 * Driver Melhor Envio (https://melhorenvio.com.br — SDK: melhorenvio/shipment-sdk-php).
 *
 * Endpoints e payloads seguem a API v2 do Melhor Envio. Configure no .env:
 *   MELHOR_ENVIO_TOKEN=...  (token de aplicação + usuário)
 *   MELHOR_ENVIO_ENV=production|sandbox
 *
 * Nenhum token é exposto à loja Angular — tudo fica no backend.
 */
class MelhorEnvioDriver implements ShippingDriver
{
    private const BASE_URL_PRODUCTION = 'https://www.melhorenvio.com.br/api/v2';

    private const BASE_URL_SANDBOX = 'https://sandbox.melhorenvio.com.br/api/v2';

    public function __construct(
        private ?string $token = null,
        private string $environment = 'sandbox',
        private ?string $baseUrl = null,
    ) {
        $this->token ??= config('services.melhorenvio.token') ?: env('MELHOR_ENVIO_TOKEN');
        $this->environment = config('services.melhorenvio.env') ?: env('MELHOR_ENVIO_ENV', 'sandbox');
        $this->baseUrl ??= $this->environment === 'production'
            ? self::BASE_URL_PRODUCTION
            : self::BASE_URL_SANDBOX;
    }

    public function name(): string
    {
        return 'melhor_envio';
    }

    public function isConfigured(): bool
    {
        return ! empty($this->token);
    }

    public function quote(array $shipment): array
    {
        $response = $this->client()->post('/me/shipment/calculate', [
            'from' => ['postal_code' => $shipment['cep_origem']],
            'to' => ['postal_code' => $shipment['cep_destino']],
            'products' => array_map(fn ($item) => [
                'weight' => max(0.1, ($item['weight_g'] ?? 300) / 1000),
                'width' => $item['width_cm'] ?? 15,
                'height' => $item['height_cm'] ?? 10,
                'length' => $item['length_cm'] ?? 20,
                'insurance_value' => $item['declared_value_cents'] / 100,
                'quantity' => 1,
            ], $shipment['items']),
        ])->throw();

        $quotes = [];

        foreach ($response->json() as $service) {
            $quotes[] = [
                'service' => $service['name'] ?? 'Serviço',
                'carrier' => $service['company']['name'] ?? 'Melhor Envio',
                'price_cents' => (int) round((float) ($service['price'] ?? 0) * 100),
                'delivery_days' => (int) ($service['delivery_time'] ?? 5),
            ];
        }

        return $quotes;
    }

    public function purchaseLabel(array $payload): array
    {
        $response = $this->client()->post('/me/shipment/generate', $payload)->throw();

        return [
            'tracking_code' => (string) $response->json('tracking'),
            'label_url' => $response->json('url') ?? null,
        ];
    }

    public function fetchTracking(Shipment $shipment): array
    {
        $response = $this->client()->get("/me/shipment/tracking", [
            'tracking' => $shipment->tracking_code,
        ])->throw();

        $events = [];

        foreach ($response->json('data', []) as $event) {
            $events[] = [
                'status' => (string) ($event['status'] ?? 'in_transit'),
                'description' => (string) ($event['description'] ?? 'Movimentação registrada'),
                'location' => $event['city'] ?? null,
                'occurred_at' => (string) ($event['date'] ?? now()->toIso8601String()),
                'carrier_event_id' => isset($event['id']) ? (string) $event['id'] : null,
            ];
        }

        return $events;
    }

    private function client(): \Illuminate\Http\Client\PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new LogisticsException('Melhor Envio não configurado: defina MELHOR_ENVIO_TOKEN no .env.');
        }

        return Http::baseUrl($this->baseUrl)
            ->withToken($this->token)
            ->acceptJson()
            ->timeout(20)
            ->retry(2, 500);
    }
}
