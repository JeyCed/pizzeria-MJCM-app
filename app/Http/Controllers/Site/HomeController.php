<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use App\Models\Reservation;
use App\Services\CatalogService;
use Illuminate\Contracts\View\View;

/** Página pública: el menú y las promociones se leen de la base de datos. */
class HomeController extends Controller
{
    public function __invoke(CatalogService $catalog): View
    {
        $menu = $catalog->forOrderForm();

        $promotions = Promotion::query()
            ->visible()
            ->with(['size.product:id,name,active'])
            ->get()
            // Una promoción enlazada a un producto desactivado se muestra sin botón de compra.
            ->map(function (Promotion $promo) {
                $size = $promo->size;
                $buyable = $size && $size->active && $size->product?->active;
                $promo->setRelation('size', $buyable ? $size : null);

                return $promo;
            });

        return view('site.home', [
            'menu' => $menu,
            'promotions' => $promotions,
            'sizes' => $catalog->sizeCards($menu),
            'slots' => Reservation::slots(),
        ]);
    }
}
