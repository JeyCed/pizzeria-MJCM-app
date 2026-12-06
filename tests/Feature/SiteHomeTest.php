<?php

namespace Tests\Feature;

use App\Models\Promotion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPizzeria;
use Tests\TestCase;

class SiteHomeTest extends TestCase
{
    use CreatesPizzeria, RefreshDatabase;

    public function test_guests_see_the_menu_from_the_database_with_prices(): void
    {
        $this->margherita();

        $this->get(route('home'))->assertOk()
            ->assertSee('Margherita')->assertSee('$99.00')->assertSee('Tomate y mozzarella')
            ->assertSee('Tamaños y especificaciones')->assertSee('Reserva tu mesa')->assertSee('Conócenos');
    }

    public function test_inactive_products_and_sizes_are_hidden(): void
    {
        $this->margherita(false);

        $this->get(route('home'))->assertOk()->assertDontSee('Margherita');
    }

    public function test_empty_menu_shows_a_friendly_message(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Estamos actualizando el menú');
    }

    public function test_active_promotions_are_shown_and_hidden_ones_are_not(): void
    {
        ['small' => $small] = $this->margherita();
        Promotion::create(['title' => 'Combo Estrella', 'tag' => 'COMBO', 'product_size_id' => $small->id, 'active' => true]);
        Promotion::create(['title' => 'Promo Oculta', 'active' => false]);

        $this->get(route('home'))->assertOk()
            ->assertSee('Combo Estrella')->assertSee('promoCard(', false)->assertDontSee('Promo Oculta');
    }

    public function test_promotion_linked_to_an_inactive_product_has_no_buy_button(): void
    {
        ['small' => $small] = $this->margherita();
        Promotion::create(['title' => 'Combo Estrella', 'product_size_id' => $small->id, 'active' => true]);
        $small->update(['active' => false]);

        $this->get(route('home'))->assertOk()->assertSee('Combo Estrella')->assertDontSee('promoCard(', false);
    }

    public function test_size_cards_show_the_lowest_price_from_the_database(): void
    {
        $this->margherita(); // Chica $99.00

        $this->get(route('home'))->assertOk()->assertSee('Desde $99.00');
    }

    public function test_guests_get_the_login_modal_and_staff_get_a_panel_link(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Acceso para administrador y cocina');

        $this->actingAs($this->admin())->get(route('home'))->assertOk()
            ->assertDontSee('Acceso para administrador y cocina')->assertSee('Ir a mi panel');
    }

    public function test_page_has_seo_basics(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('<meta name="description"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('lang="es"', false);
    }

    public function test_menu_page_lists_each_category_at_its_own_address(): void
    {
        $this->margherita();
        $this->water();

        $this->get(route('menu'))->assertOk()->assertSee('Margherita');
        $this->get(route('menu', 'pizzas'))->assertOk()->assertSee('Margherita')->assertSee('Guía de tamaños');
        $this->get(route('menu', 'bebidas'))->assertOk()->assertSee('Agua')->assertDontSee('Margherita');
    }

    public function test_unknown_menu_category_is_a_404(): void
    {
        $this->margherita();

        $this->get('/menu/no-existe')->assertNotFound();
    }

    public function test_product_badges_are_exposed_to_the_menu(): void
    {
        ['product' => $product] = $this->margherita();
        $product->update(['badges' => ['favorito', 'picante']]);

        $menu = app(\App\Services\CatalogService::class)->forOrderForm();

        $this->assertSame(['favorito', 'picante'], $menu[0]['products'][0]['badges']);
        $this->assertSame('pizzas', $menu[0]['slug']);
    }
}
