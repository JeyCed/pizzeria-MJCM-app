<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->with('products.sizes')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.products.index', ['categories' => $categories]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['active' => true]),
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
            'sizes' => [],
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $product = DB::transaction(function () use ($data) {
            $product = Product::create($this->productData($data));
            $this->syncSizes($product, $data['sizes']);

            return $product;
        });

        return redirect()->route('admin.products.index')
            ->with('ok', "Producto «{$product->name}» creado.");
    }

    public function edit(Product $product): View
    {
        $product->load('sizes');

        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
            'sizes' => $product->sizes->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'price' => $s->price,
                'active' => $s->active,
            ])->values()->all(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($product, $data) {
            $product->update($this->productData($data));
            $this->syncSizes($product, $data['sizes']);
        });

        return redirect()->route('admin.products.index')
            ->with('ok', "Producto «{$product->name}» actualizado.");
    }

    /** Activa o desactiva un producto (desactivado = no aparece al capturar órdenes). */
    public function toggle(Product $product): RedirectResponse
    {
        $product->update(['active' => ! $product->active]);

        return redirect()->route('admin.products.index')
            ->with('ok', $product->active
                ? "«{$product->name}» vuelve a estar disponible."
                : "«{$product->name}» ya no aparece al tomar órdenes.");
    }

    /** Las órdenes viejas conservan su nombre y precio (snapshot), así que borrar es seguro. */
    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->name;
        $product->delete();

        return redirect()->route('admin.products.index')->with('ok', "Producto «{$name}» eliminado.");
    }

    private function productData(array $data): array
    {
        return [
            'name' => trim($data['name']),
            'category_id' => (int) $data['category_id'],
            'description' => $data['description'] ?? null,
            'badges' => array_values(array_unique($data['badges'] ?? [])) ?: null,
            'active' => (bool) ($data['active'] ?? true),
        ];
    }

    /**
     * Deja los tamaños del producto exactamente como llegaron del formulario:
     * actualiza los que ya existían, crea los nuevos y borra los que se quitaron.
     */
    private function syncSizes(Product $product, array $rows): void
    {
        $existing = $product->sizes()->get()->keyBy('id');
        $rows = array_values($rows);

        $keepIds = [];
        foreach ($rows as $row) {
            $id = isset($row['id']) ? (int) $row['id'] : 0;
            if ($id && $existing->has($id)) {
                $keepIds[] = $id;
            }
        }

        // 1) Borrar los que ya no vienen en el formulario.
        $product->sizes()->whereNotIn('id', $keepIds ?: [0])->delete();

        // 2) Nombres temporales para poder intercambiar nombres sin chocar con el índice único.
        foreach ($keepIds as $id) {
            $existing[$id]->update(['name' => '~'.$id.'~']);
        }

        // 3) Aplicar los datos reales.
        foreach ($rows as $i => $row) {
            $data = [
                'name' => trim($row['name']),
                'price' => Money::fromCents(Money::toCents($row['price'])),
                'active' => (bool) ($row['active'] ?? true),
                'sort_order' => $i,
            ];

            $id = isset($row['id']) ? (int) $row['id'] : 0;
            if ($id && in_array($id, $keepIds, true)) {
                $existing[$id]->update($data);
            } else {
                $product->sizes()->create($data);
            }
        }
    }
}
