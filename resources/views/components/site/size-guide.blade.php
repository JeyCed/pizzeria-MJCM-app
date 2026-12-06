@props(['sizes'])
@php
    $specs = [
        ['Masa madre', 'Fermentada 48 horas para que sea ligera y fácil de digerir.'],
        ['Mozzarella de calidad', 'Queso que se derrite y estira como debe.'],
        ['Hecha al momento', 'Cada pizza se arma y se hornea cuando la pides.'],
        ['Alérgenos', 'Contienen gluten y lácteos. Pregúntanos por opciones.'],
    ];
@endphp
<ul class="mt-14 flex flex-wrap items-end justify-center gap-x-14 gap-y-12">
    @foreach ($sizes as $i => $size)
        <li class="flex flex-col items-center text-center">
            <div class="grid place-items-end rounded-full bg-horno-950 p-3 shadow-2xl ring-4 ring-tomate-600/80">
                <x-food-art name="Pepperoni" category="Pizzas" class="{{ ['size-28', 'size-40', 'size-52'][$i] ?? 'size-40' }}" />
            </div>
            <h3 class="mt-5 font-display text-2xl font-black text-horno-950">{{ $size['name'] }}</h3>
            <p class="mt-1 text-sm font-medium text-horno-600">{{ $size['cm'] }} cm · {{ $size['slices'] }} rebanadas</p>
            <p class="text-sm text-horno-500">{{ $size['serves'] }}</p>
            @if ($size['from'])
                <p class="mt-2 rounded-full bg-tomate-600 px-4 py-1 text-sm font-bold text-white">Desde {{ $size['from'] }}</p>
            @endif
        </li>
    @endforeach
</ul>

<dl class="mt-16 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach ($specs as [$term, $detail])
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-horno-100">
            <dt class="flex items-center gap-2 font-display text-lg font-bold text-horno-950"><span class="size-2.5 rounded-full bg-tomate-600"></span>{{ $term }}</dt>
            <dd class="mt-1.5 text-sm leading-relaxed text-horno-600">{{ $detail }}</dd>
        </div>
    @endforeach
</dl>
