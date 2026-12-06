<?php

namespace Database\Seeders;

use App\Models\ProductSize;
use App\Models\Promotion;
use Illuminate\Database\Seeder;

class PromotionSeeder extends Seeder
{
    /** Promociones de ejemplo enlazadas a los combos del catálogo (CatalogSeeder debe correr antes). */
    public function run(): void
    {
        $promos = [
            ['Combo familiar', 'Pizza grande, alitas BBQ, palitos de queso y refresco de 2 litros. Rinde para toda la mesa.', 'FAMILIAR', 'Combo familiar'],
            ['Combo pareja', 'Pizza mediana de 2 ingredientes, palitos de queso y dos refrescos. Ideal para compartir.', 'PAREJA', 'Combo pareja'],
            ['Combo individual', 'Pizza chica de pepperoni con refresco. Tu antojo de diario a precio especial.', 'SOLO TÚ', 'Combo individual'],
        ];

        foreach ($promos as $i => [$title, $description, $tag, $productName]) {
            $size = ProductSize::query()
                ->whereHas('product', fn ($q) => $q->where('name', $productName))
                ->orderBy('sort_order')
                ->first();

            Promotion::query()->updateOrCreate(
                ['title' => $title],
                ['description' => $description, 'tag' => $tag, 'product_size_id' => $size?->id, 'active' => true, 'sort_order' => $i],
            );
        }
    }
}
