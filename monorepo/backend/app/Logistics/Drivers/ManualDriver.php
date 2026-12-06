<?php

namespace App\Logistics\Drivers;

use App\Logistics\LogisticsException;
use App\Logistics\ShippingDriver;
use App\Models\Shipment;

/**
 * Driver MANUAL (modo padrão sem integração ativa).
 *
 * Usado quando a loja ainda não configurou nenhuma API de transporte:
 * cotações/etiquetas ficam a cargo do lojista (tabela de frete fixo nas
 * configurações) e o rastreamento é atualizado por WEBHOOK ou pelo painel.
 *
 * IMPORTANTE: o driver manual NÃO gera rastreamento fictício — apenas
 * estrutura o código informado pelo lojista.
 */
class ManualDriver implements ShippingDriver
{
    public function name(): string
    {
        return 'manual';
    }

    /** Sempre "configurado" — não depende de credenciais externas. */
    public function isConfigured(): bool
    {
        return true;
    }

    public function quote(array $shipment): array
    {
        throw new LogisticsException(
            'Cotação automática indisponível no modo manual: configure o frete nas configurações da loja ou ative uma integração (Melhor Envio / Correios / Karrio).'
        );
    }

    public function purchaseLabel(array $payload): array
    {
        throw new LogisticsException(
            'Geração automática de etiqueta indisponível no modo manual: registre o envio manualmente no painel e cole a etiqueta da transportadora.'
        );
    }

    public function fetchTracking(Shipment $shipment): array
    {
        // No modo manual o rastreamento chega via webhook ou painel — nada a consultar.
        return [];
    }
}
