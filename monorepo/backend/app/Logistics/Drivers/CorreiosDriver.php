<?php

namespace App\Logistics\Drivers;

use App\Logistics\LogisticsException;
use App\Logistics\ShippingDriver;
use App\Models\Shipment;
use Illuminate\Support\Facades\Http;

/**
 * Driver Correios (Sigep Web / SRO).
 *
 * Configure no .env:
 *   CORREIOS_USER=...  CORREIOS_PASSWORD=...  (contrato Sigep)
 *   CORREIOS_ADMIN_CODE=... (código administrativo)
 *
 * Rastreamento (SRO) usa o código de objeto (SS123456789BR).
 */
class CorreiosDriver implements ShippingDriver
{
    private const SIGEP_URL = 'https://apps.correios.com.br/SigepMasterJPA/AtendeCliente/service';

    private const SRO_URL = 'https://proxyapp.correios.com.br/v1/sro-rastro';

    public function __construct(
        private ?string $user = null,
        private ?string $password = null,
    ) {
        $this->user ??= config('services.correios.user') ?: env('CORREIOS_USER');
        $this->password ??= config('services.correios.password') ?: env('CORREIOS_PASSWORD');
    }

    public function name(): string
    {
        return 'correios';
    }

    public function isConfigured(): bool
    {
        return ! empty($this->user) && ! empty($this->password);
    }

    public function quote(array $shipment): array
    {
        throw new LogisticsException(
            'Cotação Correios via Sigep requer contrato com os Correios. Use o driver Melhor Envio (que revende Correios sem contrato) ou configure o frete manualmente.'
        );
    }

    public function purchaseLabel(array $payload): array
    {
        throw new LogisticsException('Geração de etiqueta Correios requer contrato Sigep ativo (CORREIOS_USER/CORREIOS_PASSWORD).');
    }

    /**
     * Rastreamento SRO dos Correios. O mapa de status é normalizado pelo
     * TrackingService::STATUS_MAP ("em trânsito para", "saiu para entrega" etc.).
     */
    public function fetchTracking(Shipment $shipment): array
    {
        $response = Http::asJson()
            ->withHeaders(['app-token' => ''])
            ->post(self::SRO_URL, [
                'objetos' => [$shipment->tracking_code],
                'usuario' => $this->user,
                'senha' => $this->password,
            ])
            ->throw();

        $events = [];

        foreach ($response->json('objetos.0.eventos', []) as $event) {
            $descricao = mb_strtolower((string) ($event['descricao'] ?? ''));

            $status = match (true) {
                str_contains($descricao, 'postado') => 'label_created',
                str_contains($descricao, 'saiu para entrega') => 'out_for_delivery',
                str_contains($descricao, 'entregue') => 'delivered',
                default => 'in_transit',
            };

            $events[] = [
                'status' => $status,
                'description' => (string) ($event['descricao'] ?? 'Movimentação nos Correios'),
                'location' => trim(($event['unidade']['local'] ?? '').(($event['unidade']['cidade'] ?? '') ? ' — '.$event['unidade']['cidade'] : '')) ?: null,
                'occurred_at' => ($event['dtHrCriado'] ?? now()->toIso8601String()),
                'carrier_event_id' => null,
            ];
        }

        return $events;
    }
}
