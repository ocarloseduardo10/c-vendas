<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Endereço de entrega do cliente.
 */
class Address extends Model
{
    protected $fillable = [
        'user_id',
        'recipient',
        'phone',
        'cep',
        'street',
        'number',
        'complement',
        'district',
        'city',
        'uf',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Endereço completo em uma linha ("Rua X, 10 - Bairro, Cidade/UF, 00000-000"). */
    public function getOneLineAttribute(): string
    {
        return collect([
            trim("{$this->street}, {$this->number}").($this->complement ? " — {$this->complement}" : ''),
            $this->district,
            "{$this->city}/{$this->uf}",
            $this->cep,
        ])->filter()->implode(' · ');
    }
}
