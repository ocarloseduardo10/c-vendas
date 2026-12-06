<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Pedido da loja.
 *
 * REGRA DE OURO: os valores (subtotal/discount/shipping/total) são
 * SEMPRE calculados no servidor a partir dos preços do catálogo no
 * momento da compra — nenhum valor enviado pelo frontend é confiado.
 * Dados de cartão de crédito JAMAIS são armazenados: apenas o método.
 */
class Order extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_PREPARED = 'prepared';

    public const STATUS_SHIPPED = 'shipped';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELED = 'canceled';

    public const STATUS_REFUNDED = 'refunded';

    /** Todos os status possíveis (chave → rótulo em pt-BR). */
    public const STATUSES = [
        self::STATUS_PENDING => 'Aguardando pagamento',
        self::STATUS_PAID => 'Pagamento aprovado',
        self::STATUS_PREPARED => 'Preparado',
        self::STATUS_SHIPPED => 'Enviado',
        self::STATUS_DELIVERED => 'Entregue',
        self::STATUS_CANCELED => 'Cancelado',
        self::STATUS_REFUNDED => 'Reembolsado',
    ];

    /** Transições permitidas (grafo de status auditável). */
    public const TRANSITIONS = [
        self::STATUS_PENDING => [self::STATUS_PAID, self::STATUS_CANCELED],
        self::STATUS_PAID => [self::STATUS_PREPARED, self::STATUS_CANCELED, self::STATUS_REFUNDED],
        self::STATUS_PREPARED => [self::STATUS_SHIPPED, self::STATUS_CANCELED, self::STATUS_REFUNDED],
        self::STATUS_SHIPPED => [self::STATUS_DELIVERED, self::STATUS_REFUNDED],
        self::STATUS_DELIVERED => [self::STATUS_REFUNDED],
        self::STATUS_CANCELED => [],
        self::STATUS_REFUNDED => [],
    ];

    protected $fillable = [
        'number',
        'user_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'status',
        'payment_method',
        'coupon_code',
        'subtotal_cents',
        'discount_cents',
        'shipping_cents',
        'total_cents',
        'ship_cep',
        'ship_street',
        'ship_number',
        'ship_complement',
        'ship_district',
        'ship_city',
        'ship_uf',
        'customer_notes',
        'admin_notes',
        'shipped_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_cents' => 'integer',
            'discount_cents' => 'integer',
            'shipping_cents' => 'integer',
            'total_cents' => 'integer',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /* ----------------------------- Relações ----------------------------- */

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<OrderStatusHistory, $this> */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('created_at');
    }

    /** @return HasOne<Shipment, $this> */
    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    /* ---------------------------- Utilidades ---------------------------- */

    /** Pode transitar para o status informado? */
    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    /** Rótulo em português do status atual. */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Pedidos pagos (entram nas métricas de faturamento). */
    public function scopeRevenue(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PAID, self::STATUS_PREPARED, self::STATUS_SHIPPED, self::STATUS_DELIVERED]);
    }

    /** Endereço de entrega em uma linha. */
    public function getShippingAddressAttribute(): string
    {
        return collect([
            trim("{$this->ship_street}, {$this->ship_number}").($this->ship_complement ? " — {$this->ship_complement}" : ''),
            $this->ship_district,
            "{$this->ship_city}/{$this->ship_uf}",
            $this->ship_cep,
        ])->filter()->implode(' · ');
    }
}
