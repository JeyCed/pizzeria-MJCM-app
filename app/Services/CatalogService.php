<?php

namespace App\Services;

use App\Models\Category;
use App\Support\Money;
use Illuminate\Support\Str;

class CatalogService
{
    /**
     * Menú vendible, listo para pasarlo al formulario de nueva orden (como JSON).
     * Solo incluye productos y tamaños activos; los precios van en centavos enteros.
     *
     * @return list<array{id:int,name:string,slug:string,products:list<array<string,mixed>>}>
     */
    public function forOrderForm(): array
    {
        $categories = Category::query()
            ->with([
                'products' => fn ($q) => $q->where('active', true),
                'products.sizes' => fn ($q) => $q->where('active', true),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $menu = [];
        foreach ($categories as $category) {
            $products = [];
            foreach ($category->products as $product) {
                if ($product->sizes->isEmpty()) {
                    continue;
                }
                $products[] = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'description' => $product->description,
                    'badges' => $product->badges ?? [],
                    'sizes' => $product->sizes->map(fn ($s) => [
                        'id' => $s->id,
                        'name' => $s->name,
                        'price_cents' => $s->price_cents,
                    ])->values()->all(),
                ];
            }

            if ($products) {
                $menu[] = ['id' => $category->id, 'name' => $category->name, 'slug' => Str::slug($category->name), 'products' => $products];
            }
        }

        return $menu;
    }

    /**
     * Tarjetas de «Tamaños y especificaciones»: datos fijos de config + el precio «desde»
     * calculado con las pizzas reales de la base de datos.
     *
     * @return list<array<string,mixed>>
     */
    public function sizeCards(array $menu): array
    {
        $from = [];
        foreach ($menu as $category) {
            if ($category['name'] !== 'Pizzas') {
                continue;
            }
            foreach ($category['products'] as $product) {
                foreach ($product['sizes'] as $size) {
                    $from[$size['name']] = min($from[$size['name']] ?? PHP_INT_MAX, $size['price_cents']);
                }
            }
        }

        return array_map(function (array $info) use ($from) {
            $info['from'] = isset($from[$info['name']]) ? Money::format($from[$info['name']] / 100) : null;

            return $info;
        }, config('pizzeria.sizes_info'));
    }
}
