<x-layouts.app title="Nueva orden" subtitle="Elige los productos y captura el nombre del cliente.">
    @php
        $formOptions = [
            'max' => config('pizzeria.max_quantity'),
            'noteMax' => config('pizzeria.max_note'),
            'currency' => config('pizzeria.currency'),
        ];
    @endphp

    @if ($catalog === [])
        <div class="card px-6 py-14 text-center">
            <p class="font-display text-xl text-horno-800">No hay productos disponibles</p>
            <p class="mt-1 text-sm text-horno-500">Activa o crea productos con sus tamaños para poder tomar órdenes.</p>
            <a href="{{ route('admin.products.index') }}" class="btn btn-primary mt-6">Ir a productos</a>
        </div>
    @else
        <div x-data="orderForm(@js($catalog), @js(old('items', [])), @js(old('customer_name', '')), @js(old('payment_method', '')), @js($formOptions))"
             class="grid items-start gap-6 lg:grid-cols-[1fr_24rem]">

            {{-- ── Menú ─────────────────────────────────────────────── --}}
            <section aria-label="Menú">
                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="flex flex-1 gap-1.5 overflow-x-auto pb-1" role="tablist" aria-label="Categorías">
                        @foreach ($catalog as $category)
                            <button type="button" role="tab"
                                    x-on:click="categoryId = {{ $category['id'] }}; search = ''"
                                    x-bind:aria-selected="(categoryId === {{ $category['id'] }} && search === '') ? 'true' : 'false'"
                                    x-bind:class="(categoryId === {{ $category['id'] }} && search === '') ? 'bg-horno-900 text-white' : 'bg-white text-horno-700 ring-1 ring-inset ring-horno-200 hover:bg-horno-50'"
                                    class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition">
                                {{ $category['name'] }}
                            </button>
                        @endforeach
                    </div>
                    <div class="sm:w-60">
                        <label for="buscar" class="sr-only">Buscar producto</label>
                        <input id="buscar" type="search" x-model="search" class="input" placeholder="Buscar producto…">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <template x-for="product in visibleProducts" x-bind:key="product.id">
                        <article class="card flex flex-col p-4">
                            <h3 class="text-lg font-semibold leading-snug text-horno-900" x-text="product.name"></h3>
                            <p class="mt-1 min-h-10 text-sm text-horno-500" x-text="product.description || ''"></p>

                            <div class="mt-4 grid gap-2" x-bind:class="product.sizes.length > 1 ? 'grid-cols-1' : ''">
                                <template x-for="size in product.sizes" x-bind:key="size.id">
                                    <button type="button" x-on:click="add(product, size)"
                                            class="group flex items-center justify-between gap-3 rounded-xl bg-masa-50 px-3.5 py-2.5 text-left ring-1 ring-inset ring-masa-300 transition hover:bg-tomate-50 hover:ring-tomate-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-tomate-500">
                                        <span class="text-sm font-medium text-horno-800" x-text="size.name === 'Único' ? 'Agregar' : size.name"></span>
                                        <span class="flex items-center gap-2">
                                            <span class="text-sm font-bold text-tomate-700" x-text="money(size.price_cents)"></span>
                                            <span x-show="qtyInCart(size.id) > 0" x-cloak
                                                  class="rounded-full bg-tomate-600 px-2 py-0.5 text-xs font-bold text-white"
                                                  x-text="qtyInCart(size.id)"></span>
                                        </span>
                                    </button>
                                </template>
                            </div>
                        </article>
                    </template>

                    <p x-show="visibleProducts.length === 0" x-cloak class="col-span-full rounded-2xl border-2 border-dashed border-horno-200 px-4 py-12 text-center text-sm text-horno-400">
                        No se encontraron productos.
                    </p>
                </div>
            </section>

            {{-- ── Carrito ──────────────────────────────────────────── --}}
            <form method="POST" action="{{ route('admin.orders.store') }}" x-on:submit="if (!canSubmit) { $event.preventDefault(); return; } submitting = true"
                  class="card sticky top-24 flex max-h-[calc(100vh-7rem)] flex-col overflow-hidden" aria-label="Orden en captura">
                @csrf

                <div class="border-b border-horno-100 px-5 py-4">
                    <h2 class="text-lg font-semibold text-horno-900">Orden</h2>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto px-5 py-4">
                    <x-form-errors />

                    <div class="mb-4">
                        <label for="customer_name" class="label">Nombre del cliente <span class="font-normal text-horno-400">(opcional)</span></label>
                        <input id="customer_name" name="customer_name" type="text" x-model="customer" maxlength="{{ config('pizzeria.max_customer') }}"
                               class="input" placeholder="Ej. María López" autocomplete="off">
                    </div>

                    <p x-show="cart.length === 0" class="rounded-xl bg-masa-50 px-4 py-8 text-center text-sm text-horno-500">
                        Toca un producto del menú para agregarlo.
                    </p>

                    <ul class="space-y-3">
                        <template x-for="(line, i) in cart" x-bind:key="line.sizeId">
                            <li class="rounded-xl bg-masa-50 p-3 ring-1 ring-masa-200">
                                <input type="hidden" x-bind:name="`items[${i}][product_size_id]`" x-bind:value="line.sizeId">
                                <input type="hidden" x-bind:name="`items[${i}][quantity]`" x-bind:value="line.qty">
                                <input type="hidden" x-bind:name="`items[${i}][notes]`" x-bind:value="line.notes">

                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-horno-900" x-text="line.productName"></p>
                                        <p class="text-xs text-horno-500">
                                            <span x-show="line.sizeName !== 'Único'" x-text="line.sizeName + ' · '"></span><span x-text="money(line.priceCents)"></span>
                                        </p>
                                    </div>
                                    <button type="button" x-on:click="remove(line)" class="rounded-lg p-1 text-horno-400 hover:bg-tomate-50 hover:text-tomate-700" x-bind:aria-label="'Quitar ' + line.productName">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                                    </button>
                                </div>

                                <div class="mt-2 flex items-center justify-between gap-3">
                                    <div class="flex items-center rounded-lg bg-white ring-1 ring-inset ring-horno-200">
                                        <button type="button" x-on:click="setQty(line, line.qty - 1)" x-bind:disabled="line.qty <= 1" class="px-3 py-1.5 text-lg leading-none text-horno-600 hover:text-tomate-700 disabled:opacity-30" aria-label="Menos">&minus;</button>
                                        <span class="min-w-8 text-center text-sm font-semibold" x-text="line.qty" aria-live="polite"></span>
                                        <button type="button" x-on:click="setQty(line, line.qty + 1)" x-bind:disabled="line.qty >= max" class="px-3 py-1.5 text-lg leading-none text-horno-600 hover:text-tomate-700 disabled:opacity-30" aria-label="Más">+</button>
                                    </div>
                                    <p class="text-sm font-bold text-horno-900" x-text="money(line.priceCents * line.qty)"></p>
                                </div>

                                <input type="text" x-model="line.notes" x-on:input="trimNote(line)" class="input mt-2 py-1.5 text-xs"
                                       placeholder="Nota (ej. sin cebolla)" x-bind:maxlength="noteMax" x-bind:aria-label="'Nota para ' + line.productName">
                            </li>
                        </template>
                    </ul>
                </div>

                <div class="border-t border-horno-100 bg-masa-50 px-5 py-4">
                    <fieldset class="mb-4">
                        <legend class="label">Forma de pago</legend>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach ($paymentMethods as $method)
                                <label class="cursor-pointer">
                                    <input type="radio" name="payment_method" value="{{ $method['value'] }}" x-model="payment" class="peer sr-only">
                                    <span class="flex items-center justify-center rounded-xl bg-white px-2 py-2.5 text-center text-xs font-semibold text-horno-700 ring-1 ring-inset ring-horno-200 transition peer-checked:bg-horno-900 peer-checked:text-white peer-checked:ring-horno-900 peer-focus-visible:ring-2 peer-focus-visible:ring-tomate-500">{{ $method['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="mb-3 flex items-baseline justify-between">
                        <span class="text-sm text-horno-600"><span x-text="pieces"></span> pieza(s)</span>
                        <span class="font-display text-3xl font-semibold text-horno-900" x-text="money(totalCents)"></span>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-full" x-bind:disabled="!canSubmit">
                        <span x-show="!submitting">Enviar a cocina</span>
                        <span x-show="submitting" x-cloak>Enviando…</span>
                    </button>
                </div>
            </form>
        </div>
    @endif
</x-layouts.app>
