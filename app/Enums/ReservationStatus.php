<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Pendiente = 'pendiente';
    case Confirmada = 'confirmada';
    case Cancelada = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Confirmada => 'Confirmada',
            self::Cancelada => 'Cancelada',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pendiente => 'bg-queso-300/40 text-amber-900',
            self::Confirmada => 'bg-albahaca-100 text-albahaca-800',
            self::Cancelada => 'bg-horno-100 text-horno-500',
        };
    }
}
