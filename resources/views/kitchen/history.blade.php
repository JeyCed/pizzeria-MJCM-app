<x-layouts.app title="Órdenes entregadas" subtitle="Lo último que salió de la cocina.">
    @if ($orders->isEmpty())
        <div class="card px-6 py-14 text-center text-horno-500">Todavía no hay órdenes entregadas.</div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($orders as $order)
                <article class="card p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-display text-xl font-semibold text-horno-900">{{ $order->number }}</p>
                            <p class="text-sm text-horno-600">{{ $order->customer_label }}</p>
                        </div>
                        <p class="text-right text-xs text-horno-500">
                            {{ $order->delivered_at?->translatedFormat('d M, H:i') }}
                        </p>
                    </div>
                    <ul class="mt-3 space-y-1 text-sm text-horno-700">
                        @foreach ($order->items as $item)
                            <li>{{ $item->quantity }}× {{ $item->product_name }}@if ($item->size_name !== 'Único') <span class="text-horno-400">({{ $item->size_name }})</span>@endif</li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>

        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</x-layouts.app>
