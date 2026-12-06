<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Illuminate\Contracts\View\View;

/** Menú completo: una dirección por categoría (/menu/pizzas, /menu/bebidas…), leída de la base de datos. */
class MenuController extends Controller
{
    public function __invoke(CatalogService $catalog, ?string $category = null): View
    {
        $menu = $catalog->forOrderForm();

        $active = $category === null
            ? ($menu[0] ?? null)
            : collect($menu)->firstWhere('slug', $category);

        abort_if($category !== null && $active === null, 404);

        return view('site.menu', [
            'menu' => $menu,
            'active' => $active,
            'sizes' => $catalog->sizeCards($menu),
        ]);
    }
}
