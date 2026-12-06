<x-layouts.app title="Historial de órdenes" subtitle="Busca por cliente o número, y filtra por estado y fechas.">
    <form method="GET" action="{{ route('admin.orders.history') }}" class="card mb-6 grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr_auto] lg:items-end">
        <div>
            <label for="q" class="label">Buscar</label>
            <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="Cliente o #0042">
        </div>
        <div>
            <label for="estado" class="label">Estado</label>
            <select id="estado" name="estado" class="input">
                <option value="">Todos</option>
                @foreach (\App\Enums\OrderStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(($filters['estado'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="desde" class="label">Desde</label>
            <input id="desde" name="desde" type="date" value="{{ $filters['desde'] ?? '' }}" class="input">
        </div>
        <div>
            <label for="hasta" class="label">Hasta</label>
            <input id="hasta" name="hasta" type="date" value="{{ $filters['hasta'] ?? '' }}" class="input">
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn btn-primary">Filtrar</button>
            <a href="{{ route('admin.orders.history') }}" class="btn btn-ghost">Limpiar</a>
        </div>
    </form>

    @if ($errors->any())
        <x-form-errors />
    @endif

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-horno-100">
                <thead class="bg-masa-50">
                    <tr>
                        <th scope="col" class="th">Orden</th>
                        <th scope="col" class="th">Cliente</th>
                        <th scope="col" class="th">Fecha</th>
                        <th scope="col" class="th">Líneas</th>
                        <th scope="col" class="th">Pago</th>
                        <th scope="col" class="th">Total</th>
                        <th scope="col" class="th">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-horno-100">
                    @forelse ($orders as $order)
                        <tr class="hover:bg-masa-50/60">
                            <td class="td font-display text-base font-semibold text-horno-900">
                                <a href="{{ route('admin.orders.show', $order) }}" class="hover:text-tomate-700">{{ $order->number }}</a>
                            </td>
                            <td class="td">{{ $order->customer_label }}</td>
                            <td class="td whitespace-nowrap">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</td>
                            <td class="td">{{ $order->items_count }}</td>
                            <td class="td">{{ $order->payment_method->label() }}</td>
                            <td class="td font-semibold text-horno-900">{{ $order->total_label }}</td>
                            <td class="td"><x-status-badge :status="$order->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-14 text-center text-sm text-horno-500">No hay órdenes con esos filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">{{ $orders->links() }}</div>
</x-layouts.app>
