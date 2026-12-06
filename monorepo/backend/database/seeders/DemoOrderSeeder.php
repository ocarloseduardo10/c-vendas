<?php

namespace Database\Seeders;

use App\Models\Carrier;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * PEDIDOS DE DEMONSTRAÇÃO — dados fictícios claramente identificáveis.
 *
 * ⚠️ Este seeder existe para que o painel, o dashboard e a página de
 * rastreamento da loja possam ser demonstrados com dados realistas.
 * NÃO há transação financeira real por trás: números de pedido, eventos
 * de rastreamento e clientes são de demonstração.
 *
 * O pedido de exemplo #10258 reproduz o cenário ilustrativo da página
 * "Acompanhe seu pedido" (Correios + código de rastreio).
 */
class DemoOrderSeeder extends Seeder
{
    public function run(): void
    {
        $cliente = User::where('email', 'cliente@teste.com')->first();
        $maria = User::where('email', 'maria.silva@teste.com')->first();
        $correios = Carrier::where('slug', 'correios')->first();

        $p = fn (int $id) => Product::find($id);

        // ------------------------------------------------------------------
        // 1) Pedido DEMO #10258 — em trânsito (exemplo ilustrativo do
        //    acompanhamento de entrega: confirmado → preparado → trânsito).
        // ------------------------------------------------------------------
        $order = $this->createOrder([
            'number' => '10258',
            'user' => $cliente,
            'items' => [
                [$p(3), 1],   // Vestido Preto - Gucci
                [$p(5), 2],   // Camiseta Branca - Gucci
            ],
            'status' => Order::STATUS_SHIPPED,
            'payment_method' => 'pix',
            'coupon' => 'BEMVINDO10',
            'created_at' => now()->subDays(3)->setTime(11, 24),
            'ship' => ['cep' => '70150900', 'street' => 'Praça dos Três Poderes', 'number' => 'S/N', 'complement' => 'Bloco A', 'district' => 'Zona Cívico-Administrativa', 'city' => 'Brasília', 'uf' => 'DF'],
        ]);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'carrier_id' => $correios->id,
            'tracking_code' => 'SS123456789BR', // código de DEMONSTRAÇÃO
            'status' => Shipment::STATUS_IN_TRANSIT,
            'service' => 'SEDEX',
            'estimated_delivery' => now()->addDays(2),
            'shipped_at' => now()->subDays(2)->setTime(17, 3),
            'last_event_at' => now()->subDay()->setTime(9, 41),
            'raw' => ['demo' => true],
        ]);

        // Movimentações reais de rastreamento (via TrackingService —
        // idempotentes e auditáveis), com datas coerentes.
        $events = [
            ['carrier_event_id' => 'demo-evt-0001', 'status' => 'label_created', 'description' => 'Produto embalado e pronto para envio', 'location' => 'CD C-Vendas — Brasília/DF', 'at' => now()->subDays(2)->setTime(15, 30)],
            ['carrier_event_id' => 'demo-evt-0002', 'status' => 'in_transit', 'description' => 'Encomenda encaminhada pela transportadora', 'location' => 'CTE Brasília/DF', 'at' => now()->subDays(1)->setTime(9, 41)],
        ];

        foreach ($events as $event) {
            \App\Models\TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => $event['status'],
                'description' => $event['description'],
                'location' => $event['location'],
                'occurred_at' => $event['at'],
                'carrier_event_id' => $event['carrier_event_id'],
                'raw' => ['demo' => true],
                'created_at' => $event['at'],
            ]);
        }

        $this->seedHistory($order, [
            [null, Order::STATUS_PENDING, 'Pedido recebido pela loja.', now()->subDays(3)->setTime(11, 24)],
            [Order::STATUS_PENDING, Order::STATUS_PAID, 'Pagamento aprovado.', now()->subDays(3)->setTime(11, 26)],
            [Order::STATUS_PAID, Order::STATUS_PREPARED, 'Pedido embalado.', now()->subDays(2)->setTime(15, 30)],
            [Order::STATUS_PREPARED, Order::STATUS_SHIPPED, 'Envio registrado: Correios · código SS123456789BR.', now()->subDays(2)->setTime(17, 3)],
        ]);

        // ------------------------------------------------------------------
        // 2) Pedidos históricos para o gráfico do dashboard (últimos 30 dias).
        // ------------------------------------------------------------------
        $historical = [
            ['number' => '10251', 'user' => $maria, 'items' => [[$p(1), 2], [$p(5), 1]], 'status' => Order::STATUS_DELIVERED, 'payment' => 'cartao', 'days_ago' => 28, 'shipped' => true, 'delivered' => true],
            ['number' => '10252', 'user' => $maria, 'items' => [[$p(10), 1]], 'status' => Order::STATUS_DELIVERED, 'payment' => 'pix', 'days_ago' => 21, 'shipped' => true, 'delivered' => true],
            ['number' => '10253', 'user' => $cliente, 'items' => [[$p(12), 1], [$p(11), 1]], 'status' => Order::STATUS_DELIVERED, 'payment' => 'boleto', 'days_ago' => 15, 'shipped' => true, 'delivered' => true],
            ['number' => '10254', 'user' => $maria, 'items' => [[$p(2), 1]], 'status' => Order::STATUS_DELIVERED, 'payment' => 'cartao', 'days_ago' => 9, 'shipped' => true, 'delivered' => true],
            ['number' => '10255', 'user' => $cliente, 'items' => [[$p(7), 2]], 'status' => Order::STATUS_DELIVERED, 'payment' => 'pix', 'days_ago' => 6, 'shipped' => true, 'delivered' => true],
            ['number' => '10256', 'user' => $maria, 'items' => [[$p(4), 1], [$p(1), 1]], 'status' => Order::STATUS_PAID, 'payment' => 'cartao', 'days_ago' => 2, 'shipped' => false],
            ['number' => '10257', 'user' => $cliente, 'items' => [[$p(12), 1]], 'status' => Order::STATUS_PENDING, 'payment' => 'pix', 'days_ago' => 1, 'shipped' => false],
        ];

        foreach ($historical as $h) {
            $order = $this->createOrder([
                'number' => $h['number'],
                'user' => $h['user'],
                'items' => $h['items'],
                'status' => $h['status'],
                'payment_method' => $h['payment'],
                'coupon' => null,
                'created_at' => now()->subDays($h['days_ago'])->setTime(14, rand(0, 59)),
                'ship' => ['cep' => '01310930', 'street' => 'Av. Paulista', 'number' => '1578', 'complement' => 'Apto 42', 'district' => 'Bela Vista', 'city' => 'São Paulo', 'uf' => 'SP'],
            ]);

            if ($h['shipped']) {
                $deliveredAt = now()->subDays(max(0, $h['days_ago'] - 3))->setTime(16, 20);

                $shipment = Shipment::create([
                    'order_id' => $order->id,
                    'carrier_id' => $correios->id,
                    'tracking_code' => 'SS'.(100000000 + (int) $h['number']).'BR', // código de DEMONSTRAÇÃO
                    'status' => $h['delivered'] ? Shipment::STATUS_DELIVERED : Shipment::STATUS_IN_TRANSIT,
                    'service' => 'PAC',
                    'estimated_delivery' => now()->subDays(max(0, $h['days_ago'] - 3))->toDateString(),
                    'shipped_at' => now()->subDays(max(0, $h['days_ago'] - 1)),
                    'delivered_at' => $h['delivered'] ? $deliveredAt : null,
                    'last_event_at' => $deliveredAt,
                    'raw' => ['demo' => true],
                ]);

                \App\Models\TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'status' => $h['delivered'] ? 'delivered' : 'in_transit',
                    'description' => $h['delivered'] ? 'Entrega efetuada' : 'Encomenda encaminhada pela transportadora',
                    'location' => 'Unidade de Distribuição — São Paulo/SP',
                    'occurred_at' => $deliveredAt,
                    'carrier_event_id' => 'demo-h-'.$h['number'],
                    'raw' => ['demo' => true],
                    'created_at' => $deliveredAt,
                ]);
            }

            $this->seedHistory($order, $this->historyFor($h['status'], $h['number'], $h['days_ago']));
        }

        $this->command?->info('Pedidos de demonstração: 8 pedidos (1 em trânsito com rastreio, 4 entregues, 1 pago, 1 pendente, 1 enviado).');
    }

    /**
     * Cria um pedido consistente: itens snapshot, totais, baixa de estoque e
     * movimentação — tudo como o OrderService faria.
     *
     * @param array<string, mixed> $config
     */
    private function createOrder(array $config): Order
    {
        return DB::transaction(function () use ($config): Order {
            $subtotal = 0;
            $lines = [];

            foreach ($config['items'] as [$product, $quantity]) {
                $unit = $product->effective_price_cents;
                $total = $unit * $quantity;
                $subtotal += $total;

                $lines[] = [$product, $quantity, $unit, $total];
            }

            $discount = 0;
            $couponCode = null;
            if (! empty($config['coupon'])) {
                $coupon = \App\Models\Coupon::where('code', $config['coupon'])->first();
                if ($coupon) {
                    $discount = $coupon->discountFor($subtotal);
                    $couponCode = $coupon->code;
                }
            }

            // Desconto PIX (mesma regra do servidor).
            if ($config['payment_method'] === 'pix') {
                $discount += (int) round(($subtotal - $discount) * \App\Services\OrderService::PIX_DISCOUNT_RATE);
            }

            $shipping = \App\Services\OrderService::DEFAULT_SHIPPING_CENTS;

            $user = $config['user'];

            $order = Order::create([
                'number' => $config['number'],
                'user_id' => $user->id,
                'customer_name' => $user->name,
                'customer_email' => $user->email,
                'customer_phone' => $user->phone,
                'status' => $config['status'],
                'payment_method' => $config['payment_method'],
                'coupon_code' => $couponCode,
                'subtotal_cents' => $subtotal,
                'discount_cents' => $discount,
                'shipping_cents' => $shipping,
                'total_cents' => $subtotal - $discount + $shipping,
                'ship_cep' => $config['ship']['cep'],
                'ship_street' => $config['ship']['street'],
                'ship_number' => $config['ship']['number'],
                'ship_complement' => $config['ship']['complement'],
                'ship_district' => $config['ship']['district'],
                'ship_city' => $config['ship']['city'],
                'ship_uf' => $config['ship']['uf'],
                'shipped_at' => in_array($config['status'], [Order::STATUS_SHIPPED, Order::STATUS_DELIVERED], true)
                    ? $config['created_at']->copy()->addDay()
                    : null,
                'delivered_at' => $config['status'] === Order::STATUS_DELIVERED
                    ? $config['created_at']->copy()->addDays(4)
                    : null,
                'created_at' => $config['created_at'],
                'updated_at' => $config['created_at'],
            ]);

            foreach ($lines as [$product, $quantity, $unit, $total]) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'title' => $product->title,
                    'image_path' => $product->image_path,
                    'unit_price_cents' => $unit,
                    'quantity' => $quantity,
                    'total_cents' => $total,
                    'created_at' => $config['created_at'],
                    'updated_at' => $config['created_at'],
                ]);

                // Baixa de estoque coerente + movimentação.
                $previous = $product->stock;
                $product->forceFill(['stock' => max(0, $previous - $quantity)])->save();

                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => StockMovement::TYPE_OUT,
                    'quantity' => -$quantity,
                    'previous_stock' => $previous,
                    'new_stock' => $product->stock,
                    'reason' => "Pedido {$order->number} (demo)",
                    'user_id' => $user->id,
                    'created_at' => $config['created_at'],
                ]);
            }

            return $order;
        });
    }

    /**
     * @param array<int, array{0: ?string, 1: string, 2: string, 3: \Carbon\CarbonInterface}> $steps
     */
    private function seedHistory(Order $order, array $steps): void
    {
        foreach ($steps as [$from, $to, $note, $at]) {
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'user_id' => null,
                'created_at' => $at,
            ]);
        }
    }

    /** @return array<int, array{0: ?string, 1: string, 2: string, 3: \Carbon\CarbonInterface}> */
    private function historyFor(string $status, string $number, int $daysAgo): array
    {
        $base = now()->subDays($daysAgo)->setTime(14, 10);
        $steps = [[null, Order::STATUS_PENDING, 'Pedido recebido pela loja.', $base]];
        $cursor = $base->copy()->addMinutes(15);

        $sequence = match ($status) {
            Order::STATUS_DELIVERED => [Order::STATUS_PAID, Order::STATUS_PREPARED, Order::STATUS_SHIPPED, Order::STATUS_DELIVERED],
            Order::STATUS_SHIPPED => [Order::STATUS_PAID, Order::STATUS_PREPARED, Order::STATUS_SHIPPED],
            Order::STATUS_PREPARED => [Order::STATUS_PAID, Order::STATUS_PREPARED],
            Order::STATUS_PAID => [Order::STATUS_PAID],
            default => [],
        };

        $labels = [
            Order::STATUS_PAID => 'Pagamento aprovado.',
            Order::STATUS_PREPARED => 'Pedido embalado e pronto para envio.',
            Order::STATUS_SHIPPED => "Envio registrado (Correios · PAC).",
            Order::STATUS_DELIVERED => 'Entrega confirmada.',
        ];

        foreach ($sequence as $to) {
            $from = $steps[count($steps) - 1][1];
            $steps[] = [$from, $to, $labels[$to], $cursor];
            $cursor = $cursor->copy()->addHours(20);
        }

        return $steps;
    }
}
