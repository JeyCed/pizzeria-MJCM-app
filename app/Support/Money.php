<?php

namespace App\Support;

/**
 * Utilidades de dinero. Todo cálculo se hace en CENTAVOS enteros para evitar errores
 * de redondeo de los decimales flotantes (0.1 + 0.2 != 0.3). En la base de datos se
 * guarda como decimal(10,2), que es más cómodo de leer en DBeaver.
 */
final class Money
{
    /** "129.50" | 129.5 | 129 → 12950 */
    public static function toCents(string|int|float|null $value): int
    {
        return (int) round(((float) $value) * 100);
    }

    /** 12950 → "129.50" (texto listo para guardar en una columna decimal). */
    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /** "129.5" → "$129.50" (para mostrar en pantalla). */
    public static function format(string|int|float|null $amount, string $symbol = '$'): string
    {
        return $symbol.number_format((float) $amount, 2, '.', ',');
    }
}
