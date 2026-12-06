<?php

namespace App\Support;

/**
 * Formatação monetária independente da extensão intl.
 *
 * Toda exibição de valores do painel e da API usa CENTAVOS (inteiros) —
 * nunca floats — e é formatada por aqui, garantindo "R$ 1.234,56"
 * independentemente do locale disponível no servidor.
 */
final class Money
{
    /** Converte reais (float/string) para centavos (inteiro). Ex.: 89.9 → 8990. */
    public static function toCents(int|float|string $reais): int
    {
        return (int) round(((float) $reais) * 100);
    }

    /** Formata centavos como "R$ 1.234,56". */
    public static function format(int $cents, string $symbol = 'R$ '): string
    {
        $sign = $cents < 0 ? '-' : '';
        $cents = abs($cents);

        return $sign.$symbol.number_format($cents / 100, 2, ',', '.');
    }

    /** Formata centavos SEM o símbolo: "1.234,56". */
    public static function formatBare(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.');
    }
}
