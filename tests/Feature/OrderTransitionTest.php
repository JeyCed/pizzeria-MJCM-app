<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPizzeria;
use Tests\TestCase;

class OrderTransitionTest extends TestCase
{
    use CreatesPizzeria, RefreshDatabase;

    private function newOrder()
    {
        ['small' => $small] = $this->margherita();

        return $this->placeOrder($this->admin(), [$this->line($small)]);
    }

    public function test_cook_moves_an_order_through_the_whole_flow(): void
    {
        $cook = $this->cook();
        $order = $this->newOrder();

        $this->actingAs($cook)->post(route('orders.status', $order), ['status' => 'en_preparacion'])->assertSessionHas('ok');
        $this->assertSame(OrderStatus::EnPreparacion, $order->refresh()->status);
        $this->assertNotNull($order->started_at);

        $this->actingAs($cook)->post(route('orders.status', $order), ['status' => 'terminada']);
        $this->assertSame(OrderStatus::Terminada, $order->refresh()->status);
        $this->assertNotNull($order->finished_at);

        $this->actingAs($cook)->post(route('orders.status', $order), ['status' => 'entregada']);
        $this->assertSame(OrderStatus::Entregada, $order->refresh()->status);
        $this->assertNotNull($order->delivered_at);
    }

    public function test_steps_cannot_be_skipped(): void
    {
        $order = $this->newOrder();
        $cook = $this->actingAs($this->cook());

        $cook->post(route('orders.status', $order), ['status' => 'terminada'])->assertSessionHas('error');
        $cook->post(route('orders.status', $order), ['status' => 'entregada'])->assertSessionHas('error');

        $this->assertSame(OrderStatus::Pendiente, $order->refresh()->status);
    }

    public function test_orders_cannot_go_backwards_or_back_to_pending(): void
    {
        $order = $this->setStatus($this->newOrder(), 'terminada');

        $this->actingAs($this->cook())->post(route('orders.status', $order), ['status' => 'en_preparacion'])
            ->assertSessionHas('error');
        $this->actingAs($this->cook())->post(route('orders.status', $order), ['status' => 'pendiente'])
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::Terminada, $order->refresh()->status);
    }

    public function test_delivered_orders_are_final(): void
    {
        $order = $this->setStatus($this->newOrder(), 'entregada');

        $this->actingAs($this->admin())->post(route('orders.status', $order), ['status' => 'entregada'])
            ->assertSessionHas('error');
        $this->assertSame(OrderStatus::Entregada, $order->refresh()->status);
    }

    public function test_admin_cannot_prepare_orders(): void
    {
        $order = $this->newOrder();
        $admin = $this->actingAs($this->admin());

        $admin->post(route('orders.status', $order), ['status' => 'en_preparacion'])->assertSessionHas('error');
        $this->assertSame(OrderStatus::Pendiente, $order->refresh()->status);

        $order = $this->setStatus($order, 'en_preparacion');
        $admin->post(route('orders.status', $order), ['status' => 'terminada'])->assertSessionHas('error');
        $this->assertSame(OrderStatus::EnPreparacion, $order->refresh()->status);
    }

    public function test_admin_can_deliver_a_finished_order(): void
    {
        $order = $this->setStatus($this->newOrder(), 'terminada');

        $this->actingAs($this->admin())->post(route('orders.status', $order), ['status' => 'entregada'])
            ->assertSessionHas('ok');

        $this->assertSame(OrderStatus::Entregada, $order->refresh()->status);
    }

    public function test_admin_cannot_deliver_an_order_still_in_the_kitchen(): void
    {
        $order = $this->setStatus($this->newOrder(), 'en_preparacion');

        $this->actingAs($this->admin())->post(route('orders.status', $order), ['status' => 'entregada'])
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::EnPreparacion, $order->refresh()->status);
    }

    public function test_a_second_click_on_the_same_step_is_rejected(): void
    {
        $order = $this->newOrder();
        $cook = $this->actingAs($this->cook());

        $cook->post(route('orders.status', $order), ['status' => 'en_preparacion'])->assertSessionHas('ok');
        $cook->post(route('orders.status', $order), ['status' => 'en_preparacion'])->assertSessionHas('error');

        $this->assertSame(OrderStatus::EnPreparacion, $order->refresh()->status);
    }

    public function test_invalid_status_value_is_a_validation_error(): void
    {
        $order = $this->newOrder();

        $this->actingAs($this->cook())->post(route('orders.status', $order), ['status' => 'volando'])
            ->assertSessionHasErrors('status');
        $this->actingAs($this->cook())->post(route('orders.status', $order), [])
            ->assertSessionHasErrors('status');
    }

    public function test_guests_cannot_change_status(): void
    {
        $order = $this->newOrder();

        $this->post(route('orders.status', $order), ['status' => 'en_preparacion'])->assertRedirect(route('login'));
        $this->assertSame(OrderStatus::Pendiente, $order->refresh()->status);
    }

    public function test_unknown_order_is_404(): void
    {
        $this->actingAs($this->cook())->post(route('orders.status', 9999), ['status' => 'en_preparacion'])->assertNotFound();
    }
}
