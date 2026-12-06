<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Configuração da loja (chave/valor com grupo) — identidade visual,
 * dados comerciais, entrega, pagamento e e-mail.
 */
class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
    ];

    /** Cache curto (60s) para leitura em requisições públicas. */
    public const CACHE_KEY = 'settings.all';

    /**
     * Todas as configurações como mapa chave → valor (com cache).
     *
     * @return array<string, string|null>
     */
    public static function allAsArray(): array
    {
        return Cache::remember(self::CACHE_KEY, 60, function () {
            /** @var array<string, string|null> */
            return static::query()->pluck('value', 'key')->all();
        });
    }

    /** Valor de uma chave (ou default). */
    public static function get(string $key, ?string $default = null): ?string
    {
        return static::allAsArray()[$key] ?? $default;
    }

    /** Grava uma chave (e limpa o cache). */
    public static function set(string $key, ?string $value, string $group = 'general'): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group],
        );

        Cache::forget(self::CACHE_KEY);
    }
}
