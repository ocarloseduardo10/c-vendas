<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Criação de pedidos — TODA a lógica financeira vive aqui, no servidor.
 *
 * GARANTIAS DE SEGURANÇA:
 *  - O total enviado pelo frontend NUNCA é lido: preços vêm do banco;
 *  - Estoque é validado e debitado DENTRO de uma transação com lock
 *    (SELECT ... FOR UPDATE), evitando venda dupla por concorrência;
 *  - O desconto do cupom é recalculado no servidor (CouponService);
 *  - O desconto PIX (5%) é aplicado pelo servidor, nunca pelo cliente;
 *  - Se QUALQUER item estiver sem estoque, o pedido inteiro é rejeitado
 *    (rollback) — mesmo comportamento do OrderService do Angular;
 *  - Nenhum dado de cartão de crédito é recebido ou armazenado.
 */
class OrderService
{
    /** Desconto para pagamento via PIX (mesma regra da loja Angular: 5%). */
    public const PIX_DISCOUNT_RATE = 0.05;

    /** Frete padrão da demonstração (R$ 24,90) — em produção vem da cotação. */
    public const DEFAULT_SHIPPING_CENTS = 2490;

    /**
     * Cria um pedido a partir dos dados validados da loja Angular.
     *
     * @param  array{items: array<array{id: int, quantity: int}>, paymentMethod: string, couponCode?: string, ship?: array<string, ?string>, customerNotes?: string}  $data
     */
    public function create(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            // 1. Agrega quantidades do MESMO produto (duas linhas do mesmo
            //    produto são somadas antes de validar estoque).
            $quantities = [];
            foreach ($data['items'] as $item) {
                $id = (int) $item['id'];
                $quantities[$id] = ($quantities[$id] ?? 0) + (int) $item['quantity'];
            }

            // 2. Busca os produtos PUBLICADOS com lock de linha.
            //    Isso impede "vender" produto desativado ou não publicado.
            $products = Product::published()
                ->whereIn('id', array_keys($quantities))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // 3. Valida existência e estoque de TODOS os itens ANTES de debitar.
            $lines = [];
            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => "Produto #{$productId} não está mais disponível na loja.",
                    ]);
                }

                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Estoque insuficiente de \"{$product->title}\" (disponível: {$product->stock}).",
                    ]);
                }

                // Preço SEMPRE do catálogo (preço vigente = promocional se houver).
                $unitPrice = $product->effective_price_cents;
                $lines[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unitPrice' => $unitPrice,
                    'total' => $unitPrice * $quantity,
                ];
            }

            // 4. Calcula o subtotal PELO SERVIDOR.
            $subtotal = array_sum(array_column($lines, 'total'));

            // 5. Cupom: validação e desconto calculados no servidor.
            $discount = 0;
            $couponCode = strtoupper(trim((string) ($data['couponCode'] ?? '')));
            $coupon = null;
            if ($couponCode !== '') {
                $couponService = app(CouponService::class);
                $coupon = $couponService->findUsable($couponCode, $subtotal);
                $discount = $couponService->discountFor($coupon, $subtotal);
                $couponCode = $coupon->code;
            }

            // 6. Frete + desconto PIX (regra do servidor).
            $shipping = self::DEFAULT_SHIPPING_CENTS;
            $paymentMethod = (string) $data['paymentMethod'];
            if ($paymentMethod === 'pix') {
                $discount += (int) round(($subtotal - $discount) * self::PIX_DISCOUNT_RATE);
            }
            $total = max(0, $subtotal - $discount + $shipping);

            // 7. Cria o pedido com número sequencial estável.
            $order = Order::create([
                'number' => $this->nextOrderNumber(),
                'user_id' => $user->id,
                'customer_name' => $user->name,
                'customer_email' => $user->email,
                'customer_phone' => $user->phone,
                'status' => Order::STATUS_PENDING,
                'payment_method' => $paymentMethod,
                'coupon_code' => $couponCode ?: null,
                'subtotal_cents' => $subtotal,
                'discount_cents' => $discount,
                'shipping_cents' => $shipping,
                'total_cents' => $total,
                'ship_cep' => $this->cleanCep($data['ship']['cep'] ?? null),
                'ship_street' => $data['ship']['street'] ?? null,
                'ship_number' => $data['ship']['number'] ?? null,
                'ship_complement' => $data['ship']['complement'] ?? null,
                'ship_district' => $data['ship']['district'] ?? null,
                'ship_city' => $data['ship']['city'] ?? null,
                'ship_uf' => strtoupper((string) ($data['ship']['uf'] ?? '')),
                'customer_notes' => $data['customerNotes'] ?? null,
            ]);

            // 8. Itens (snapshot) + baixa de estoque + movimentação.
            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'title' => $product->title,
                    'image_path' => $product->image_path,
                    'unit_price_cents' => $line['unitPrice'],
                    'quantity' => $line['quantity'],
                    'total_cents' => $line['total'],
                ]);

                $previousStock = $product->stock;
                $product->forceFill(['stock' => $previousStock - $line['quantity']])->save();

                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => StockMovement::TYPE_OUT,
                    'quantity' => -$line['quantity'],
                    'previous_stock' => $previousStock,
                    'new_stock' => $product->stock,
                    'reason' => "Pedido {$order->number}",
                    'user_id' => $user->id,
                ]);
            }

            // 9. Consome o cupom.
            if ($coupon) {
                $coupon->increment('used_count');
            }

            // 10. Histórico inicial + auditoria.
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => Order::STATUS_PENDING,
                'note' => 'Pedido recebido pela loja.',
                'user_id' => $user->id,
            ]);

            Audit::log('order.created', $order, null, ['total_cents' => $total, 'items' => count($lines)]);

            return $order->load(['items', 'statusHistory', 'user']);
        });
    }

    /**
     * Número de pedido no formato da loja (ex.: "10259") — sequencial,
     * começando em 10250 para casar com o padrão do pedido de exemplo (#10258).
     */
    private function nextOrderNumber(): string
    {
        // Maior número REAL já usado (não o id — seeders usam números altos
        // como 10258, o que causava colisão de UNIQUE com id baixo).
        $max = (int) Order::max('number');

        return (string) max(10250, $max + 1);
    }

    /** Remove a máscara do CEP (00000-000 → 00000000). */
    private function cleanCep(?string $cep): ?string
    {
        return $cep ? preg_replace('/\D/', '', $cep) : null;
    }
}
