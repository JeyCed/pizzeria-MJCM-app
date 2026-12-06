@props(['type'])
@php
    $icon = ['favorito' => 'star', 'vegetariano' => 'leaf', 'picante' => 'flame', 'saludable' => 'heart'][$type] ?? 'star';
    $color = ['favorito' => 'bg-queso-400 text-horno-950', 'vegetariano' => 'bg-albahaca-600 text-white', 'picante' => 'bg-tomate-600 text-white', 'saludable' => 'bg-albahaca-100 text-albahaca-800'][$type] ?? 'bg-horno-700 text-white';
    $label = config('pizzeria.badges')[$type] ?? ucfirst($type);
@endphp
<span title="{{ $label }}" class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[0.65rem] font-bold uppercase tracking-wide {{ $color }}">
    <x-icon :name="$icon" class="size-3" /> {{ $label }}
</span>
