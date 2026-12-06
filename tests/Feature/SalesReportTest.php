<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesPizzeria;
use Tests\TestCase;

class SalesReportTest extends TestCase
{
    use CreatesPizzeria, RefreshDatabase;

    /** Crea una orden con el estado y la fecha de creación indicados. */
    private function order(array $lines, string $status, string $date): Order
    {
        $order = $this->placeOrder($this->admin(), $lines);
        Order::whereKey($order->id)->update(['status' => $status, 'created_at' => Carbon::parse($date.' 13:00:00')]);

        return $order->refresh();
    }

    public function test_only_delivered_orders_count_as_sales(): void
    {
        ['small' => $small] = $this->margherita();

        $this->order([$this->line($small, 1)], 'entregada', '2026-05-04');  // 99
        $this->order([$this->line($small, 2)], 'entregada', '2026-05-04');  // 198
        $this->order([$this->line($small, 5)], 'pendiente', '2026-05-04');  // no cuenta
        $this->order([$this->line($small, 5)], 'terminada', '2026-05-04');  // no cuenta

        $this->actingAs($this->admin())->get(route('admin.sales.index', ['desde' => '2026-05-04', 'hasta' => '2026-05-04']))
            ->assertOk()
            ->assertViewHas('orderCount', 2)
            ->assertViewHas('revenueCents', 29700)
            ->assertViewHas('averageCents', 14850);
    }

    public function test_date_range_is_inclusive_and_excludes_other_days(): void
    {
        ['small' => $small] = $this->margherita();

        $this->order([$this->line($small)], 'entregada', '2026-05-01');
        $this->order([$this->line($small)], 'entregada', '2026-05-03');
        $this->order([$this->line($small)], 'entregada', '2026-05-09');

        $this->actingAs($this->admin())->get(route('admin.sales.index', ['desde' => '2026-05-01', 'hasta' => '2026-05-03']))
            ->assertViewHas('orderCount', 2);
    }

    public function test_every_day_in_the_range_is_listed_even_without_sales(): void
    {
        ['small' => $small] = $this->margherita();
        $this->order([$this->line($small)], 'entregada', '2026-05-02');

        $response = $this->actingAs($this->admin())
            ->get(route('admin.sales.index', ['desde' => '2026-05-01', 'hasta' => '2026-05-04']))
            ->assertOk();

        $days = $response->viewData('days');
        $this->assertCount(4, $days);
        $this->assertSame([0, 9900, 0, 0], array_column($days, 'revenue_cents'));
    }

    public function test_top_products_are_ranked_by_quantity(): void
    {
        ['small' => $small] = $this->margherita();
        $water = $this->water();

        $this->order([$this->line($small, 2), $this->line($water, 5)], 'entregada', '2026-05-04');

        $top = $this->actingAs($this->admin())
            ->get(route('admin.sales.index', ['desde' => '2026-05-04', 'hasta' => '2026-05-04']))
            ->viewData('top');

        $this->assertSame(['Agua', 'Margherita'], $top->pluck('name')->all());
        $this->assertSame([5, 2], $top->pluck('qty')->map(fn ($q) => (int) $q)->all());
    }

    public function test_sales_are_broken_down_by_payment_method(): void
    {
        ['small' => $small] = $this->margherita();

        $this->order([$this->line($small, 1)], 'entregada', '2026-05-04');                         // efectivo 99
        $card = $this->order([$this->line($small, 2)], 'entregada', '2026-05-04');                 // tarjeta 198
        Order::whereKey($card->id)->update(['payment_method' => 'tarjeta']);
        $skipped = $this->order([$this->line($small, 9)], 'pendiente', '2026-05-04');              // no cuenta
        Order::whereKey($skipped->id)->update(['payment_method' => 'transferencia']);

        $rows = $this->actingAs($this->admin())
            ->get(route('admin.sales.index', ['desde' => '2026-05-04', 'hasta' => '2026-05-04']))
            ->assertOk()->assertSee('Por forma de pago')->assertSee('Tarjeta')
            ->viewData('byPayment');

        $this->assertSame(['tarjeta', 'efectivo'], $rows->pluck('payment_method')->all());
        $this->assertSame([19800, 9900], $rows->map(fn ($r) => (int) round($r->revenue * 100))->all());
    }

    public function test_empty_period_shows_zeros(): void
    {
        $this->actingAs($this->admin())->get(route('admin.sales.index', ['desde' => '2020-01-01', 'hasta' => '2020-01-03']))
            ->assertOk()
            ->assertViewHas('orderCount', 0)
            ->assertViewHas('revenueCents', 0)
            ->assertViewHas('averageCents', 0)
            ->assertSee('Sin ventas en este periodo');
    }

    public function test_default_range_is_the_last_seven_days(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.sales.index'))->assertOk();

        $this->assertCount(7, $response->viewData('days'));
    }

    public function test_reversed_range_is_rejected(): void
    {
        $this->actingAs($this->admin())->get(route('admin.sales.index', ['desde' => '2026-05-10', 'hasta' => '2026-05-01']))
            ->assertSessionHasErrors('hasta');
    }

    public function test_cook_cannot_see_sales(): void
    {
        $this->actingAs($this->cook())->get(route('admin.sales.index'))->assertForbidden();
    }
}
