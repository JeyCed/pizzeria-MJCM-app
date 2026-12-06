<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPizzeria;
use Tests\TestCase;

class ProductBadgesTest extends TestCase
{
    use CreatesPizzeria, RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        $category = Category::firstOrCreate(['name' => 'Pizzas'], ['sort_order' => 0]);

        return array_merge([
            'name' => 'Diavola', 'category_id' => $category->id, 'active' => '1',
            'sizes' => [['id' => '', 'name' => 'Chica', 'price' => '120', 'active' => '1']],
        ], $overrides);
    }

    public function test_admin_saves_badges_on_a_product(): void
    {
        $this->actingAs($this->admin())->post(route('admin.products.store'), $this->payload(['badges' => ['picante', 'favorito', 'picante']]))
            ->assertRedirect(route('admin.products.index'));

        $this->assertSame(['picante', 'favorito'], Product::where('name', 'Diavola')->firstOrFail()->badges);
    }

    public function test_unknown_badges_are_rejected(): void
    {
        $this->actingAs($this->admin())->post(route('admin.products.store'), $this->payload(['badges' => ['raro']]))
            ->assertSessionHasErrors('badges.0');
        $this->assertSame(0, Product::count());
    }

    public function test_badges_are_optional_and_can_be_cleared(): void
    {
        $admin = $this->actingAs($this->admin());
        $admin->post(route('admin.products.store'), $this->payload(['badges' => ['picante']]));
        $product = Product::firstOrFail();

        $admin->put(route('admin.products.update', $product), $this->payload())->assertSessionHasNoErrors();

        $this->assertNull($product->fresh()->badges);
    }

    public function test_menu_page_shows_the_product_badge(): void
    {
        ['product' => $product] = $this->margherita();
        $product->update(['badges' => ['vegetariano']]);

        $this->get(route('menu', 'pizzas'))->assertOk()->assertSee('Vegetariano');
    }
}
