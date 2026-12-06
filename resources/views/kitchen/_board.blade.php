@php
    $columns = [
        ['pendiente', 'Pendientes', 'bg-queso-400'],
        ['en_preparacion', 'En preparación', 'bg-tomate-500'],
        ['terminada', 'Listas para entregar', 'bg-albahaca-500'],
    ];
    $lateAfter = config('pizzeria.late_after_minutes');
@endphp

<div class="grid gap-6 lg:grid-cols-3">
    @foreach ($columns as [$value, $heading, $dot])
        @php $list = $orders->filter(fn ($o) => $o->status->value === $value); @endphp

        <section aria-labelledby="col-{{ $value }}">
            <h2 id="col-{{ $value }}" class="mb-3 flex items-center justify-between rounded-xl bg-white px-4 py-3 shadow-sm ring-1 ring-horno-100">
                <span class="flex items-center gap-2.5 text-lg font-semibold text-horno-900">
                    <span class="size-3 rounded-full {{ $dot }}"></span>{{ $heading }}
                </span>
                <span class="rounded-full bg-horno-100 px-2.5 py-0.5 text-sm font-bold text-horno-700">{{ $list->count() }}</span>
            </h2>

            <div class="space-y-4">
                @forelse ($list as $order)
                    <article class="card overflow-hidden" data-order="{{ $order->number }}">
                        <header class="flex items-start justify-between gap-3 border-b border-horno-100 bg-masa-50 px-4 py-3">
                            <div class="min-w-0">
                                <p class="flex items-center gap-2 font-display text-2xl font-semibold leading-none text-horno-900">{{ $order->number }}@if ($order->isWeb())<span class="badge bg-horno-950 text-white">WEB</span>@endif</p>
                                <p class="mt-1 truncate text-sm font-medium text-horno-600">{{ $order->customer_label }}</p>
                            </div>
                            <p class="shrink-0 text-xs text-horno-500"
                               data-since="{{ $order->created_at->toIso8601String() }}"
                               @if ($value !== 'terminada') data-late="{{ $lateAfter }}" @endif></p>
                        </header>

                        <ul class="divide-y divide-horno-100 px-4">
                            @foreach ($order->items as $item)
                                <li class="py-3">
                                    <div class="flex items-baseline gap-3">
                                        <span class="min-w-9 text-2xl font-bold text-tomate-700">{{ $item->quantity }}×</span>
                                        <div>
                                            <p class="text-base font-semibold leading-snug text-horno-900">{{ $item->product_name }}</p>
                                            @if ($item->size_name !== 'Único')
                                                <p class="text-sm font-medium text-albahaca-700">{{ $item->size_name }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    @if ($item->notes)
                                        <p class="mt-2 rounded-lg bg-queso-300/30 px-3 py-1.5 text-sm font-medium text-amber-900">Nota: {{ $item->notes }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>

                        @if ($order->status->next())
                            <form method="POST" action="{{ route('orders.status', $order) }}" class="p-4 pt-1">
                                @csrf
                                <input type="hidden" name="status" value="{{ $order->status->next()->value }}">
                                <button type="submit" class="btn btn-lg w-full {{ $value === 'terminada' ? 'btn-green' : 'btn-primary' }}">
                                    {{ $order->status->actionLabel() }}
                                </button>
                            </form>
                        @endif
                    </article>
                @empty
                    <p class="rounded-2xl border-2 border-dashed border-horno-200 px-4 py-10 text-center text-sm text-horno-400">Sin órdenes aquí</p>
                @endforelse
            </div>
        </section>
    @endforeach
</div>
