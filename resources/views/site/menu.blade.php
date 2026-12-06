@use('App\Support\Money')
@php
    $cmBySize = collect(config('pizzeria.sizes_info'))->pluck('cm', 'name');
    $isPizza = ($active['name'] ?? '') === 'Pizzas';
    $title = $active ? 'Menú · '.$active['name'] : 'Menú';
@endphp
<x-layouts.public :title="$title" :description="'Menú de '.config('pizzeria.name').': pizzas, complementos, bebidas, postres y combos. Pide en línea y recoge en sucursal.'">

    <section class="bg-horno-950 pb-8 pt-10 text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <nav aria-label="Migas de pan" class="text-xs font-semibold uppercase tracking-wider text-horno-300">
                <ol class="flex flex-wrap items-center gap-2">
                    <li><a href="{{ route('home') }}" class="hover:text-white">Inicio</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('menu') }}" class="hover:text-white">Menú</a></li>
                    @if ($active)
                        <li aria-hidden="true">/</li>
                        <li class="text-white" aria-current="page">{{ $active['name'] }}</li>
                    @endif
                </ol>
            </nav>
            <h1 class="mt-4 font-display text-5xl font-black tracking-tight sm:text-6xl">Menú</h1>
            <p class="mt-2 max-w-xl text-horno-200">Precios en pesos mexicanos con IVA incluido. Toca <strong class="text-white">+</strong> junto al tamaño que quieras para agregarlo a tu pedido.</p>
        </div>
    </section>

    {{-- Categorías: cada una es su propia dirección (se puede compartir o guardar) --}}
    <div class="sticky top-16 z-30 border-b border-white/10 bg-horno-900/95 backdrop-blur lg:top-20">
        <nav class="mx-auto max-w-7xl px-4 sm:px-6" aria-label="Categorías del menú">
            <ul class="no-scrollbar flex gap-2 overflow-x-auto py-3">
                @foreach ($menu as $category)
                    <li class="shrink-0">
                        <a href="{{ route('menu', $category['slug']) }}" @if ($active && $active['id'] === $category['id']) aria-current="page" @endif
                           class="block rounded-full px-5 py-2 text-sm font-bold uppercase tracking-wider transition {{ $active && $active['id'] === $category['id'] ? 'bg-tomate-600 text-white' : 'bg-white/10 text-horno-100 hover:bg-white/20' }}">{{ $category['name'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>

    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14" aria-label="Productos">
        <noscript><p class="mb-6 rounded-xl bg-queso-300/40 px-4 py-3 text-sm font-medium text-amber-900">Para armar tu pedido en línea necesitas activar JavaScript. También puedes llamarnos al {{ config('pizzeria.phone') }}.</p></noscript>

        @if ($active)
            <ul class="grid gap-5 lg:grid-cols-2">
                @foreach ($active['products'] as $product)
                    <li>
                        <article class="flex h-full gap-4 rounded-3xl bg-white p-4 shadow-sm ring-1 ring-horno-100 sm:gap-6 sm:p-5">
                            <div class="grid h-fit w-28 shrink-0 place-items-center rounded-2xl bg-[radial-gradient(circle_at_50%_45%,#8f111a_0%,#0a0a0a_75%)] p-2 sm:w-40 sm:p-3">
                                <x-food-art :name="$product['name']" :category="$active['name']" class="size-full drop-shadow-xl" />
                            </div>

                            <div class="min-w-0 flex-1">
                                <h2 class="font-display text-xl font-black leading-tight text-horno-950 sm:text-2xl">{{ $product['name'] }}</h2>
                                @if ($product['badges'])
                                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                                        @foreach ($product['badges'] as $badge)<x-site.badge :type="$badge" />@endforeach
                                    </div>
                                @endif
                                @if ($product['description'])
                                    <p class="mt-2 text-sm leading-relaxed text-horno-600">{{ $product['description'] }}</p>
                                @endif

                                <ul class="mt-3 divide-y divide-horno-100 border-t border-horno-100">
                                    @foreach ($product['sizes'] as $size)
                                        <li x-data="{ added: false }" class="flex items-center gap-3 py-2">
                                            <p class="min-w-0 flex-1 text-sm font-semibold text-horno-800">
                                                {{ $size['name'] }}
                                                @if ($isPizza && isset($cmBySize[$size['name']]))<span class="font-normal text-horno-400">({{ $cmBySize[$size['name']] }} cm)</span>@endif
                                            </p>
                                            <p class="font-display text-xl font-black text-tomate-700">{{ Money::format($size['price_cents'] / 100) }}</p>
                                            <button type="button"
                                                    x-on:click="$store.cart.add({ id: {{ $size['id'] }}, name: @js($product['name']), size: @js($size['name']), price_cents: {{ $size['price_cents'] }} }); added = true; setTimeout(() => added = false, 1200)"
                                                    class="grid size-10 shrink-0 place-items-center rounded-full bg-tomate-600 text-white shadow transition hover:bg-tomate-500 active:scale-95"
                                                    aria-label="Agregar {{ $product['name'] }}{{ $size['name'] !== 'Único' ? ', '.$size['name'] : '' }} al pedido">
                                                <x-icon name="plus" class="size-5" x-show="!added" />
                                                <x-icon name="check" class="size-5" x-show="added" x-cloak />
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>

            @if ($isPizza)
                <div class="mt-20">
                    <h2 class="font-display text-3xl font-black text-horno-950 sm:text-4xl">Guía de tamaños</h2>
                    <x-site.size-guide :sizes="$sizes" />
                </div>
            @endif

            <aside class="mt-16 rounded-3xl bg-horno-950 p-6 text-horno-200 sm:p-8" aria-label="Leyenda y notas">
                <h2 class="font-display text-xl font-bold text-white">Etiquetas</h2>
                <ul class="mt-3 flex flex-wrap gap-2">
                    @foreach (array_keys(config('pizzeria.badges')) as $badge)<li><x-site.badge :type="$badge" /></li>@endforeach
                </ul>
                <ul class="mt-6 list-disc space-y-1.5 pl-5 text-sm">
                    <li>Precios en MXN con IVA incluido. Las imágenes son ilustrativas.</li>
                    <li>Pagas al recoger en sucursal: efectivo, tarjeta o transferencia.</li>
                    <li>Si tienes alguna alergia, avísanos al hacer tu pedido: {{ config('pizzeria.phone') }}.</li>
                </ul>
            </aside>
        @else
            <p class="rounded-2xl border-2 border-dashed border-horno-200 px-6 py-14 text-center text-horno-500">Estamos actualizando el menú. Vuelve en unos minutos o llámanos al {{ config('pizzeria.phone') }}.</p>
        @endif
    </section>
</x-layouts.public>
