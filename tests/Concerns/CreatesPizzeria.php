<?php

namespace Tests\Concerns;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\User;
use App\Services\OrderService;

/** Ayudantes para armar usuarios, menú y órdenes en las pruebas. */
trait CreatesPizzeria
{
    protected function admin(): User
    {
        return User::factory()->create(['role' => Role::Admin->value]);
    }

    protected function cook(): User
    {
        return User::factory()->create(['role' => Role::Cocinero->value]);
    }

    /** Pizza con dos tamaños: Chica $99.00 y Grande $179.00. */
    protected function margherita(bool $active = true): array
    {
        $category = Category::firstOrCreate(['name' => 'Pizzas'], ['sort_order' => 0]);
        $product = Product::create([
            'category_id' => $category->id, 'name' => 'Margherita', 'description' => 'Tomate y mozzarella',
            'active' => $active, 'sort_order' => 0,
        ]);
        $small = $product->sizes()->create(['name' => 'Chica', 'price' => '99.00', 'active' => true, 'sort_order' => 0]);
        $large = $product->sizes()->create(['name' => 'Grande', 'price' => '179.00', 'active' => true, 'sort_order' => 1]);

        return compact('product', 'small', 'large');
    }

    /** Producto de un solo tamaño ("Único") a $20.00. */
    protected function water(): ProductSize
    {
        $category = Category::firstOrCreate(['name' => 'Bebidas'], ['sort_order' => 1]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Agua', 'active' => true, 'sort_order' => 0]);

        return $product->sizes()->create(['name' => 'Único', 'price' => '20.00', 'active' => true, 'sort_order' => 0]);
    }

    protected function line(ProductSize $size, int $qty = 1, ?string $notes = null): array
    {
        return ['product_size_id' => $size->id, 'quantity' => $qty, 'notes' => $notes];
    }

    protected function placeOrder(User $by, array $lines, string $customer = 'Ana'): Order
    {
        return app(OrderService::class)->create($by, $customer, $lines);
    }

    protected function setStatus(Order $order, string $status): Order
    {
        $order->forceFill(['status' => $status])->save();

        return $order->refresh();
    }
}
