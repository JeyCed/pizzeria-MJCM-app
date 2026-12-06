<x-layouts.app title="Promociones" subtitle="Lo que se muestra en la sección «Promociones» de la página pública.">
    <x-slot:actions>
        <a href="{{ route('admin.promotions.create') }}" class="btn btn-primary">Nueva promoción</a>
    </x-slot:actions>

    @if ($promotions->isEmpty())
        <div class="card px-6 py-16 text-center">
            <p class="font-display text-xl text-horno-800">Todavía no hay promociones</p>
            <p class="mt-1 text-sm text-horno-500">Crea la primera y aparecerá en la página.</p>
        </div>
    @else
        <div class="card divide-y divide-horno-100 overflow-hidden">
            @foreach ($promotions as $promotion)
                <div class="flex flex-col gap-3 px-5 py-4 md:flex-row md:items-center md:justify-between {{ $promotion->active ? '' : 'bg-horno-50/70' }}">
                    <div class="min-w-0 md:w-1/2">
                        <p class="flex flex-wrap items-center gap-2 font-semibold {{ $promotion->active ? 'text-horno-900' : 'text-horno-400' }}">
                            {{ $promotion->title }}
                            @if ($promotion->tag)<span class="badge bg-tomate-100 text-tomate-800">{{ $promotion->tag }}</span>@endif
                            @unless ($promotion->active)<span class="badge bg-horno-100 text-horno-500">Oculta</span>@endunless
                        </p>
                        @if ($promotion->description)<p class="mt-0.5 truncate text-sm text-horno-500">{{ $promotion->description }}</p>@endif
                        <p class="mt-1 text-xs text-horno-500">
                            @if ($promotion->size)
                                Botón «Pedir»: {{ $promotion->size->product->name }}@if ($promotion->size->name !== 'Único') ({{ $promotion->size->name }})@endif · {{ $promotion->size->price_label }}
                            @else
                                Solo informativa (sin botón de compra)
                            @endif
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <a href="{{ route('admin.promotions.edit', $promotion) }}" class="btn btn-ghost btn-sm">Editar</a>
                        <form method="POST" action="{{ route('admin.promotions.toggle', $promotion) }}">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-sm">{{ $promotion->active ? 'Ocultar' : 'Mostrar' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.promotions.destroy', $promotion) }}" onsubmit="return confirm('¿Eliminar «{{ addslashes($promotion->title) }}»?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-layouts.app>
