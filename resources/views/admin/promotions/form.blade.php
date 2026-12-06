@php $editing = $promotion->exists; @endphp
<x-layouts.app :title="$editing ? 'Editar promoción' : 'Nueva promoción'" subtitle="Se muestra en la página pública. Si la enlazas a un producto, el cliente podrá agregarla al carrito.">
    <form method="POST" action="{{ $editing ? route('admin.promotions.update', $promotion) : route('admin.promotions.store') }}"
          class="mx-auto max-w-3xl space-y-6" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-form-errors />

        <section class="card space-y-5 p-5 sm:p-6">
            <div class="grid gap-5 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label for="title" class="label">Título</label>
                    <input id="title" name="title" type="text" required maxlength="80" value="{{ old('title', $promotion->title) }}" class="input" placeholder="Ej. Combo familiar">
                    @error('title')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="tag" class="label">Etiqueta <span class="font-normal text-horno-400">(opcional)</span></label>
                    <input id="tag" name="tag" type="text" maxlength="24" value="{{ old('tag', $promotion->tag) }}" class="input" placeholder="Ej. 2x1">
                    @error('tag')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="description" class="label">Descripción <span class="font-normal text-horno-400">(opcional)</span></label>
                <textarea id="description" name="description" rows="3" maxlength="240" class="input" placeholder="Qué incluye y condiciones">{{ old('description', $promotion->description) }}</textarea>
                @error('description')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="product_size_id" class="label">Producto que se agrega al carrito <span class="font-normal text-horno-400">(opcional)</span></label>
                <select id="product_size_id" name="product_size_id" class="input">
                    <option value="">Ninguno: promoción solo informativa</option>
                    @foreach ($sizes as $size)
                        <option value="{{ $size->id }}" @selected((int) old('product_size_id', $promotion->product_size_id) === $size->id)>
                            {{ $size->product->name }}{{ $size->name !== 'Único' ? ' · '.$size->name : '' }} — {{ $size->price_label }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-xs text-horno-500">Para un paquete a precio fijo, crea primero el producto en «Productos» (por ejemplo en la categoría Combos) y elígelo aquí.</p>
                @error('product_size_id')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="sort_order" class="label">Orden</label>
                    <input id="sort_order" name="sort_order" type="number" min="0" max="999" value="{{ old('sort_order', $promotion->sort_order ?? 0) }}" class="input">
                    <p class="mt-1.5 text-xs text-horno-500">Las de número menor salen primero.</p>
                    @error('sort_order')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-3 self-end pb-2 text-sm text-horno-700">
                    <input type="hidden" name="active" value="0">
                    <input type="checkbox" name="active" value="1" @checked((bool) old('active', $promotion->active)) class="size-4 rounded border-horno-300 text-tomate-600 focus:ring-tomate-500">
                    Visible en la página
                </label>
            </div>
        </section>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('admin.promotions.index') }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-primary">{{ $editing ? 'Guardar cambios' : 'Crear promoción' }}</button>
        </div>
    </form>
</x-layouts.app>
