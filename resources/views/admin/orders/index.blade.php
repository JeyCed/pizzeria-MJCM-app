<x-layouts.app title="Órdenes en curso" subtitle="Se actualiza sola cada pocos segundos.">
    <x-slot:actions>
        <x-sound-toggle />
        <x-live-status />
        <a href="{{ route('admin.orders.create') }}" class="btn btn-primary">Nueva orden</a>
    </x-slot:actions>

    <div data-live-url="{{ route('admin.orders.live') }}"
         data-live-every="{{ config('pizzeria.poll_interval_ms') }}"
         data-live-signature="{{ $signature }}"
         data-live-watch="{{ json_encode($watch) }}"
         data-live-label="Lista para entregar:">
        <div data-live-body>
            @include('admin.orders._active')
        </div>
    </div>
</x-layouts.app>
