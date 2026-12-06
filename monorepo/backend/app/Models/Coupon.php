<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Cupom de desconto.
 *
 * type = 'percent' → value é a porcentagem (1–100).
 * type = 'fixed'   → value é o desconto em CENTAVOS.
 */
class Coupon extends Model
{
    protected $fillable = [
        'code',
        'type',
        'value',
        'min_subtotal_cents',
        'starts_at',
        'ends_at',
        'usage_limit',
        'used_count',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'min_subtotal_cents' => 'integer',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /** Escopo: cupons válidos agora (ativo + janela de datas + limite). */
    public function scopeUsable(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->where(fn ($q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'));
    }

    /**
     * Calcula o desconto sobre um subtotal em centavos.
     */
    public function discountFor(int $subtotalCents): int
    {
        $discount = $this->type === 'percent'
            ? intdiv($subtotalCents * $this->value, 100)
            : $this->value;

        // Nunca desconta mais do que o subtotal.
        return min($discount, $subtotalCents);
    }
}
