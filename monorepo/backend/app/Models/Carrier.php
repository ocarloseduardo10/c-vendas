<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Transportadora registrada na plataforma.
 *
 * O segredo de webhook é EXCLUSIVO de cada transportadora e usado para
 * validar a assinatura HMAC-SHA256 dos eventos recebidos — nunca sai do backend.
 */
class Carrier extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'is_active',
        'supports_tracking',
        'webhook_secret',
        'config',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'supports_tracking' => 'boolean',
            'config' => 'array',
        ];
    }

    /** @return HasMany<Shipment, $this> */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    /** Driver logístico associado (correios, melhor_envio, karrio, manual). */
    public function getDriverAttribute(): string
    {
        return data_get($this->config, 'driver', 'manual');
    }
}
