<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    public function test_flow_is_linear(): void
    {
        $this->assertSame(OrderStatus::EnPreparacion, OrderStatus::Pendiente->next());
        $this->assertSame(OrderStatus::Terminada, OrderStatus::EnPreparacion->next());
        $this->assertSame(OrderStatus::Entregada, OrderStatus::Terminada->next());
        $this->assertNull(OrderStatus::Entregada->next());
        $this->assertNull(OrderStatus::Pendiente->previous());
    }

    public function test_next_and_previous_are_inverse(): void
    {
        foreach ([OrderStatus::Pendiente, OrderStatus::EnPreparacion, OrderStatus::Terminada] as $status) {
            $this->assertSame($status, $status->next()->previous());
        }
    }

    public function test_who_can_enter_each_status(): void
    {
        $this->assertSame([], OrderStatus::Pendiente->rolesAllowedToEnter());
        $this->assertSame(['cocinero'], OrderStatus::EnPreparacion->rolesAllowedToEnter());
        $this->assertSame(['cocinero'], OrderStatus::Terminada->rolesAllowedToEnter());
        $this->assertEqualsCanonicalizing(['admin', 'cocinero'], OrderStatus::Entregada->rolesAllowedToEnter());
    }

    public function test_active_statuses_exclude_delivered(): void
    {
        $this->assertSame(['pendiente', 'en_preparacion', 'terminada'], OrderStatus::activeValues());
        $this->assertFalse(OrderStatus::Entregada->isActive());
        $this->assertTrue(OrderStatus::Terminada->isActive());
    }

    public function test_every_status_has_label_and_badge(): void
    {
        foreach (OrderStatus::cases() as $status) {
            $this->assertNotSame('', $status->label());
            $this->assertNotSame('', $status->badgeClasses());
        }
    }
}
