<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPizzeria;
use Tests\TestCase;

class OrderCreationTest extends TestCase
{
    use CreatesPizzeria, RefreshDatabase;

    public function test_new_order_screen_lists_the_menu(): void
    {
        $this->margherita();

        $this->actingAs($this->admin())->get(route('admin.orders.create'))
            ->assertOk()->assertSee('Margherita')->assertSee('Pizzas');
    }

    public function test_creates_order_and_computes_total_on_the_server(): void
    {
        $admin = $this->admin();
        ['small' => $small, 'large' => $large] = $this->margherita();
        $water = $this->water();

        $response = $this->actingAs($admin)->post(route('admin.orders.store'), [
            'customer_name' => 'María López',
            'payment_method' => 'tarjeta',
            'items' => [
                // Un precio enviado por el navegador se ignora: manda la base de datos.
                ['product_size_id' => $small->id, 'quantity' => 2, 'notes' => 'sin albahaca', 'unit_price' => '1.00'],
                ['product_size_id' => $large->id, 'quantity' => 1],
                ['product_size_id' => $water->id, 'quantity' => 3],
            ],
        ]);

        $order = Order::with('items')->firstOrFail();
        $response->assertRedirect(route('admin.orders.ticket', ['order' => $order, 'imprimir' => 1]));

        // 2×99 + 1×179 + 3×20 = 437
        $this->assertSame('437.00', $order->total);
        $this->assertSame(OrderStatus::Pendiente, $order->status);
        $this->assertSame(PaymentMethod::Tarjeta, $order->payment_method);
        $this->assertSame('María López', $order->customer_name);
        $this->assertSame($admin->id, $order->user_id);
        $this->assertCount(3, $order->items);

        $first = $order->items[0];
        $this->assertSame('Margherita', $first->product_name);
        $this->assertSame('Chica', $first->size_name);
        $this->assertSame('99.00', $first->unit_price);
        $this->assertSame('198.00', $first->subtotal);
        $this->assertSame('sin albahaca', $first->notes);
        $this->assertNull($order->items[1]->notes);
    }

    public function test_customer_name_is_optional(): void
    {
        ['small' => $small] = $this->margherita();

        $this->actingAs($this->admin())->post(route('admin.orders.store'), [
            'customer_name' => '   ',
            'payment_method' => 'efectivo',
            'items' => [$this->line($small)],
        ])->assertSessionDoesntHaveErrors();

        $order = Order::firstOrFail();
        $this->assertNull($order->customer_name);
        $this->assertSame('Sin nombre', $order->customer_label);
    }

    public function test_payment_method_is_required_and_must_be_valid(): void
    {
        ['small' => $small] = $this->margherita();
        $admin = $this->actingAs($this->admin());

        $admin->post(route('admin.orders.store'), ['items' => [$this->line($small)]])
            ->assertSessionHasErrors('payment_method');
        foreach (['bitcoin', '', 'EFECTIVO'] as $bad) {
            $admin->post(route('admin.orders.store'), ['payment_method' => $bad, 'items' => [$this->line($small)]])
                ->assertSessionHasErrors('payment_method');
        }

        $this->assertSame(0, Order::count());

        foreach (['efectivo', 'tarjeta', 'transferencia'] as $good) {
            $admin->post(route('admin.orders.store'), ['payment_method' => $good, 'items' => [$this->line($small)]])
                ->assertSessionDoesntHaveErrors();
        }
        $this->assertSame(3, Order::count());
    }

    public function test_customer_name_has_a_maximum_length(): void
    {
        ['small' => $small] = $this->margherita();

        $this->actingAs($this->admin())->post(route('admin.orders.store'), [
            'customer_name' => str_repeat('a', 61), 'payment_method' => 'efectivo',
            'items' => [$this->line($small)],
        ])->assertSessionHasErrors('customer_name');

        $this->actingAs($this->admin())->post(route('admin.orders.store'), [
            'customer_name' => str_repeat('a', 60), 'payment_method' => 'efectivo',
            'items' => [$this->line($small)],
        ])->assertSessionDoesntHaveErrors();
    }

    public function test_order_needs_at_least_one_item(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.orders.store'), ['customer_name' => 'Ana', 'payment_method' => 'efectivo', 'items' => []])
            ->assertSessionHasErrors('items');
        $this->actingAs($admin)->post(route('admin.orders.store'), ['customer_name' => 'Ana'])
            ->assertSessionHasErrors('items');

        $this->assertSame(0, Order::count());
    }

    public function test_quantity_must_be_between_1_and_50(): void
    {
        ['small' => $small] = $this->margherita();
        $admin = $this->actingAs($this->admin());

        foreach ([0, -1, 51, 'abc', 1.5] as $bad) {
            $admin->post(route('admin.orders.store'), [
                'customer_name' => 'Ana', 'payment_method' => 'efectivo',
                'items' => [['product_size_id' => $small->id, 'quantity' => $bad]],
            ])->assertSessionHasErrors('items.0.quantity');
        }

        foreach ([1, 50] as $good) {
            $admin->post(route('admin.orders.store'), [
                'customer_name' => 'Ana', 'payment_method' => 'efectivo',
                'items' => [['product_size_id' => $small->id, 'quantity' => $good]],
            ])->assertSessionDoesntHaveErrors();
        }

        $this->assertSame(2, Order::count());
    }

    public function test_item_note_has_a_maximum_length(): void
    {
        ['small' => $small] = $this->margherita();

        $this->actingAs($this->admin())->post(route('admin.orders.store'), [
            'customer_name' => 'Ana', 'payment_method' => 'efectivo',
            'items' => [['product_size_id' => $small->id, 'quantity' => 1, 'notes' => str_repeat('x', 121)]],
        ])->assertSessionHasErrors('items.0.notes');
    }

    public function test_unknown_size_is_rejected(): void
    {
        $this->actingAs($this->admin())->post(route('admin.orders.store'), [
            'customer_name' => 'Ana', 'payment_method' => 'efectivo',
            'items' => [['product_size_id' => 9999, 'quantity' => 1]],
        ])->assertSessionHasErrors('items.0.product_size_id');

        $this->assertSame(0, Order::count());
    }

    public function test_inactive_size_cannot_be_sold(): void
    {
        ['small' => $small] = $this->margherita();
        $small->update(['active' => false]);

        $this->actingAs($this->admin())->post(route('admin.orders.store'), [
            'customer_name' => 'Ana', 'payment_method' => 'efectivo', 'items' => [$this->line($small)],
        ])->assertSessionHasErrors('items.0.product_size_id');

        $this->assertSame(0, Order::count());
    }

    public function test_inactive_product_cannot_be_sold(): void
    {
        ['small' => $small, 'product' => $product] = $this->margherita();
        $product->update(['active' => false]);

        $this->actingAs($this->admin())->post(route('admin.orders.store'), [
            'customer_name' => 'Ana', 'payment_method' => 'efectivo', 'items' => [$this->line($small)],
        ])->assertSessionHasErrors('items.0.product_size_id');

        $this->assertSame(0, Order::count());
    }

    public function test_one_bad_line_rolls_back_the_whole_order(): void
    {
        ['small' => $small] = $this->margherita();

        $this->actingAs($this->admin())->post(route('admin.orders.store'), [
            'customer_name' => 'Ana', 'payment_method' => 'efectivo',
            'items' => [$this->line($small), ['product_size_id' => 9999, 'quantity' => 1]],
        ])->assertSessionHasErrors();

        $this->assertSame(0, Order::count());
        $this->assertSame(0, \App\Models\OrderItem::count());
    }

    public function test_changing_a_price_later_does_not_change_old_orders(): void
    {
        $admin = $this->admin();
        ['small' => $small] = $this->margherita();
        $order = $this->placeOrder($admin, [$this->line($small, 2)]);

        $small->update(['price' => '150.00', 'name' => 'Personal']);

        $order->refresh()->load('items');
        $this->assertSame('198.00', $order->total);
        $this->assertSame('99.00', $order->items[0]->unit_price);
        $this->assertSame('Chica', $order->items[0]->size_name);
    }

    public function test_money_is_exact_with_cents(): void
    {
        $admin = $this->admin();
        ['small' => $small] = $this->margherita();
        $small->update(['price' => '19.99']);

        $order = $this->placeOrder($admin, [$this->line($small, 3)]);

        $this->assertSame('59.97', $order->total);
    }

    public function test_order_number_is_padded(): void
    {
        ['small' => $small] = $this->margherita();
        $order = $this->placeOrder($this->admin(), [$this->line($small)]);

        $this->assertSame('#'.str_pad((string) $order->id, 4, '0', STR_PAD_LEFT), $order->number);
    }

    public function test_detail_and_the_two_tickets_render(): void
    {
        ['small' => $small] = $this->margherita();
        $admin = $this->admin();
        $order = $this->placeOrder($admin, [$this->line($small, 2, 'extra queso')], 'Luis');

        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertOk()->assertSee('Luis')->assertSee('extra queso')->assertSee('$198.00')->assertSee('Efectivo');

        $this->actingAs($admin)->get(route('admin.orders.ticket', $order))
            ->assertOk()
            ->assertSee('Ticket del cliente', false)   // ticket 1: con precios
            ->assertSee('TOTAL')->assertSee('$198.00')
            ->assertSee('Comanda de cocina', false)    // ticket 2: sin precios
            ->assertSee('extra queso');
    }

    public function test_kitchen_ticket_section_has_no_prices(): void
    {
        ['small' => $small] = $this->margherita();
        $admin = $this->admin();
        $order = $this->placeOrder($admin, [$this->line($small, 1)]);

        $html = $this->actingAs($admin)->get(route('admin.orders.ticket', $order))->getContent();
        $kitchen = substr($html, strpos($html, 'aria-label="Comanda de cocina"'));

        $this->assertStringContainsString('Margherita', $kitchen);
        $this->assertStringNotContainsString('$99.00', $kitchen);
        $this->assertStringNotContainsString('TOTAL', $kitchen);
    }
}
