<x-layouts.app title="Cocina" subtitle="Las órdenes nuevas aparecen solas; no hace falta recargar.">
    <x-slot:actions>
        <x-sound-toggle />
        <x-live-status />
    </x-slot:actions>

    <div data-live-url="{{ route('kitchen.live') }}"
         data-live-every="{{ config('pizzeria.poll_interval_ms') }}"
         data-live-signature="{{ $signature }}"
         data-live-watch="{{ json_encode($watch) }}"
         data-live-label="Nueva orden">
        <div data-live-body>
            @include('kitchen._board')
        </div>
    </div>
</x-layouts.app>
