<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\OrderResource;
use App\Http\Requests\V1\StoreOrderRequest;
use App\Models\Order;
use App\Services\CouponService;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Pedidos da loja Angular (autenticado via token Sanctum).
 *
 * O cliente só enxerga os PRÓPRIOS pedidos — nunca os de outras contas.
 */
class OrderController extends Controller
{
    /** Histórico do cliente autenticado (mais recente primeiro). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->with(['items', 'user', 'shipment.carrier', 'shipment.events'])
            ->latest()
            ->paginate(min(50, max(1, $request->integer('per_page', 20))))
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    /**
     * Cria um pedido. O total é SEMPRE recalculado no servidor
     * (ver OrderService) — valores do frontend são ignorados.
     */
    public function store(StoreOrderRequest $request, OrderService $service): OrderResource
    {
        $order = $service->create($request->user(), $request->validated())
            ->load(['items', 'user', 'shipment.carrier', 'shipment.events']);

        return OrderResource::make($order);
    }

    /** Detalhe de um pedido do próprio cliente. */
    public function show(Request $request, string $number): OrderResource
    {
        $order = Order::query()
            ->where('number', $number)
            ->where('user_id', $request->user()->id)
            ->with(['items', 'user', 'shipment.carrier', 'shipment.events'])
            ->firstOrFail();

        return OrderResource::make($order);
    }

    /**
     * Valida um cupom ANTES do checkout (preview de desconto).
     */
    public function validateCoupon(Request $request, CouponService $coupons): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'subtotalCents' => ['required', 'integer', 'min:0'],
        ]);

        $coupon = $coupons->findUsable($validated['code'], (int) $validated['subtotalCents']);
        $discount = $coupons->discountFor($coupon, (int) $validated['subtotalCents']);

        return response()->json([
            'valid' => true,
            'code' => $coupon->code,
            'type' => $coupon->type,
            'discountCents' => $discount,
        ]);
    }
}
