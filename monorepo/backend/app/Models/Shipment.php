<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Envio de um pedido (uma encomenda por pedido) + rastreamento.
 */
class Shipment extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_LABEL_CREATED = 'label_created';

    public const STATUS_IN_TRANSIT = 'in_transit';

    public const STATUS_OUT_FOR_DELIVERY = 'out_for_delivery';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_EXCEPTION = 'exception';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELED = 'canceled';

    /** Status possíveis (chave → rótulo pt-BR). */
    public const STATUSES = [
        self::STATUS_PENDING => 'Aguardando envio',
        self::STATUS_LABEL_CREATED => 'Etiqueta gerada',
        self::STATUS_IN_TRANSIT => 'Em trânsito',
        self::STATUS_OUT_FOR_DELIVERY => 'Saiu para entrega',
        self::STATUS_DELIVERED => 'Entregue',
        self::STATUS_EXCEPTION => 'Ocorrência',
        self::STATUS_FAILED => 'Falha na entrega',
        self::STATUS_CANCELED => 'Cancelado',
    ];

    /**
     * Etapas canônicas da linha do tempo de rastreamento (mesma ordem da UI
     * da loja Angular: confirmado → preparado → em trânsito → entrega → entregue).
     */
    public const TIMELINE_STEPS = [
        'confirmed' => ['label' => 'Pedido confirmado', 'shipmentStatuses' => [self::STATUS_PENDING]],
        'prepared' => ['label' => 'Pedido preparado', 'shipmentStatuses' => [self::STATUS_LABEL_CREATED]],
        'in_transit' => ['label' => 'Objeto em trânsito', 'shipmentStatuses' => [self::STATUS_IN_TRANSIT]],
        'out_for_delivery' => ['label' => 'Saiu para entrega', 'shipmentStatuses' => [self::STATUS_OUT_FOR_DELIVERY]],
        'delivered' => ['label' => 'Entregue', 'shipmentStatuses' => [self::STATUS_DELIVERED]],
    ];

    protected $fillable = [
        'order_id',
        'carrier_id',
        'tracking_code',
        'status',
        'service',
        'label_path',
        'estimated_delivery',
        'shipped_at',
        'delivered_at',
        'last_event_at',
        'delay_notified_at',
        'raw',
    ];

    protected function casts(): array
    {
        return [
            'estimated_delivery' => 'date',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'last_event_at' => 'datetime',
            'delay_notified_at' => 'datetime',
            'raw' => 'array',
        ];
    }

    /* ----------------------------- Relações ----------------------------- */

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Carrier, $this> */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    /** @return HasMany<TrackingEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderByDesc('occurred_at');
    }

    /* ---------------------------- Utilidades ---------------------------- */

    /** Rótulo do status atual. */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Envio ATRASADO: em rota, sem entrega e com previsão vencida. */
    public function getIsDelayedAttribute(): bool
    {
        if ($this->status === self::STATUS_DELIVERED || $this->status === self::STATUS_CANCELED) {
            return false;
        }

        if (! $this->estimated_delivery) {
            return false;
        }

        // Tolerância de 1 dia corrido após a previsão.
        return $this->estimated_delivery->endOfDay()->isPast();
    }

    /** Escopo: envios atrasados (para alertas e filtro do painel). */
    public function scopeDelayed(Builder $query): Builder
    {
        return $query
            ->whereNotIn('status', [self::STATUS_DELIVERED, self::STATUS_CANCELED])
            ->whereNotNull('estimated_delivery')
            ->whereDate('estimated_delivery', '<', now()->startOfDay());
    }

    /* ------------------------ Linha do tempo (UI) ------------------------ */

    /**
     * Ordinal da etapa atual na linha do tempo (0 = confirmado ... 4 = entregue).
     * Pedidos ainda SEM envio ficam na etapa 0 (aguardando preparo);
     * status de exceção mantêm a última etapa conhecida.
     */
    public function currentStepOrder(): int
    {
        $order = array_keys(self::TIMELINE_STEPS);

        foreach ($order as $i => $key) {
            if (in_array($this->status, self::TIMELINE_STEPS[$key]['shipmentStatuses'], true)) {
                return $i;
            }
        }

        // Exceção/falha: mantém a última etapa "saudável" alcançada.
        return match ($this->status) {
            self::STATUS_EXCEPTION, self::STATUS_FAILED, self::STATUS_CANCELED => 2,
            default => 0,
        };
    }

    /**
     * Frase de apoio da etapa (subtítulo da linha do tempo).
     * Usa a ÚLTIMA movimentação real recebida da transportadora — quando
     * não existe, informa "Aguardando atualização" (nunca inventa evento).
     */
    public function stepDescription(string $stepKey): string
    {
        $latest = $this->events()->latest('occurred_at')->first();

        if (! $latest) {
            return 'Aguardando atualização';
        }

        return $latest->occurred_at?->isoFormat('DD/MM/YYYY HH:mm').': '.$latest->description;
    }

    /** Frase principal da página de rastreamento. */
    public function headline(): string
    {
        if ($this->is_delayed) {
            return 'Encomenda atrasada — acompanhamento em andamento';
        }

        return match ($this->status) {
            self::STATUS_DELIVERED => 'Encomenda entregue',
            self::STATUS_OUT_FOR_DELIVERY => 'Saiu para entrega',
            self::STATUS_IN_TRANSIT => 'Seu pedido está a caminho!',
            self::STATUS_LABEL_CREATED => 'Pedido preparado para envio',
            self::STATUS_EXCEPTION => 'Ocorreu um problema na entrega',
            self::STATUS_FAILED => 'Falha na tentativa de entrega',
            self::STATUS_CANCELED => 'Envio cancelado',
            default => 'Aguardando envio pela loja',
        };
    }
}
