<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Cocinero = 'cocinero';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Cocinero => 'Cocina',
        };
    }

    /** Ruta a la que se envía al usuario después de iniciar sesión. */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.orders.index',
            self::Cocinero => 'kitchen.board',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $r) => $r->value, self::cases());
    }
}
