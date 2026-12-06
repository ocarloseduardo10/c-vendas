<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Webhook de eventos logísticos (Karrio, Melhor Envio, Correios, Jadlog...).
 *
 * Endpoint: POST /api/webhooks/logistics/{carrier}
 *
 * AUTENTICAÇÃO POR ASSINATURA (HMAC-SHA256):
 *   Cabeçalho: X-Webhook-Signature
 *   Payload:   hash_hmac('sha256', $corpoBruto, $secretDaTransportadora)
 *
 *   O secret é EXCLUSIVO de cada transportadora (tabela carriers) e nunca
 *   sai do backend. Assinatura inválida → 401, sem processar nada.
 *
 * IDEMPOTÊNCIA: eventos com o mesmo `carrier_event_id` para o mesmo envio
 * são ignorados (sem duplicar histórico/notificações).
 *
 * FORMATO ACEITO (compatível com Karrio/melhorenvio):
 * {
 *   "events": [
 *     {
 *       "tracking_code": "SS123456789BR",
 *       "order_number": "10258",
 *       "carrier_event_id": "evt-0001",
 *       "status": "in_transit",
 *       "description": "Encomenda encaminhada",
 *       "location": "CTE Brasília/DF",
 *       "occurred_at": "2026-11-28T14:30:00-03:00"
 *     }
 *   ]
 * }
 */
class LogisticsWebhookController extends Controller
{
    public function __invoke(Request $request, string $carrier, TrackingService $tracking): JsonResponse
    {
        // 1. Transportadora cadastrada e ativa?
        $carrierModel = Carrier::query()
            ->where('slug', strtolower($carrier))
            ->first();

        if (! $carrierModel || ! $carrierModel->is_active) {
            return response()->json(['message' => 'Transportadora não registrada.'], 404);
        }

        // 2. Assinatura HMAC-SHA256 válida? (comparação em tempo constante)
        $raw = $request->getContent();
        $signature = (string) $request->header('X-Webhook-Signature');
        $expected = hash_hmac('sha256', $raw, $carrierModel->webhook_secret);

        if (empty($signature) || ! hash_equals($expected, $signature)) {
            Log::warning('Webhook logístico com assinatura inválida', ['carrier' => $carrier]);

            return response()->json(['message' => 'Assinatura de webhook inválida.'], 401);
        }

        // 3. Payload válido (array de eventos, máximo 100 por lote).
        $events = $request->input('events', []);
        if (! is_array($events) || $events === []) {
            return response()->json(['message' => 'Nenhum evento informado.'], 422);
        }
        if (count($events) > 100) {
            return response()->json(['message' => 'Lote muito grande (máx. 100 eventos).'], 422);
        }

        // 4. Processa cada evento (idempotente) e reporta o resultado.
        $processed = 0;
        $duplicated = 0;
        $errors = [];

        foreach ($events as $index => $event) {
            if (! is_array($event)) {
                continue;
            }

            try {
                $result = $tracking->processEvent($carrierModel, $event);

                $result['duplicated'] ? $duplicated++ : $processed++;
            } catch (\InvalidArgumentException $e) {
                $errors[] = ['index' => $index, 'message' => $e->getMessage()];
            } catch (\Throwable $e) {
                // Um evento com problema não derruba os demais do lote.
                Log::error('Falha ao processar evento de webhook', [
                    'carrier' => $carrier,
                    'index' => $index,
                    'error' => $e->getMessage(),
                ]);
                $errors[] = ['index' => $index, 'message' => 'Erro interno ao processar o evento.'];
            }
        }

        return response()->json([
            'message' => 'Lote processado.',
            'processed' => $processed,
            'duplicated' => $duplicated,
            'errors' => $errors,
        ]);
    }
}
