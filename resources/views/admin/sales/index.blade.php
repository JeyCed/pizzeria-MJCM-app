@use('App\Support\Money')
<x-layouts.app title="Ventas" subtitle="Solo cuentan las órdenes entregadas.">
    <form method="GET" action="{{ route('admin.sales.index') }}" class="card mb-6 flex flex-wrap items-end gap-4 p-4">
        <div>
            <label for="desde" class="label">Desde</label>
            <input id="desde" name="desde" type="date" value="{{ $from->toDateString() }}" class="input">
        </div>
        <div>
            <label for="hasta" class="label">Hasta</label>
            <input id="hasta" name="hasta" type="date" value="{{ $to->toDateString() }}" class="input">
        </div>
        <button type="submit" class="btn btn-primary">Ver reporte</button>
        <a href="{{ route('admin.sales.index') }}" class="btn btn-ghost">Últimos 7 días</a>
    </form>

    <x-form-errors />

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="card p-5">
            <p class="text-sm font-medium text-horno-500">Ventas del periodo</p>
            <p class="mt-1 font-display text-3xl font-semibold text-tomate-700">{{ Money::format(Money::fromCents($revenueCents)) }}</p>
        </div>
        <div class="card p-5">
            <p class="text-sm font-medium text-horno-500">Órdenes entregadas</p>
            <p class="mt-1 font-display text-3xl font-semibold text-horno-900">{{ $orderCount }}</p>
        </div>
        <div class="card p-5">
            <p class="text-sm font-medium text-horno-500">Ticket promedio</p>
            <p class="mt-1 font-display text-3xl font-semibold text-albahaca-700">{{ Money::format(Money::fromCents($averageCents)) }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[2fr_1fr]">
        <section class="card p-5" aria-labelledby="por-dia">
            <h2 id="por-dia" class="text-lg font-semibold text-horno-900">Ventas por día</h2>

            <div class="mt-5 flex h-56 items-end gap-1 border-b border-horno-200" role="img"
                 aria-label="Gráfica de barras con las ventas de cada día del periodo">
                @foreach ($days as $day)
                    @php $height = $day['revenue_cents'] > 0 ? max(3, round($day['revenue_cents'] / $maxDayCents * 100)) : 0; @endphp
                    <div class="group relative flex h-full min-w-0 flex-1 items-end justify-center">
                        <div class="bar w-full max-w-10 rounded-t-md {{ $day['revenue_cents'] > 0 ? 'bg-tomate-500 group-hover:bg-tomate-700' : '' }}"
                             style="height: {{ $height }}%"
                             title="{{ $day['date']->translatedFormat('d M') }}: {{ Money::format(Money::fromCents($day['revenue_cents'])) }} ({{ $day['orders'] }} órdenes)"></div>
                    </div>
                @endforeach
            </div>
            @if (count($days) <= 14)
                <div class="mt-2 flex gap-1 text-center text-[11px] text-horno-500">
                    @foreach ($days as $day)
                        <span class="min-w-0 flex-1 truncate">{{ $day['date']->translatedFormat('D d') }}</span>
                    @endforeach
                </div>
            @else
                <p class="mt-2 flex justify-between text-xs text-horno-500">
                    <span>{{ $from->translatedFormat('d M Y') }}</span><span>{{ $to->translatedFormat('d M Y') }}</span>
                </p>
            @endif

            <div class="mt-6 overflow-x-auto">
                <table class="min-w-full divide-y divide-horno-100">
                    <thead>
                        <tr><th scope="col" class="th">Día</th><th scope="col" class="th text-right">Órdenes</th><th scope="col" class="th text-right">Ventas</th></tr>
                    </thead>
                    <tbody class="divide-y divide-horno-100">
                        @foreach (array_reverse($days) as $day)
                            <tr>
                                <td class="td">{{ $day['date']->translatedFormat('l d M Y') }}</td>
                                <td class="td text-right">{{ $day['orders'] }}</td>
                                <td class="td text-right font-medium text-horno-900">{{ Money::format(Money::fromCents($day['revenue_cents'])) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="h-fit space-y-6">
        <section class="card p-5" aria-labelledby="pagos">
            <h2 id="pagos" class="text-lg font-semibold text-horno-900">Por forma de pago</h2>
            @if ($byPayment->isEmpty())
                <p class="mt-4 text-sm text-horno-500">Sin ventas en este periodo.</p>
            @else
                <ul class="mt-4 divide-y divide-horno-100">
                    @foreach ($byPayment as $row)
                        <li class="flex items-center justify-between py-2.5 text-sm">
                            <span class="font-medium text-horno-800">{{ \App\Enums\PaymentMethod::tryFrom($row->payment_method)?->label() ?? $row->payment_method }}
                                <span class="font-normal text-horno-400">· {{ $row->orders }} {{ $row->orders == 1 ? 'orden' : 'órdenes' }}</span></span>
                            <span class="font-semibold text-horno-900">{{ Money::format($row->revenue) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card p-5" aria-labelledby="top">
            <h2 id="top" class="text-lg font-semibold text-horno-900">Más vendidos</h2>
            @if ($top->isEmpty())
                <p class="mt-4 text-sm text-horno-500">Sin ventas en este periodo.</p>
            @else
                <ol class="mt-4 space-y-3">
                    @foreach ($top as $i => $row)
                        <li class="flex items-center gap-3">
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-masa-200 text-xs font-bold text-horno-700">{{ $i + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-horno-900">{{ $row->name }}</p>
                                <p class="text-xs text-horno-500">{{ $row->qty }} pzas · {{ Money::format($row->revenue) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
        </div>
    </div>
</x-layouts.app>
