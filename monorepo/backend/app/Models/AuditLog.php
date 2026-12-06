<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de auditoria de uma ação sensível (quem, o quê, quando, de onde).
 */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'action',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'ip',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Rótulo amigável da ação (traduz a chave "product.price_updated" → texto). */
    public function getActionLabelAttribute(): string
    {
        return match ($this->action) {
            'product.created' => 'Produto criado',
            'product.updated' => 'Produto atualizado',
            'product.price_changed' => 'Preço de produto alterado',
            'product.stock_changed' => 'Estoque alterado',
            'order.created' => 'Pedido criado',
            'order.status_changed' => 'Status de pedido alterado',
            'coupon.created' => 'Cupom criado',
            'coupon.updated' => 'Cupom atualizado',
            'settings.updated' => 'Configurações da loja alteradas',
            'shipment.created' => 'Envio criado',
            'shipment.status_changed' => 'Status de envio alterado',
            'stock.manual_movement' => 'Movimentação manual de estoque',
            default => $this->action,
        };
    }
}
