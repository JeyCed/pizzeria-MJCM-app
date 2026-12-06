<?php

namespace App\Enums;

/**
 * Ciclo de vida de una orden:
 *   pendiente → en_preparacion → terminada → entregada
 *
 * Quién puede avanzar cada paso (RF-10):
 *   - pendiente → en_preparacion : cocinero
 *   - en_preparacion → terminada : cocinero
 *   - terminada → entregada      : administrador o cocinero
 */
enum OrderStatus: string
{
    case Pendiente = 'pendiente';
    case EnPreparacion = 'en_preparacion';
    case Terminada = 'terminada';
    case Entregada = 'entregada';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::EnPreparacion => 'En preparación',
            self::Terminada => 'Lista para entregar',
            self::Entregada => 'Entregada',
        };
    }

    /** Estado desde el que se llega a este (null si es el inicial). */
    public function previous(): ?self
    {
        return match ($this) {
            self::Pendiente => null,
            self::EnPreparacion => self::Pendiente,
            self::Terminada => self::EnPreparacion,
            self::Entregada => self::Terminada,
        };
    }

    /** Siguiente estado del flujo (null si ya es el final). */
    public function next(): ?self
    {
        return match ($this) {
            self::Pendiente => self::EnPreparacion,
            self::EnPreparacion => self::Terminada,
            self::Terminada => self::Entregada,
            self::Entregada => null,
        };
    }

    /** Texto del botón que lleva la orden al siguiente estado. */
    public function actionLabel(): ?string
    {
        return match ($this) {
            self::Pendiente => 'Empezar a preparar',
            self::EnPreparacion => 'Marcar como lista',
            self::Terminada => 'Entregar',
            self::Entregada => null,
        };
    }

    /** Roles autorizados para mover una orden HACIA este estado. */
    public function rolesAllowedToEnter(): array
    {
        return match ($this) {
            self::Pendiente => [],
            self::EnPreparacion, self::Terminada => [Role::Cocinero->value],
            self::Entregada => [Role::Admin->value, Role::Cocinero->value],
        };
    }

    public function isActive(): bool
    {
        return $this !== self::Entregada;
    }

    /** @return list<string> */
    public static function activeValues(): array
    {
        return [self::Pendiente->value, self::EnPreparacion->value, self::Terminada->value];
    }

    /** Clases de Tailwind para la etiqueta de color. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pendiente => 'bg-queso-300/40 text-amber-900 ring-1 ring-inset ring-queso-400/60',
            self::EnPreparacion => 'bg-tomate-100 text-tomate-800 ring-1 ring-inset ring-tomate-200',
            self::Terminada => 'bg-albahaca-100 text-albahaca-800 ring-1 ring-inset ring-albahaca-200',
            self::Entregada => 'bg-horno-100 text-horno-600 ring-1 ring-inset ring-horno-200',
        };
    }
}
