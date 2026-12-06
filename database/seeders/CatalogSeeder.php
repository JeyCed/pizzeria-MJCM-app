<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    private const PIZZA = ['Chica', 'Mediana', 'Grande'];

    public function run(): void
    {
        $menu = [
            'Pizzas' => [
                ['Margherita', 'Salsa de tomate, mozzarella y albahaca fresca', self::PIZZA, [99, 139, 179], ['vegetariano']],
                ['Pepperoni', 'Mozzarella y doble porción de pepperoni', self::PIZZA, [119, 159, 209], ['favorito']],
                ['Hawaiana', 'Jamón, piña y mozzarella', self::PIZZA, [119, 159, 209]],
                ['Cuatro quesos', 'Mozzarella, parmesano, gorgonzola y provolone', self::PIZZA, [129, 179, 229], ['vegetariano']],
                ['Mexicana', 'Chorizo, jalapeño, cebolla, pimiento y frijoles', self::PIZZA, [129, 179, 229], ['picante']],
                ['Vegetariana', 'Champiñón, pimiento, cebolla, aceituna y jitomate', self::PIZZA, [119, 159, 199], ['vegetariano', 'saludable']],
                ['Suprema', 'Pepperoni, salchicha italiana, jamón, champiñón y pimiento', self::PIZZA, [139, 189, 249], ['favorito']],
            ],
            'Complementos' => [
                ['Palitos de queso', 'Masa horneada con mozzarella y dip de tomate', ['6 piezas', '12 piezas'], [69, 119]],
                ['Alitas BBQ', 'Alitas bañadas en salsa BBQ ahumada', ['6 piezas', '12 piezas'], [99, 179], ['favorito']],
                ['Pan de ajo', 'Con mantequilla de ajo y perejil', ['Único'], [59]],
                ['Ensalada César', 'Lechuga, crutones, parmesano y aderezo césar', ['Único'], [79], ['saludable']],
            ],
            'Bebidas' => [
                ['Refresco', null, ['Lata 355 ml', '600 ml', '2 litros'], [28, 35, 55]],
                ['Agua de jamaica', 'Preparada en casa', ['Vaso', 'Jarra 1 litro'], [30, 60]],
                ['Agua embotellada', null, ['Único'], [20]],
                ['Cerveza artesanal', 'Rubia, de barril', ['Único'], [55]],
            ],
            'Postres' => [
                ['Brownie con helado', 'Brownie tibio con bola de vainilla', ['Único'], [65]],
                ['Cannoli', 'Rellenos de crema de ricota', ['2 piezas'], [55]],
                ['Churros', 'Con azúcar, canela y cajeta', ['6 piezas'], [59]],
            ],
            // Paquetes a precio fijo; las promociones de la página pueden enlazarse a ellos.
            'Combos' => [
                ['Combo individual', 'Pizza chica de pepperoni y refresco de 355 ml', ['Único'], [139]],
                ['Combo pareja', 'Pizza mediana de 2 ingredientes, palitos de queso y 2 refrescos', ['Único'], [249]],
                ['Combo familiar', 'Pizza grande, alitas BBQ (6 piezas), palitos de queso y refresco de 2 litros', ['Único'], [349]],
            ],
        ];

        $categoryOrder = 0;
        foreach ($menu as $categoryName => $products) {
            $category = Category::query()->updateOrCreate(
                ['name' => $categoryName],
                ['sort_order' => $categoryOrder++],
            );

            foreach ($products as $i => $row) {
                [$name, $description, $sizes, $prices] = $row;
                $product = Product::query()->updateOrCreate(
                    ['name' => $name],
                    ['category_id' => $category->id, 'description' => $description, 'badges' => $row[4] ?? null, 'active' => true, 'sort_order' => $i],
                );

                foreach ($sizes as $j => $sizeName) {
                    $product->sizes()->updateOrCreate(
                        ['name' => $sizeName],
                        ['price' => number_format($prices[$j], 2, '.', ''), 'active' => true, 'sort_order' => $j],
                    );
                }
            }
        }
    }
}
