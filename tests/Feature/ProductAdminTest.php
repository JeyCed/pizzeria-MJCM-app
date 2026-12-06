<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\CatalogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPizzeria;
use Tests\TestCase;

class ProductAdminTest extends TestCase
{
    use CreatesPizzeria, RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        $category = Category::firstOrCreate(['name' => 'Pizzas'], ['sort_order' => 0]);

        return array_merge([
            'name' => 'Pepperoni',
            'category_id' => $category->id,
            'description' => 'Con doble pepperoni',
            'active' => '1',
            'sizes' => [
                ['id' => '', 'name' => 'Chica', 'price' => '119.00', 'active' => '1'],
                ['id' => '', 'name' => 'Mediana', 'price' => '159.50', 'active' => '1'],
                ['id' => '', 'name' => 'Grande', 'price' => '209', 'active' => '0'],
            ],
        ], $overrides);
    }

    public function test_index_lists_products_with_all_sizes_and_prices(): void
    {
        $this->margherita();

        $this->actingAs($this->admin())->get(route('admin.products.index'))
            ->assertOk()->assertSee('Margherita')->assertSee('Chica')->assertSee('$99.00')->assertSee('$179.00');
    }

    public function test_create_form_renders(): void
    {
        Category::create(['name' => 'Pizzas']);

        $this->actingAs($this->admin())->get(route('admin.products.create'))->assertOk()->assertSee('Tamaños y precios');
    }

    public function test_creates_a_product_with_several_sizes(): void
    {
        $this->actingAs($this->admin())->post(route('admin.products.store'), $this->payload())
            ->assertRedirect(route('admin.products.index'));

        $product = Product::with('sizes')->where('name', 'Pepperoni')->firstOrFail();
        $this->assertTrue($product->active);
        $this->assertCount(3, $product->sizes);
        $this->assertSame(['Chica', 'Mediana', 'Grande'], $product->sizes->pluck('name')->all());
        $this->assertSame(['119.00', '159.50', '209.00'], $product->sizes->pluck('price')->all());
        $this->assertSame([true, true, false], $product->sizes->pluck('active')->all());
        $this->assertSame([0, 1, 2], $product->sizes->pluck('sort_order')->all());
    }

    public function test_product_needs_at_least_one_size(): void
    {
        $this->actingAs($this->admin())->post(route('admin.products.store'), $this->payload(['sizes' => [], 'name' => 'Vacía']))
            ->assertSessionHasErrors('sizes');

        $this->assertSame(0, Product::count());
    }

    public function test_name_and_category_are_required(): void
    {
        $this->actingAs($this->admin())->post(route('admin.products.store'), $this->payload(['name' => '', 'category_id' => 999]))
            ->assertSessionHasErrors(['name', 'category_id']);
    }

    public function test_prices_must_be_positive_with_at_most_two_decimals(): void
    {
        $admin = $this->actingAs($this->admin());

        foreach (['0', '-5', '12.345', 'abc', '', '100000'] as $bad) {
            $admin->post(route('admin.products.store'), $this->payload([
                'name' => 'X'.md5($bad),
                'sizes' => [['id' => '', 'name' => 'Único', 'price' => $bad, 'active' => '1']],
            ]))->assertSessionHasErrors('sizes.0.price');
        }

        $this->assertSame(0, Product::count());
    }

    public function test_size_names_cannot_repeat_within_a_product(): void
    {
        $this->actingAs($this->admin())->post(route('admin.products.store'), $this->payload([
            'sizes' => [
                ['id' => '', 'name' => 'Grande', 'price' => '100', 'active' => '1'],
                ['id' => '', 'name' => 'grande', 'price' => '120', 'active' => '1'],
            ],
        ]))->assertSessionHasErrors('sizes.0.name');
    }

    public function test_product_names_are_unique(): void
    {
        $this->margherita();

        $this->actingAs($this->admin())->post(route('admin.products.store'), $this->payload(['name' => 'Margherita']))
            ->assertSessionHasErrors('name');
    }

    public function test_update_renames_adds_and_removes_sizes(): void
    {
        ['product' => $product, 'small' => $small, 'large' => $large] = $this->margherita();
        $category = $product->category_id;

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'name' => 'Margherita Clásica',
            'category_id' => $category,
            'active' => '1',
            'sizes' => [
                ['id' => $small->id, 'name' => 'Personal', 'price' => '89', 'active' => '1'], // renombrada y más barata
                ['id' => '', 'name' => 'Familiar', 'price' => '249', 'active' => '1'],        // nueva
                // "Grande" se quitó
            ],
        ])->assertRedirect(route('admin.products.index'));

        $product->refresh()->load('sizes');
        $this->assertSame('Margherita Clásica', $product->name);
        $this->assertSame(['Personal', 'Familiar'], $product->sizes->pluck('name')->all());
        $this->assertSame($small->id, $product->sizes[0]->id, 'la fila existente se conserva');
        $this->assertSame('89.00', $product->sizes[0]->price);
        $this->assertDatabaseMissing('product_sizes', ['id' => $large->id]);
    }

    public function test_update_can_swap_size_names_without_unique_conflicts(): void
    {
        ['product' => $product, 'small' => $small, 'large' => $large] = $this->margherita();

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'name' => 'Margherita',
            'category_id' => $product->category_id,
            'active' => '1',
            'sizes' => [
                ['id' => $small->id, 'name' => 'Grande', 'price' => '99', 'active' => '1'],
                ['id' => $large->id, 'name' => 'Chica', 'price' => '179', 'active' => '1'],
            ],
        ])->assertSessionDoesntHaveErrors();

        $this->assertSame('Grande', $small->fresh()->name);
        $this->assertSame('Chica', $large->fresh()->name);
    }

    public function test_update_may_keep_the_same_product_name(): void
    {
        ['product' => $product, 'small' => $small] = $this->margherita();

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'name' => 'Margherita',
            'category_id' => $product->category_id,
            'sizes' => [['id' => $small->id, 'name' => 'Chica', 'price' => '99', 'active' => '1']],
        ])->assertSessionDoesntHaveErrors();
    }

    public function test_a_size_id_from_another_product_is_not_hijacked(): void
    {
        ['product' => $product] = $this->margherita();
        $other = $this->water();

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'name' => 'Margherita',
            'category_id' => $product->category_id,
            'sizes' => [['id' => $other->id, 'name' => 'Chica', 'price' => '50', 'active' => '1']],
        ]);

        $this->assertSame('20.00', $other->fresh()->price, 'el tamaño ajeno no se toca');
        $this->assertSame('Único', $other->fresh()->name);
    }

    public function test_deactivated_products_disappear_from_the_order_menu(): void
    {
        ['product' => $product] = $this->margherita();
        $admin = $this->admin();

        $this->assertCount(1, app(CatalogService::class)->forOrderForm());

        $this->actingAs($admin)->post(route('admin.products.toggle', $product))->assertRedirect(route('admin.products.index'));
        $this->assertFalse($product->fresh()->active);
        $this->assertSame([], app(CatalogService::class)->forOrderForm());

        $this->actingAs($admin)->post(route('admin.products.toggle', $product));
        $this->assertTrue($product->fresh()->active);
    }

    public function test_menu_only_includes_active_sizes_with_price_in_cents(): void
    {
        ['small' => $small, 'large' => $large] = $this->margherita();
        $large->update(['active' => false]);

        $menu = app(CatalogService::class)->forOrderForm();

        $this->assertSame('Pizzas', $menu[0]['name']);
        $sizes = $menu[0]['products'][0]['sizes'];
        $this->assertCount(1, $sizes);
        $this->assertSame(['id' => $small->id, 'name' => 'Chica', 'price_cents' => 9900], $sizes[0]);
    }

    public function test_product_without_active_sizes_is_not_offered(): void
    {
        ['small' => $small, 'large' => $large] = $this->margherita();
        $small->update(['active' => false]);
        $large->update(['active' => false]);

        $this->assertSame([], app(CatalogService::class)->forOrderForm());
    }

    public function test_deleting_a_product_keeps_past_orders_intact(): void
    {
        $admin = $this->admin();
        ['product' => $product, 'small' => $small] = $this->margherita();
        $order = $this->placeOrder($admin, [$this->line($small, 2)]);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $item = OrderItem::first();
        $this->assertNull($item->product_id);
        $this->assertNull($item->product_size_id);
        $this->assertSame('Margherita', $item->product_name);
        $this->assertSame('198.00', Order::find($order->id)->total);
    }
}
