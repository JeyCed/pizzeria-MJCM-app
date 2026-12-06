@php
    $banner = config('pizzeria.banner');
    $parts = array_values(array_filter([
        $banner['name'] ?? null,
        $banner['date'] ?? now()->format('d/m/Y'),
        $banner['group'] ?? null,
    ]));
@endphp
{{-- Letrero (carril) superior: nombre ——— fecha ——— grupo. Se configura en config/pizzeria.php --}}
@if (($banner['enabled'] ?? false) && $parts)
    <div {{ $attributes->merge(['class' => 'w-full bg-black/70 text-white ring-1 ring-white/10 backdrop-blur-sm']) }}>
        <p class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-x-3 px-4 py-2 text-center text-xs font-semibold tracking-wide sm:text-sm">
            @foreach ($parts as $i => $part)
                @if ($i > 0)<span aria-hidden="true" class="text-white/40">———</span>@endif
                <span>{{ $part }}</span>
            @endforeach
        </p>
    </div>
@endif
