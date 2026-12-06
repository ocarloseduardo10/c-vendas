<?php

use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->carrier = Carrier::create([
        'name' => 'Correios Teste',
        'slug' => 'correios',
        'webhook_secret' => 'segredo-de-teste-123',
        'config' => ['driver' => 'correios'],
    ]);

    $cliente = User::factory()->create();
    $pedido = $cliente->orders()->create([
        'number' => '10258',
        'customer_name' => $cliente->name,
        'customer_email' => $cliente->email,
        'status' => 'shipped',
        'payment_method' => 'pix',
        'subtotal_cents' => 10000,
        'shipping_cents' => 2490,
        'total_cents' => 12490,
        'ship_cep' => '70000000',
        'ship_city' => 'Brasília',
        'ship_uf' => 'DF',
    ]);

    $this->shipment = Shipment::create([
        'order_id' => $pedido->id,
        'carrier_id' => $this->carrier->id,
        'tracking_code' => 'SS123456789BR',
        'status' => Shipment::STATUS_IN_TRANSIT,
    ]);
});

it('aceita webhook com assinatura HMAC válida e atualiza o rastreio', function () {
    postWebhook('correios', [
        [
            'tracking_code' => 'SS123456789BR',
            'carrier_event_id' => 'evt-1',
            'status' => 'out_for_delivery',
            'description' => 'Objeto saiu para entrega',
            'location' => 'Brasília/DF',
            'occurred_at' => '2026-12-01T08:00:00-03:00',
        ],
    ])->assertOk()->assertJsonPath('processed', 1);

    expect($this->shipment->fresh()->status)->toBe(Shipment::STATUS_OUT_FOR_DELIVERY)
        ->and(TrackingEvent::count())->toBe(1);
});

it('rejeita webhook com assinatura inválida (401)', function () {
    postWebhook('correios', [
        ['tracking_code' => 'SS123456789BR', 'status' => 'delivered', 'description' => 'x'],
    ], assinatura: 'errada')->assertUnauthorized();

    expect(TrackingEvent::count())->toBe(0);
});

it('rejeita webhook sem assinatura (401)', function () {
    postWebhook('correios', [
        ['tracking_code' => 'SS123456789BR', 'status' => 'delivered', 'description' => 'x'],
    ], assinatura: null)->assertUnauthorized();
});

it('rejeita webhook de transportadora desconhecida (404)', function () {
    postWebhook('inexistente', [
        ['tracking_code' => 'X', 'status' => 'in_transit', 'description' => 'x'],
    ])->assertNotFound();
});

it('é idempotente: o mesmo evento não duplica histórico', function () {
    $payload = [[
        'tracking_code' => 'SS123456789BR',
        'carrier_event_id' => 'evt-único',
        'status' => 'in_transit',
        'description' => 'Movimentação',
        'occurred_at' => '2026-12-01T07:00:00-03:00',
    ]];

    postWebhook('correios', $payload)->assertOk()->assertJsonPath('processed', 1);
    postWebhook('correios', $payload)->assertOk()->assertJsonPath('duplicated', 1);

    expect(TrackingEvent::count())->toBe(1);
});

it('sincroniza o status do PEDIDO conforme o rastreamento', function () {
    postWebhook('correios', [
        [
            'tracking_code' => 'SS123456789BR',
            'carrier_event_id' => 'evt-entrega',
            'status' => 'delivered',
            'description' => 'Entrega efetuada',
            'occurred_at' => '2026-12-01T10:00:00-03:00',
        ],
    ])->assertOk();

    expect($this->shipment->order->fresh()->status)->toBe('delivered')
        ->and($this->shipment->fresh()->delivered_at)->not->toBeNull();
});

it('identifica envios atrasados (previsão vencida)', function () {
    $this->shipment->forceFill([
        'estimated_delivery' => now()->subDays(2),
        'status' => Shipment::STATUS_IN_TRANSIT,
    ])->save();

    expect($this->shipment->fresh()->is_delayed)->toBeTrue()
        ->and(Shipment::delayed()->count())->toBe(1);
});

it('não marca como atrasado envio entregue ou sem previsão', function () {
    expect($this->shipment->fresh()->is_delayed)->toBeFalse();

    $this->shipment->forceFill([
        'estimated_delivery' => now()->subDays(5),
        'status' => Shipment::STATUS_DELIVERED,
    ])->save();

    expect($this->shipment->fresh()->is_delayed)->toBeFalse();
});

it('consulta rastreamento público por código e por número do pedido', function () {
    $this->getJson('/api/v1/tracking/SS123456789BR')->assertOk()
        ->assertJsonPath('data.orderNumber', '10258')
        ->assertJsonPath('data.carrierName', 'Correios Teste');

    $this->getJson('/api/v1/tracking/10258')->assertOk()
        ->assertJsonPath('data.trackingCode', 'SS123456789BR');
});

it('retorna 404 para código de rastreamento inexistente', function () {
    $this->getJson('/api/v1/tracking/ZZ999999999BR')->assertNotFound();
});

it('não expõe o segredo da transportadora na API de rastreamento', function () {
    $json = $this->getJson('/api/v1/tracking/SS123456789BR')->assertOk()->getContent();

    expect($json)->not->toContain('segredo-de-teste-123');
});

/**
 * Envia um webhook assinado (ou não) para a transportadora informada.
 *
 * Importante: o HMAC é calculado sobre o CORPO BRUTO exato enviado —
 * por isso usamos call() com payload serializado uma única vez.
 *
 * @param array<int, array<string, mixed>> $events
 */
function postWebhook(string $carrierSlug, array $events, ?string $assinatura = 'auto')
{
    $payload = json_encode(['events' => $events], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $secret = Carrier::where('slug', $carrierSlug)->value('webhook_secret') ?? 'n/a';

    $signature = $assinatura === 'auto'
        ? hash_hmac('sha256', $payload, $secret)
        : $assinatura;

    $server = [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ];

    if ($assinatura !== null) {
        $server['HTTP_X_WEBHOOK_SIGNATURE'] = $signature;
    }

    return test()->call('POST', "/api/webhooks/logistics/{$carrierSlug}", [], [], [], $server, $payload);
}
