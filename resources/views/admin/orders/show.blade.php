<x-layouts.app :title="'Orden '.$order->number" :subtitle="'Cliente: '.$order->customer_label.($order->customer_phone ? ' · Tel. '.$order->customer_phone : '').' · Pago: '.$order->payment_method->label().($order->isWeb() ? ' · Pedido web' : '')">
    <x-slot:actions>
        <a href="{{ route('admin.orders.ticket', $order) }}" target="_blank" rel="noopener" class="btn btn-ghost">Imprimir ticket</a>
        @if ($order->status->value === 'terminada')
            <form method="POST" action="{{ route('orders.status', $order) }}">
                @csrf
                <input type="hidden" name="status" value="entregada">
                <button type="submit" class="btn btn-green">Marcar como entregada</button>
            </form>
        @endif
    </x-slot:actions>

    <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <section class="card overflow-hidden" aria-labelledby="detalle">
            <div class="flex items-center justify-between border-b border-horno-100 px-5 py-4">
                <h2 id="detalle" class="text-lg font-semibold text-horno-900">Detalle</h2>
                <x-status-badge :status="$order->status" />
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-horno-100">
                    <thead class="bg-masa-50">
                        <tr>
                            <th scope="col" class="th">Producto</th>
                            <th scope="col" class="th text-right">Cant.</th>
                            <th scope="col" class="th text-right">Precio</th>
                            <th scope="col" class="th text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-horno-100">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="td">
                                    <p class="font-medium text-horno-900">{{ $item->product_name }}
                                        @if ($item->size_name !== 'Único')<span class="font-normal text-horno-500">· {{ $item->size_name }}</span>@endif
                                    </p>
                                    @if ($item->notes)<p class="mt-0.5 text-xs text-amber-800">Nota: {{ $item->notes }}</p>@endif
                                </td>
                                <td class="td text-right">{{ $item->quantity }}</td>
                                <td class="td text-right">{{ $item->unit_price_label }}</td>
                                <td class="td text-right font-medium text-horno-900">{{ $item->subtotal_label }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-masa-50">
                            <td colspan="3" class="px-4 py-4 text-right text-sm font-semibold text-horno-700">Total</td>
                            <td class="px-4 py-4 text-right font-display text-xl font-semibold text-horno-900">{{ $order->total_label }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <aside class="card h-fit p-5" aria-labelledby="linea">
            <h2 id="linea" class="text-lg font-semibold text-horno-900">Línea de tiempo</h2>
            <ol class="mt-4 space-y-4 border-l-2 border-horno-100 pl-5">
                @foreach ([
                    ['Capturada', $order->created_at],
                    ['Empezó a prepararse', $order->started_at],
                    ['Lista para entregar', $order->finished_at],
                    ['Entregada', $order->delivered_at],
                ] as [$label, $when])
                    <li class="relative">
                        <span class="absolute -left-[1.6rem] top-1 size-3 rounded-full {{ $when ? 'bg-albahaca-500' : 'bg-horno-200' }}"></span>
                        <p class="text-sm font-medium {{ $when ? 'text-horno-900' : 'text-horno-400' }}">{{ $label }}</p>
                        <p class="text-xs text-horno-500">{{ $when ? $when->translatedFormat('d M Y, H:i') : 'Pendiente' }}</p>
                    </li>
                @endforeach
            </ol>
            @if ($order->user)
                <p class="mt-5 border-t border-horno-100 pt-4 text-xs text-horno-500">Capturada por {{ $order->user->name }}</p>
            @endif
        </aside>
    </div>

    <p class="mt-6"><a href="{{ route('admin.orders.history') }}" class="text-sm font-medium text-tomate-700 hover:underline">&larr; Volver al historial</a></p>
</x-layouts.app>
