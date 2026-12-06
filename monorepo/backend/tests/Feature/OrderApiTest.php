<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->category = Category::create(['name' => 'Camisas', 'slug' => 'camisas']);
    $this->brand = Brand::create(['name' => 'Valentino', 'slug' => 'valentino']);

    $this->barato = Product::create([
        'category_id' => $this->category->id,
        'brand_id' => $this->brand->id,
        'sku' => 'SKU-1',
        'slug' => 'barato',
        'title' => 'Produto Barato',
        'description' => 'Preço R$ 60,00',
        'price_cents' => 6000,
        'stock' => 10,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);

    $this->caro = Product::create([
        'category_id' => $this->category->id,
        'brand_id' => $this->brand->id,
        'sku' => 'SKU-2',
        'slug' => 'caro',
        'title' => 'Produto Caro',
        'description' => 'Preço R$ 100,00',
        'price_cents' => 10000,
        'stock' => 5,
        'is_active' => true,
        'published_at' => now()->subDay(),
    ]);

    $this->user = User::factory()->create(['name' => 'Cliente', 'email' => 'cliente@pedidos.com']);
    $this->user->assignRole('customer');
});

it('cria pedido recalculando TODOS os valores no servidor (ignora preços do cliente)', function () {
    // O frontend pode enviar o que quiser: só id e quantidade são lidos.
    $response = actingAsCustomer($this->user)->postJson('/api/v1/orders', [
        'items' => [
            ['id' => $this->barato->id, 'quantity' => 2],       // 2 × R$ 60 = R$ 120
            ['id' => $this->caro->id, 'quantity' => 1],        // 1 × R$ 100 = R$ 100
        ],
        'paymentMethod' => 'pix', // −5% de R$ 220 = R$ 11
        'ship' => shipData(),
    ]);

    // subtotal 22000 − pix 1100 + frete 2490 = 23390
    $response->assertCreated()
        ->assertJsonPath('data.subtotalCents', 22000)
        ->assertJsonPath('data.discountCents', 1100)
        ->assertJsonPath('data.shippingCents', 2490)
        ->assertJsonPath('data.totalCents', 23390);
});

it('agrega linhas duplicadas do mesmo produto antes de validar estoque', function () {
    actingAsCustomer($this->user)->postJson('/api/v1/orders', [
        // Duas linhas do MESMO produto: 8 + 8 = 16 > estoque 10 → rejeitado.
        'items' => [
            ['id' => $this->barato->id, 'quantity' => 8],
            ['id' => $this->barato->id, 'quantity' => 8],
        ],
        'paymentMethod' => 'cartao',
        'ship' => shipData(),
    ])->assertUnprocessable();

    expect($this->barato->fresh()->stock)->toBe(10)
        ->and(StockMovement::count())->toBe(0);
});

it('rejeita pedido com estoque insuficiente sem debitar nada', function () {
    actingAsCustomer($this->user)->postJson('/api/v1/orders', [
        'items' => [['id' => $this->caro->id, 'quantity' => 6]], // estoque 5
        'paymentMethod' => 'pix',
        'ship' => shipData(),
    ])->assertUnprocessable();

    expect($this->caro->fresh()->stock)->toBe(5);
});

it('rejeita produto não publicado', function () {
    $inativo = Product::create([
        'category_id' => $this->category->id,
        'slug' => 'inativo',
        'title' => 'Inativo',
        'description' => 'x',
        'price_cents' => 1000,
        'stock' => 1,
        'is_active' => true,
        'published_at' => null,
    ]);

    actingAsCustomer($this->user)->postJson('/api/v1/orders', [
        'items' => [['id' => $inativo->id, 'quantity' => 1]],
        'paymentMethod' => 'pix',
        'ship' => shipData(),
    ])->assertUnprocessable();
});

it('debita estoque e registra movimentação ao criar pedido', function () {
    actingAsCustomer($this->user)->postJson('/api/v1/orders', [
        'items' => [['id' => $this->barato->id, 'quantity' => 3]],
        'paymentMethod' => 'cartao',
        'ship' => shipData(),
    ])->assertCreated();

    expect($this->barato->fresh()->stock)->toBe(7)
        ->and(StockMovement::where('product_id', $this->barato->id)->count())->toBe(1);
});

it('aplica cupom percentual válido recalculado no servidor', function () {
    Coupon::create([
        'code' => 'TESTE20',
        'type' => 'percent',
        'value' => 20,
        'is_active' => true,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addDay(),
    ]);

    actingAsCustomer($this->user)->postJson('/api/v1/orders', [
        'items' => [['id' => $this->caro->id, 'quantity' => 1]], // R$ 100
        'paymentMethod' => 'cartao',
        'couponCode' => 'TESTE20',
        'ship' => shipData(),
    ])->assertCreated()
        ->assertJsonPath('data.discountCents', 2000) // 20% de 100
        ->assertJsonPath('data.totalCents', 10490);   // 10000-2000+2490

    expect(Coupon::where('code', 'TESTE20')->first()->used_count)->toBe(1);
});

it('rejeita cupom expirado, inativo, fora da janela ou sem saldo', function () {
    $casos = [
        ['code' => 'EXPIRADO', 'ends_at' => now()->subDay()],
        ['code' => 'INATIVO', 'is_active' => false],
        ['code' => 'FUTURO', 'starts_at' => now()->addDay()],
        ['code' => 'ESGOTADO', 'usage_limit' => 1, 'used_count' => 1],
    ];

    foreach ($casos as $caso) {
        Coupon::create(array_merge([
            'code' => $caso['code'],
            'type' => 'percent',
            'value' => 10,
            'is_active' => true,
        ], $caso));

        actingAsCustomer($this->user)->postJson('/api/v1/orders', [
            'items' => [['id' => $this->caro->id, 'quantity' => 1]],
            'paymentMethod' => 'cartao',
            'couponCode' => $caso['code'],
            'ship' => shipData(),
        ])->assertUnprocessable();
    }
});

it('aplica desconto PIX apenas uma vez, no servidor', function () {
    actingAsCustomer($this->user)->postJson('/api/v1/orders', [
        'items' => [['id' => $this->caro->id, 'quantity' => 1]], // R$ 100
        'paymentMethod' => 'pix',
        'ship' => shipData(),
    ])->assertCreated()->assertJsonPath('data.discountCents', 500);
});

it('valida cupom em preview antes do checkout', function () {
    Coupon::create([
        'code' => 'PREVIEW10',
        'type' => 'fixed',
        'value' => 1000,
        'is_active' => true,
    ]);

    actingAsCustomer($this->user)->postJson('/api/v1/orders/coupon/validate', [
        'code' => 'PREVIEW10',
        'subtotalCents' => 20000,
    ])->assertOk()->assertJsonPath('valid', true)->assertJsonPath('discountCents', 1000);
});

it('lista apenas os pedidos do próprio cliente', function () {
    $outro = User::factory()->create();
    $outro->assignRole('customer');

    app(OrderService::class)->create($this->user, pedidoPayload([$this->barato->id => 1], 'cartao'));
    app(OrderService::class)->create($outro, pedidoPayload([$this->caro->id => 1], 'pix'));

    $pedidos = actingAsCustomer($this->user)->getJson('/api/v1/orders')->assertOk();

    expect(collect($pedidos->json('data'))->count())->toBe(1)
        ->and($pedidos->json('data.0.customerName'))->toBe('Cliente');
});

it('não deixa um cliente ver pedido de outro', function () {
    $outro = User::factory()->create();
    $pedido = app(OrderService::class)->create($outro, pedidoPayload([$this->barato->id => 1], 'pix'));

    actingAsCustomer($this->user)->getJson("/api/v1/orders/{$pedido->number}")
        ->assertNotFound();
});

it('valida o endereço de entrega', function () {
    actingAsCustomer($this->user)->postJson('/api/v1/orders', [
        'items' => [['id' => $this->barato->id, 'quantity' => 1]],
        'paymentMethod' => 'pix',
        'ship' => array_merge(shipData(), ['cep' => '123']),
    ])->assertUnprocessable()->assertJsonValidationErrors(['ship.cep']);
});

/** Autentica via token Sanctum (mesma forma que a loja Angular usa). */
function actingAsCustomer(User $user)
{
    return test()->withToken($user->createToken('test')->plainTextToken);
}

/** Endereço de entrega válido. @return array<string, string> */
function shipData(): array
{
    return [
        'cep' => '70000-000',
        'street' => 'Rua Teste',
        'number' => '100',
        'complement' => 'Apto 10',
        'district' => 'Centro',
        'city' => 'Brasília',
        'uf' => 'DF',
    ];
}

/**
 * Payload de pedido no formato da API.
 *
 * @param array<int, int> $itens id do produto => quantidade
 * @return array<string, mixed>
 */
function pedidoPayload(array $itens, string $metodo): array
{
    $items = [];

    foreach ($itens as $id => $qty) {
        $items[] = ['id' => $id, 'quantity' => $qty];
    }

    return [
        'items' => $items,
        'paymentMethod' => $metodo,
        'ship' => shipData(),
    ];
}
