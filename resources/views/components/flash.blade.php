{{-- Mensajes de éxito / error que vienen de redirect()->with('ok'|'error', ...) --}}
@foreach (['ok' => 'bg-albahaca-100 text-albahaca-800 ring-albahaca-200', 'error' => 'bg-tomate-50 text-tomate-800 ring-tomate-200'] as $key => $classes)
    @if (session($key))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 7000)" x-transition.opacity
             class="mb-5 flex items-start justify-between gap-4 rounded-xl px-4 py-3 text-sm font-medium ring-1 ring-inset {{ $classes }}" role="alert">
            <span>{{ session($key) }}</span>
            <button type="button" x-on:click="show = false" class="shrink-0 opacity-60 hover:opacity-100" aria-label="Cerrar">&times;</button>
        </div>
    @endif
@endforeach
