<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pedido serializado — casa com a interface `Order` do Angular
 * (number, createdAt, items, totalCents, paymentMethod) e adiciona
 * status, cupom e dados de rastreamento para a página de acompanhamento.
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var \App\Models\Order $this */

        return [
            'number' => $this->number,
            'createdAt' => $this->created_at->toIso8601String(),
            'status' => $this->status,
            'statusLabel' => $this->status_label,
            'paymentMethod' => $this->payment_method,
            'subtotalCents' => $this->subtotal_cents,
            'discountCents' => $this->discount_cents,
            'shippingCents' => $this->shipping_cents,
            'totalCents' => $this->total_cents,
            'couponCode' => $this->coupon_code,
            'customerName' => $this->customer_name,
            'shippingAddress' => $this->shipping_address,
            'userId' => $this->user_id,
            'userName' => $this->user?->name,
            'items' => $this->items->map(fn ($item) => [
                'id' => $item->product_id ?? $item->id,
                'title' => $item->title,
                'img' => $item->image_path,
                'priceInCents' => $item->unit_price_cents,
                'quantity' => $item->quantity,
                'totalCents' => $item->total_cents,
            ])->all(),
            'tracking' => $this->when($this->relationLoaded('shipment') && $this->shipment, fn () => TrackingResource::make($this->shipment->loadMissing('carrier', 'events'))),
        ];
    }
}
