<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\TrackingResource;
use App\Models\Shipment;
use Illuminate\Http\JsonResponse;

/**
 * Acompanhamento de entregas — alimenta a página "Acompanhe seu pedido"
 * da loja Angular (linha do tempo, código, transportadora, previsão,
 * histórico de movimentações).
 *
 * Consulta PÚBLICA por código de rastreamento OU por número do pedido
 * (como os Correios fazem). Nenhuma coordenada GPS é inventada: só o que
 * a transportadora forneceu.
 */
class TrackingController extends Controller
{
    public function show(string $code): JsonResponse
    {
        $code = trim($code);

        $shipment = Shipment::query()
            ->where('tracking_code', $code)
            ->orWhereHas('order', fn ($q) => $q->where('number', $code))
            ->with(['carrier', 'order', 'events'])
            ->first();

        if (! $shipment) {
            return response()->json([
                'message' => 'Nenhum envio encontrado para o código informado.',
            ], 404);
        }

        return response()->json([
            'data' => TrackingResource::make($shipment),
        ]);
    }
}
