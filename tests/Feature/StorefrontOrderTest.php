<?php

namespace Tests\Feature;

use App\Enums\OrderSource;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreatesPizzeria;
use Tests\TestCase;

class StorefrontOrderTest extends TestCase
{
    use CreatesPizzeria, RefreshDatabase;

    private function payload(array $items, array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Laura Pérez',
            'customer_phone' => '55 1234 5678',
            'payment_method' => 'efectivo',
            'items' => $items,
        ], $overrides);
    }

    public function test_a_guest_places_a_web_order_that_reaches_the_kitchen(): void
    {
        ['small' => $small, 'large' => $large] = $this->margherita();

        $response = $this->post(route('shop.order'), $this->payload([
            ['product_size_id' => $small->id, 'quantity' => 2],
            ['product_size_id' => $large->id, 'quantity' => 1],
        ]));

        $order = Order::with('items')->firstOrFail();
        $response->assertRedirectContains('/seguimiento/'.$order->id)->assertSessionHas('clear_cart', true);

        $this->assertNull($order->user_id);
        $this->assertSame(OrderSource::Web, $order->source);
        $this->assertSame('Laura Pérez', $order->customer_name);
        $this->assertSame('5512345678', $order->customer_phone);
        $this->assertSame('pendiente', $order->status->value);
        $this->assertSame('377.00', $order->total); // 2 × 99 + 179
        $this->assertCount(2, $order->items);

        $this->actingAs($this->cook())->get(route('kitchen.board'))
            ->assertOk()->assertSee('Laura Pérez')->assertSee('WEB')->assertSee('Margherita');
    }

    public function test_total_is_computed_by_the_server_and_ignores_prices_from_the_browser(): void
    {
        ['small' => $small] = $this->margherita();

        $this->post(route('shop.order'), $this->payload([
            ['product_size_id' => $small->id, 'quantity' => 1, 'price' => '1.00', 'unit_price' => '1.00'],
        ], ['total' => '1.00']))->assertSessionHasNoErrors();

        $this->assertSame('99.00', Order::firstOrFail()->total);
    }

    public function test_phone_is_normalized_to_ten_digits(): void
    {
        ['small' => $small] = $this->margherita();

        $this->post(route('shop.order'), $this->payload([['product_size_id' => $small->id, 'quantity' => 1]], ['customer_phone' => '+52 (55) 1234-5678']));

        $this->assertSame('5512345678', Order::firstOrFail()->customer_phone);
    }

    public function test_required_fields_are_validated(): void
    {
        $this->post(route('shop.order'), [])->assertSessionHasErrors(['customer_name', 'customer_phone', 'payment_method', 'items']);
        $this->assertSame(0, Order::count());
    }

    public function test_invalid_phone_payment_and_quantity_are_rejected(): void
    {
        ['small' => $small] = $this->margherita();
        $line = ['product_size_id' => $small->id, 'quantity' => 1];

        $this->post(route('shop.order'), $this->payload([$line], ['customer_phone' => '12345']))->assertSessionHasErrors('customer_phone');
        $this->post(route('shop.order'), $this->payload([$line], ['payment_method' => 'bitcoin']))->assertSessionHasErrors('payment_method');
        $this->post(route('shop.order'), $this->payload([['product_size_id' => $small->id, 'quantity' => 0]]))->assertSessionHasErrors('items.0.quantity');
        $this->post(route('shop.order'), $this->payload([['product_size_id' => $small->id, 'quantity' => config('pizzeria.max_quantity') + 1]]))->assertSessionHasErrors('items.0.quantity');
        $this->assertSame(0, Order::count());
    }

    public function test_robots_that_fill_the_trap_field_are_rejected(): void
    {
        ['small' => $small] = $this->margherita();

        $this->post(route('shop.order'), $this->payload([['product_size_id' => $small->id, 'quantity' => 1]], ['website' => 'http://spam.test']))
            ->assertSessionHasErrors('website');
        $this->assertSame(0, Order::count());
    }

    public function test_inactive_or_unknown_products_cannot_be_ordered(): void
    {
        ['small' => $small] = $this->margherita();
        $small->update(['active' => false]);

        $this->post(route('shop.order'), $this->payload([['product_size_id' => $small->id, 'quantity' => 1]]))->assertSessionHasErrors();
        $this->post(route('shop.order'), $this->payload([['product_size_id' => 99999, 'quantity' => 1]]))->assertSessionHasErrors();
        $this->assertSame(0, Order::count());
    }

    public function test_tracking_page_needs_the_signed_link(): void
    {
        ['small' => $small] = $this->margherita();
        $order = $this->placeOrder($this->admin(), [$this->line($small)]);

        $this->get(route('shop.track', $order))->assertForbidden();
        $this->getJson(route('shop.track.status', $order))->assertForbidden();

        $this->get(URL::signedRoute('shop.track', ['order' => $order->id]))
            ->assertOk()->assertSee($order->number)->assertSee('Margherita')->assertSee('$99.00');
    }

    public function test_tracking_status_follows_the_kitchen(): void
    {
        ['small' => $small] = $this->margherita();
        $order = $this->placeOrder($this->admin(), [$this->line($small)]);
        $url = URL::signedRoute('shop.track.status', ['order' => $order->id]);

        $this->getJson($url)->assertOk()->assertJson(['status' => 'pendiente']);

        $this->setStatus($order, 'terminada');
        $this->getJson($url)->assertOk()->assertJson(['status' => 'terminada', 'label' => 'Lista para entregar']);
    }

    public function test_counter_orders_still_work_and_are_marked_as_counter(): void
    {
        ['small' => $small] = $this->margherita();
        $order = $this->placeOrder($this->admin(), [$this->line($small)]);

        $this->assertSame(OrderSource::Mostrador, $order->fresh()->source);
        $this->assertNotNull($order->user_id);
    }

    public function test_admin_sees_web_orders_with_phone(): void
    {
        ['small' => $small] = $this->margherita();
        $this->post(route('shop.order'), $this->payload([['product_size_id' => $small->id, 'quantity' => 1]]));
        $order = Order::firstOrFail();

        $admin = $this->actingAs($this->admin());
        $admin->get(route('admin.orders.index'))->assertOk()->assertSee('Laura Pérez')->assertSee('5512345678')->assertSee('WEB');
        $admin->get(route('admin.orders.show', $order))->assertOk()->assertSee('Pedido web');
        $admin->get(route('admin.orders.ticket', $order))->assertOk()->assertSee('Pedido web');
    }
}
