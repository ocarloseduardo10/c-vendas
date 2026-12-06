<?php

namespace App\Logistics;

use App\Models\Shipment;

/**
 * Contrato de um driver logístico (transportadora/integrador).
 *
 * Cada integração (Correios, Melhor Envio, Karrio, Jadlog...) implementa
 * estes métodos. Drivers que exigem credenciais devem lançar
 * LogisticsException quando não estiverem configurados — nunca devem
 * INVENTAR cotações, etiquetas ou rastreamento.
 */
interface ShippingDriver
{
    /** Identificador do driver (ex.: "correios", "melhor_envio", "karrio"). */
    public function name(): string;

    /** Está configurado (credenciais/URLs presentes)? */
    public function isConfigured(): bool;

    /**
     * Cota um frete para um carrinho.
     *
     * @param  array{cep_origem: string, cep_destino: string, items: array<array{weight_g?: int, length_cm?: int, width_cm?: int, height_cm?: int, declared_value_cents: int}>}  $shipment
     * @return array<int, array{service: string, carrier: string, price_cents: int, delivery_days: int, estimated_date?: string}>
     */
    public function quote(array $shipment): array;

    /**
     * Registra a etiqueta de envio na transportadora.
     *
     * @param  array{tracking_code: string, service: string, ...}  $payload
     * @return array{tracking_code: string, label_url?: string, estimated_delivery?: string}
     */
    public function purchaseLabel(array $payload): array;

    /**
     * Consulta o rastreamento atual de um envio NA TRANSPORTADORA.
     *
     * @return array<int, array{status: string, description: string, location?: string, occurred_at: string, carrier_event_id?: string}>
     */
    public function fetchTracking(Shipment $shipment): array;
}
