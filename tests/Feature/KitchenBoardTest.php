<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPizzeria;
use Tests\TestCase;

class KitchenBoardTest extends TestCase
{
    use CreatesPizzeria, RefreshDatabase;

    public function test_board_shows_active_orders_with_notes_and_sizes(): void
    {
        ['large' => $large] = $this->margherita();
        $this->placeOrder($this->admin(), [$this->line($large, 2, 'bien dorada')], 'Carlos');

        $this->actingAs($this->cook())->get(route('kitchen.board'))
            ->assertOk()
            ->assertSee('Carlos')->assertSee('Margherita')->assertSee('Grande')->assertSee('bien dorada')
            ->assertSee('Empezar a preparar');
    }

    public function test_delivered_orders_leave_the_board_and_appear_in_history(): void
    {
        ['small' => $small] = $this->margherita();
        $order = $this->placeOrder($this->admin(), [$this->line($small)], 'Elena');
        $this->setStatus($order, 'entregada');

        $cook = $this->actingAs($this->cook());
        $cook->get(route('kitchen.board'))->assertOk()->assertDontSee('Elena');
        $cook->get(route('kitchen.history'))->assertOk()->assertSee('Elena');
    }

    public function test_live_endpoint_returns_html_signature_and_new_orders(): void
    {
        ['small' => $small] = $this->margherita();
        $order = $this->placeOrder($this->admin(), [$this->line($small)], 'Rosa');

        $this->actingAs($this->cook())->getJson(route('kitchen.live'))
            ->assertOk()
            ->assertJsonStructure(['signature', 'watch', 'html'])
            ->assertJsonPath('watch.0', $order->number)
            ->assertJsonFragment(['signature' => \App\Services\OrderService::signature([$order])]);
    }

    public function test_signature_changes_when_an_order_changes_status(): void
    {
        ['small' => $small] = $this->margherita();
        $order = $this->placeOrder($this->admin(), [$this->line($small)]);
        $cook = $this->actingAs($this->cook());

        $before = $cook->getJson(route('kitchen.live'))->json('signature');
        $cook->post(route('orders.status', $order), ['status' => 'en_preparacion']);
        $after = $cook->getJson(route('kitchen.live'))->json('signature');

        $this->assertNotSame($before, $after);
    }

    public function test_empty_board_has_a_stable_signature(): void
    {
        $cook = $this->actingAs($this->cook());

        $a = $cook->getJson(route('kitchen.live'))->json('signature');
        $b = $cook->getJson(route('kitchen.live'))->json('signature');

        $this->assertSame($a, $b);
    }

    public function test_admin_live_list_flags_orders_ready_to_deliver(): void
    {
        ['small' => $small] = $this->margherita();
        $admin = $this->admin();
        $pending = $this->placeOrder($admin, [$this->line($small)]);
        $ready = $this->setStatus($this->placeOrder($admin, [$this->line($small)]), 'terminada');

        $this->actingAs($admin)->getJson(route('admin.orders.live'))
            ->assertOk()
            ->assertJsonPath('watch', [$ready->number]);
    }

    public function test_admin_orders_page_shows_active_orders_with_deliver_button(): void
    {
        ['small' => $small] = $this->margherita();
        $admin = $this->admin();
        $this->setStatus($this->placeOrder($admin, [$this->line($small)], 'Paola'), 'terminada');

        $this->actingAs($admin)->get(route('admin.orders.index'))
            ->assertOk()->assertSee('Paola')->assertSee('Entregar');
    }

    public function test_history_filters_by_status_name_and_number(): void
    {
        ['small' => $small] = $this->margherita();
        $admin = $this->admin();
        $one = $this->placeOrder($admin, [$this->line($small)], 'Zoe Pérez');
        $two = $this->setStatus($this->placeOrder($admin, [$this->line($small)], 'Ulises Ramos'), 'entregada');

        $this->actingAs($admin)->get(route('admin.orders.history', ['estado' => 'entregada']))
            ->assertSee('Ulises Ramos')->assertDontSee('Zoe Pérez');
        $this->actingAs($admin)->get(route('admin.orders.history', ['q' => 'zoe']))
            ->assertSee('Zoe Pérez')->assertDontSee('Ulises Ramos');
        $this->actingAs($admin)->get(route('admin.orders.history', ['q' => $two->number]))
            ->assertSee('Ulises Ramos')->assertDontSee('Zoe Pérez');
        $this->actingAs($admin)->get(route('admin.orders.history', ['desde' => '2030-01-01']))
            ->assertDontSee('Zoe Pérez')->assertSee('No hay órdenes con esos filtros');
    }

    public function test_history_rejects_a_reversed_date_range(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.orders.history', ['desde' => '2026-05-10', 'hasta' => '2026-05-01']))
            ->assertSessionHasErrors('hasta');
    }
}
