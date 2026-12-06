@php $lateAfter = config('pizzeria.late_after_minutes'); @endphp

@if ($orders->isEmpty())
    <div class="card px-6 py-16 text-center">
        <x-logo class="mx-auto h-14 w-14 opacity-60" />
        <p class="mt-4 font-display text-xl text-horno-800">No hay órdenes en curso</p>
        <p class="mt-1 text-sm text-horno-500">Cuando captures una nueva aparecerá aquí y en la cocina.</p>
        <a href="{{ route('admin.orders.create') }}" class="btn btn-primary mt-6">Capturar una orden</a>
    </div>
@else
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-horno-100">
                <thead class="bg-masa-50">
                    <tr>
                        <th scope="col" class="th">Orden</th>
                        <th scope="col" class="th">Cliente</th>
                        <th scope="col" class="th">Piezas</th>
                        <th scope="col" class="th">Total</th>
                        <th scope="col" class="th">Pago</th>
                        <th scope="col" class="th">Estado</th>
                        <th scope="col" class="th">Tiempo</th>
                        <th scope="col" class="th"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-horno-100">
                    @foreach ($orders as $order)
                        <tr class="hover:bg-masa-50/60">
                            <td class="td font-display text-base font-semibold text-horno-900">
                                <a href="{{ route('admin.orders.show', $order) }}" class="hover:text-tomate-700">{{ $order->number }}</a>
                            </td>
                            <td class="td">
                                {{ $order->customer_label }}
                                @if ($order->isWeb())<span class="badge ml-1 bg-horno-950 text-white">WEB</span>@endif
                                @if ($order->customer_phone)<a href="tel:{{ $order->customer_phone }}" class="block text-xs text-horno-500 hover:text-tomate-700">{{ $order->customer_phone }}</a>@endif
                            </td>
                            <td class="td">{{ $order->pieces }}</td>
                            <td class="td font-semibold text-horno-900">{{ $order->total_label }}</td>
                            <td class="td">{{ $order->payment_method->label() }}</td>
                            <td class="td"><x-status-badge :status="$order->status" /></td>
                            <td class="td text-xs" data-since="{{ $order->created_at->toIso8601String() }}"
                                @if ($order->status->value !== 'terminada') data-late="{{ $lateAfter }}" @endif></td>
                            <td class="td">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.orders.ticket', $order) }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">Ticket</a>
                                    @if ($order->status->value === 'terminada')
                                        <form method="POST" action="{{ route('orders.status', $order) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="entregada">
                                            <button type="submit" class="btn btn-green btn-sm">Entregar</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
