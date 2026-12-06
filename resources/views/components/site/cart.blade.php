@php
    // Si el servidor rechazó el pedido, el carrito se vuelve a abrir mostrando el motivo.
    $cartErrors = collect($errors->getMessages())
        ->filter(fn ($messages, $key) => in_array($key, ['customer_name', 'customer_phone', 'payment_method', 'website', 'items'], true) || str_starts_with($key, 'items.'))
        ->flatten()
        ->unique()
        ->values();
    $methods = \App\Enums\PaymentMethod::options();
    $payment = old('payment_method', 'efectivo');
@endphp
{{-- Barra fija del carrito en el celular --}}
<div x-data x-show="$store.cart.count > 0 && !$store.cart.open" x-cloak x-transition
     class="fixed inset-x-0 bottom-0 z-40 p-3 lg:hidden" style="padding-bottom: max(0.75rem, env(safe-area-inset-bottom))">
    <button type="button" x-on:click="$store.cart.open = true"
            class="flex w-full items-center justify-between rounded-2xl bg-tomate-600 px-5 py-4 text-base font-bold text-white shadow-2xl shadow-black/40 active:bg-tomate-700">
        <span class="flex items-center gap-3">
            <span class="grid size-7 place-items-center rounded-full bg-white text-sm font-black text-tomate-700" x-text="$store.cart.count"></span>
            Ver mi pedido
        </span>
        <span x-text="$store.cart.money($store.cart.totalCents)"></span>
    </button>
</div>

<div x-data x-init="@if ($cartErrors->isNotEmpty()) $store.cart.open = true @endif"
     x-effect="document.body.classList.toggle('overflow-hidden', $store.cart.open)"
     x-on:keydown.escape.window="$store.cart.open = false"
     class="fixed inset-0 z-50" x-bind:class="{ 'pointer-events-none': !$store.cart.open }"
     role="dialog" aria-modal="true" aria-labelledby="cart-title" x-bind:aria-hidden="!$store.cart.open">

    <div x-show="$store.cart.open" x-cloak x-transition.opacity.duration.200ms x-on:click="$store.cart.open = false" class="absolute inset-0 bg-black/70"></div>

    <aside x-show="$store.cart.open" x-cloak
           x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
           x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
           class="absolute right-0 top-0 flex h-full w-full max-w-md flex-col bg-masa-50 shadow-2xl">

        <div class="flex items-center justify-between bg-horno-950 px-5 py-4 text-white">
            <h2 id="cart-title" class="flex items-center gap-2.5 font-display text-2xl font-black">
                <x-icon name="bag" /> Tu pedido
            </h2>
            <button type="button" x-on:click="$store.cart.open = false" class="rounded-full p-2 hover:bg-white/10" aria-label="Cerrar carrito">
                <x-icon name="x" />
            </button>
        </div>

        {{-- Carrito vacío --}}
        <div x-show="$store.cart.items.length === 0" x-cloak class="flex flex-1 flex-col items-center justify-center gap-4 p-8 text-center">
            <x-food-art name="Margherita" category="Pizzas" class="size-36 opacity-90" />
            <p class="font-display text-2xl font-bold text-horno-900">Tu carrito está vacío</p>
            <p class="text-sm text-horno-500">Elige tu pizza favorita del menú y agrégala aquí.</p>
            <a href="{{ route('home') }}#menu" x-on:click="$store.cart.open = false" class="site-btn site-btn-red">Ver el menú</a>
        </div>

        <form method="POST" action="{{ route('shop.order') }}" x-show="$store.cart.items.length > 0" x-cloak
              x-data="{ sending: false }" x-on:submit="sending = true" x-on:pageshow.window="sending = false"
              class="flex min-h-0 flex-1 flex-col">
            @csrf

            <div class="flex-1 space-y-6 overflow-y-auto p-5">
                @if ($cartErrors->isNotEmpty())
                    <div class="rounded-xl bg-tomate-50 px-4 py-3 text-sm text-tomate-800 ring-1 ring-inset ring-tomate-200" role="alert">
                        <ul class="list-disc space-y-0.5 pl-5">
                            @foreach ($cartErrors as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <ul class="divide-y divide-horno-200">
                    <template x-for="(item, i) in $store.cart.items" x-bind:key="item.id">
                        <li class="flex items-start gap-3 py-4">
                            <input type="hidden" x-bind:name="'items[' + i + '][product_size_id]'" x-bind:value="item.id">
                            <input type="hidden" x-bind:name="'items[' + i + '][quantity]'" x-bind:value="item.qty">

                            <div class="min-w-0 flex-1">
                                <p class="font-semibold leading-snug text-horno-900" x-text="item.name"></p>
                                <p class="text-sm text-horno-500" x-show="item.size && item.size !== 'Único'" x-text="item.size"></p>
                                <p class="mt-1 text-sm font-bold text-tomate-700" x-text="$store.cart.money(item.price_cents * item.qty)"></p>
                            </div>

                            <div class="flex items-center gap-1 rounded-full bg-white p-1 ring-1 ring-horno-200">
                                <button type="button" x-on:click="$store.cart.setQty(item.id, item.qty - 1)" class="grid size-8 place-items-center rounded-full hover:bg-horno-100" x-bind:aria-label="'Quitar una ' + item.name"><x-icon name="minus" class="size-4" /></button>
                                <span class="w-6 text-center text-sm font-bold" x-text="item.qty" aria-live="polite"></span>
                                <button type="button" x-on:click="$store.cart.setQty(item.id, item.qty + 1)" class="grid size-8 place-items-center rounded-full hover:bg-horno-100" x-bind:aria-label="'Agregar una ' + item.name"><x-icon name="plus" class="size-4" /></button>
                            </div>

                            <button type="button" x-on:click="$store.cart.remove(item.id)" class="rounded-full p-2 text-horno-400 hover:bg-tomate-50 hover:text-tomate-700" x-bind:aria-label="'Eliminar ' + item.name"><x-icon name="x" class="size-4" /></button>
                        </li>
                    </template>
                </ul>

                <fieldset class="space-y-4">
                    <legend class="font-display text-lg font-bold text-horno-900">¿A nombre de quién?</legend>
                    <div>
                        <label for="customer_name" class="site-label">Nombre</label>
                        <input id="customer_name" name="customer_name" type="text" required minlength="2" maxlength="{{ config('pizzeria.max_customer') }}"
                               autocomplete="name" value="{{ old('customer_name') }}" class="site-input">
                    </div>
                    <div>
                        <label for="customer_phone" class="site-label">Teléfono (10 dígitos)</label>
                        <input id="customer_phone" name="customer_phone" type="tel" inputmode="numeric" required maxlength="16"
                               autocomplete="tel-national" placeholder="55 1234 5678" value="{{ old('customer_phone') }}" class="site-input">
                    </div>
                    {{-- Campo trampa para robots: las personas no lo ven. --}}
                    <div class="absolute -left-[9999px]" aria-hidden="true">
                        <label for="website">No llenar este campo</label>
                        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="font-display text-lg font-bold text-horno-900">Pagas al recoger</legend>
                    <div class="mt-3 grid grid-cols-3 gap-2">
                        @foreach ($methods as $method)
                            <label class="cursor-pointer">
                                <input type="radio" name="payment_method" value="{{ $method['value'] }}" class="peer sr-only" @checked($payment === $method['value'])>
                                <span class="block rounded-xl bg-white px-2 py-3 text-center text-sm font-semibold text-horno-700 ring-1 ring-inset ring-horno-200 transition peer-checked:bg-horno-950 peer-checked:text-white peer-checked:ring-horno-950 peer-focus-visible:ring-2 peer-focus-visible:ring-tomate-600">{{ $method['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-3 text-xs text-horno-500">No se cobra nada en línea. Recoge tu pedido en {{ config('pizzeria.branches')[0]['name'] ?? 'la sucursal' }}: {{ config('pizzeria.branches')[0]['address'] ?? config('pizzeria.address') }}.</p>
                </fieldset>
            </div>

            <div class="border-t border-horno-200 bg-white p-5">
                <div class="mb-4 flex items-baseline justify-between">
                    <span class="text-sm font-semibold uppercase tracking-wider text-horno-500">Total</span>
                    <span class="font-display text-3xl font-black text-horno-950" x-text="$store.cart.money($store.cart.totalCents)"></span>
                </div>
                <button type="submit" x-bind:disabled="sending" class="site-btn site-btn-red w-full !py-4 text-base">
                    <span x-show="!sending">Enviar pedido</span>
                    <span x-show="sending" x-cloak>Enviando…</span>
                </button>
                <button type="button" x-on:click="$store.cart.clear()" class="mt-3 w-full text-center text-sm font-medium text-horno-500 underline hover:text-tomate-700">Vaciar carrito</button>
            </div>
        </form>
    </aside>
</div>
