@use('App\Support\Money')
@php
    $steps = [
        ['pendiente', 'Recibido', 'bag'],
        ['en_preparacion', 'En el horno', 'flame'],
        ['terminada', 'Listo para recoger', 'check'],
        ['entregada', 'Entregado', 'pizza'],
    ];
    $branch = config('pizzeria.branches')[0] ?? ['name' => config('pizzeria.name'), 'address' => config('pizzeria.address')];
@endphp
<x-layouts.public :title="'Pedido '.$order->number" description="Sigue el estado de tu pedido.">
    @if (session('clear_cart'))
        {{-- Pedido enviado: se vacía el carrito del navegador (corre antes de que cargue el módulo de la página). --}}
        <script>try { localStorage.removeItem('pizzeria.cart.v1'); } catch (e) {}</script>
    @endif

    <section class="bg-horno-950 py-14 text-white">
        <div class="mx-auto max-w-3xl px-4 text-center sm:px-6">
            <p class="text-xs font-bold uppercase tracking-[0.25em] text-tomate-400">Gracias, {{ $order->customer_name }}</p>
            <h1 class="mt-2 font-display text-4xl font-black sm:text-5xl">Pedido {{ $order->number }}</h1>
            <p class="mt-3 text-horno-200">Guarda esta página: aquí ves cuándo está listo. Se actualiza sola.</p>
        </div>
    </section>

    <section class="mx-auto max-w-3xl px-4 py-12 sm:px-6" x-data="tracker(@js($statusUrl), @js($order->status->value))">
        <ol class="grid grid-cols-4 gap-2" aria-label="Estado del pedido">
            @foreach ($steps as $i => [$key, $label, $icon])
                <li class="flex flex-col items-center gap-2 text-center">
                    <span class="grid size-14 place-items-center rounded-full ring-4 transition sm:size-16"
                          x-bind:class="step >= {{ $i }} ? 'bg-tomate-600 text-white ring-tomate-200' : 'bg-white text-horno-400 ring-horno-100'">
                        <x-icon :name="$icon" class="size-7" />
                    </span>
                    <span class="text-xs font-bold uppercase tracking-wide sm:text-sm" x-bind:class="step >= {{ $i }} ? 'text-horno-950' : 'text-horno-400'" x-bind:aria-current="step === {{ $i }} ? 'step' : null">{{ $label }}</span>
                </li>
            @endforeach
        </ol>

        <p class="mt-8 rounded-2xl bg-horno-950 px-5 py-4 text-center font-display text-xl font-bold text-white" role="status" aria-live="polite">
            <span x-show="status === 'pendiente'">Recibimos tu pedido. En un momento lo empezamos.</span>
            <span x-show="status === 'en_preparacion'" x-cloak>Tu pizza está en el horno.</span>
            <span x-show="status === 'terminada'" x-cloak>¡Listo! Pasa a recogerlo.</span>
            <span x-show="status === 'entregada'" x-cloak>Pedido entregado. ¡Buen provecho!</span>
        </p>
    </section>

    <section class="mx-auto max-w-3xl px-4 pb-20 sm:px-6">
        <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-horno-100 sm:p-8">
            <h2 class="font-display text-2xl font-bold text-horno-950">Tu pedido</h2>
            <ul class="mt-4 divide-y divide-horno-100">
                @foreach ($order->items as $item)
                    <li class="flex items-start justify-between gap-4 py-3">
                        <div>
                            <p class="font-semibold text-horno-900">{{ $item->quantity }}× {{ $item->product_name }}</p>
                            @if ($item->size_name !== 'Único')<p class="text-sm text-horno-500">{{ $item->size_name }}</p>@endif
                        </div>
                        <p class="font-semibold text-horno-700">{{ Money::format($item->subtotal) }}</p>
                    </li>
                @endforeach
            </ul>
            <p class="mt-4 flex items-baseline justify-between border-t border-horno-200 pt-4">
                <span class="text-sm font-bold uppercase tracking-wider text-horno-500">Total a pagar al recoger ({{ $order->payment_method->label() }})</span>
                <span class="font-display text-3xl font-black text-horno-950">{{ $order->total_label }}</span>
            </p>
            <p class="mt-6 flex items-start gap-3 rounded-2xl bg-masa-100 px-4 py-3 text-sm text-horno-700">
                <x-icon name="pin" class="mt-0.5 size-5 shrink-0 text-tomate-600" />
                <span>Recoge en <strong>{{ $branch['name'] }}</strong>: {{ $branch['address'] }}</span>
            </p>
        </div>
        <p class="mt-8 text-center"><a href="{{ route('home') }}#menu" class="site-btn site-btn-red">Volver al menú</a></p>
    </section>
</x-layouts.public>
