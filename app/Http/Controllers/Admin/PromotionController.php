<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PromotionRequest;
use App\Models\Promotion;
use App\Models\ProductSize;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class PromotionController extends Controller
{
    public function index(): View
    {
        return view('admin.promotions.index', [
            'promotions' => Promotion::query()->with('size.product')->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.promotions.form', [
            'promotion' => new Promotion(['active' => true, 'sort_order' => 0]),
            'sizes' => $this->sizeOptions(),
        ]);
    }

    public function store(PromotionRequest $request): RedirectResponse
    {
        $promotion = Promotion::create($this->payload($request->validated()));

        return redirect()->route('admin.promotions.index')->with('ok', "Promoción «{$promotion->title}» creada.");
    }

    public function edit(Promotion $promotion): View
    {
        return view('admin.promotions.form', [
            'promotion' => $promotion,
            'sizes' => $this->sizeOptions(),
        ]);
    }

    public function update(PromotionRequest $request, Promotion $promotion): RedirectResponse
    {
        $promotion->update($this->payload($request->validated()));

        return redirect()->route('admin.promotions.index')->with('ok', "Promoción «{$promotion->title}» actualizada.");
    }

    public function toggle(Promotion $promotion): RedirectResponse
    {
        $promotion->update(['active' => ! $promotion->active]);

        return back()->with('ok', $promotion->active ? 'Promoción visible en la página.' : 'Promoción oculta de la página.');
    }

    public function destroy(Promotion $promotion): RedirectResponse
    {
        $promotion->delete();

        return redirect()->route('admin.promotions.index')->with('ok', "Promoción «{$promotion->title}» eliminada.");
    }

    /** Un checkbox sin marcar no viaja en el formulario: se interpreta como «inactiva». */
    private function payload(array $data): array
    {
        $data['active'] = (bool) ($data['active'] ?? false);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['product_size_id'] = $data['product_size_id'] ?? null;

        return $data;
    }

    /** @return \Illuminate\Support\Collection<int, ProductSize> */
    private function sizeOptions()
    {
        return ProductSize::query()
            ->with('product:id,name,category_id')
            ->whereHas('product')
            ->get()
            ->sortBy(fn ($s) => $s->product->name.' '.$s->sort_order)
            ->values();
    }
}
