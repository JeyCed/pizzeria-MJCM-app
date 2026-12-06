<?php

namespace App\Enums;

/** De dónde llegó la orden: capturada en mostrador o pedida desde la página pública. */
enum OrderSource: string
{
    case Mostrador = 'mostrador';
    case Web = 'web';

    public function label(): string
    {
        return match ($this) {
            self::Mostrador => 'Mostrador',
            self::Web => 'Web',
        };
    }
}
