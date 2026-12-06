@php
    $editing = $product->exists;
    // Si la validación falló, recuperamos lo que se había escrito; si no, lo que hay en la base de datos.
    $initialSizes = old('sizes') !== null
        ? collect(old('sizes'))->map(fn ($s) => [
            'id' => $s['id'] ?? '',
            'name' => $s['name'] ?? '',
            'price' => $s['price'] ?? '',
            'active' => (bool) ($s['active'] ?? true),
        ])->values()->all()
        : $sizes;
@endphp

<x-layouts.app :title="$editing ? 'Editar producto' : 'Nuevo producto'" subtitle="Define el nombre y los tamaños con su precio.">
    <form method="POST"
          action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}"
          class="mx-auto max-w-3xl space-y-6" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-form-errors />

        <section class="card space-y-5 p-5 sm:p-6" aria-labelledby="datos">
            <h2 id="datos" class="text-lg font-semibold text-horno-900">Datos del producto</h2>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="name" class="label">Nombre</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $product->name) }}" maxlength="80" required class="input" placeholder="Ej. Pizza Maria">
                    @error('name')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="category_id" class="label">Categoría</label>
                    <select id="category_id" name="category_id" required class="input">
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="description" class="label">Descripción <span class="font-normal text-horno-400">(opcional)</span></label>
                <input id="description" name="description" type="text" value="{{ old('description', $product->description) }}" maxlength="200" class="input" placeholder="Ingredientes o detalles que ve el cliente">
                @error('description')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <fieldset>
                <legend class="label">Etiquetas <span class="font-normal text-horno-400">(se muestran en el menú de la página)</span></legend>
                <div class="flex flex-wrap gap-x-5 gap-y-2">
                    @foreach (config('pizzeria.badges') as $key => $label)
                        <label class="flex items-center gap-2 text-sm text-horno-700">
                            <input type="checkbox" name="badges[]" value="{{ $key }}" @checked(in_array($key, (array) old('badges', $product->badges ?? []), true)) class="size-4 rounded border-horno-300 text-tomate-600 focus:ring-tomate-500">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <label class="flex items-center gap-3 text-sm text-horno-700">
                <input type="hidden" name="active" value="0">
                <input type="checkbox" name="active" value="1" @checked((bool) old('active', $product->active)) class="size-4 rounded border-horno-300 text-tomate-600 focus:ring-tomate-500">
                Disponible para tomar órdenes
            </label>
        </section>

        <section class="card p-5 sm:p-6" aria-labelledby="tamanos" x-data="sizesEditor(@js($initialSizes))">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 id="tamanos" class="text-lg font-semibold text-horno-900">Tamaños y precios</h2>
                    <p class="text-sm text-horno-500">Si el producto solo tiene una presentación, deja un único tamaño llamado «Único».</p>
                </div>
                <button type="button" class="btn btn-ghost btn-sm" x-on:click="usePizzaSizes()">Usar Chica / Mediana / Grande</button>
            </div>

            <div class="space-y-3">
                <template x-for="(row, i) in rows" x-bind:key="row.key">
                    <div class="grid grid-cols-[1fr_8rem_auto_auto] items-center gap-2 sm:gap-3">
                        <input type="hidden" x-bind:name="`sizes[${i}][id]`" x-bind:value="row.id">
                        <input type="hidden" x-bind:name="`sizes[${i}][active]`" value="0">

                        <input type="text" x-bind:name="`sizes[${i}][name]`" x-model="row.name" maxlength="40" class="input" placeholder="Nombre (Chica, 6 piezas…)" aria-label="Nombre del tamaño" required>

                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-horno-400">$</span>
                            <input type="number" x-bind:name="`sizes[${i}][price]`" x-model="row.price" min="0.01" max="99999.99" step="0.01" class="input pl-7" placeholder="0.00" aria-label="Precio" required>
                        </div>

                        <label class="flex items-center gap-1.5 text-xs text-horno-600" title="Desmarca para ocultar solo este tamaño">
                            <input type="checkbox" x-bind:name="`sizes[${i}][active]`" value="1" x-model="row.active" class="size-4 rounded border-horno-300 text-tomate-600 focus:ring-tomate-500">
                            Activo
                        </label>

                        <button type="button" x-on:click="removeRow(row)" x-bind:disabled="rows.length === 1" class="rounded-lg p-2 text-horno-400 hover:bg-tomate-50 hover:text-tomate-700 disabled:opacity-30" aria-label="Quitar tamaño">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                        </button>
                    </div>
                </template>
            </div>

            <button type="button" x-on:click="addRow()" class="btn btn-ghost btn-sm mt-4">+ Agregar tamaño</button>
        </section>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('admin.products.index') }}" class="btn btn-ghost">Cancelar</a>
            <button type="submit" class="btn btn-primary">{{ $editing ? 'Guardar cambios' : 'Crear producto' }}</button>
        </div>
    </form>
</x-layouts.app>
