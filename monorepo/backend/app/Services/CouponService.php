<?php

namespace App\Services;

use App\Models\Coupon;
use Illuminate\Validation\ValidationException;

/**
 * Validação e aplicação de cupons de desconto.
 *
 * Toda a regra (janela de validade, valor mínimo, limite de uso, status)
 * é verificada aqui — o frontend apenas INFORMA o código.
 */
class CouponService
{
    /**
     * Localiza um cupom utilizável para o subtotal informado.
     *
     * @param  string  $code  código como digitado pelo cliente.
     * @param  int  $subtotalCents  subtotal (centavos) do carrinho.
     * @return Coupon cupom válido e pronto para aplicar.
     *
     * @throws ValidationException com o motivo quando o cupom não serve.
     */
    public function findUsable(string $code, int $subtotalCents): Coupon
    {
        $coupon = Coupon::query()
            ->where('code', strtoupper(trim($code)))
            ->first();

        if (! $coupon || ! $coupon->is_active) {
            throw ValidationException::withMessages([
                'couponCode' => 'Cupom inválido.',
            ]);
        }

        $now = now();

        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            throw ValidationException::withMessages([
                'couponCode' => 'Este cupom ainda não está válido.',
            ]);
        }

        if ($coupon->ends_at && $coupon->ends_at->isPast()) {
            throw ValidationException::withMessages([
                'couponCode' => 'Este cupom expirou.',
            ]);
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw ValidationException::withMessages([
                'couponCode' => 'Este cupom esgotou o limite de utilizações.',
            ]);
        }

        if ($coupon->min_subtotal_cents !== null && $subtotalCents < $coupon->min_subtotal_cents) {
            $min = \App\Support\Money::format($coupon->min_subtotal_cents);

            throw ValidationException::withMessages([
                'couponCode' => "Este cupom exige compra mínima de {$min}.",
            ]);
        }

        return $coupon;
    }

    /**
     * Calcula o desconto de um cupom já validado.
     */
    public function discountFor(Coupon $coupon, int $subtotalCents): int
    {
        return $coupon->discountFor($subtotalCents);
    }
}
