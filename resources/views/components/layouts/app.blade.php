@props(['title' => null, 'subtitle' => null])
@php
    $user = auth()->user();
    $links = $user?->role === 'admin'
        ? [
            ['admin.orders.index', 'Órdenes', 'admin.orders.index'],
            ['admin.orders.create', 'Nueva orden', 'admin.orders.create'],
            ['admin.orders.history', 'Historial', 'admin.orders.history'],
            ['admin.products.index', 'Productos', 'admin.products.*'],
            ['admin.promotions.index', 'Promociones', 'admin.promotions.*'],
            ['admin.reservations.index', 'Reservaciones', 'admin.reservations.*'],
            ['admin.sales.index', 'Ventas', 'admin.sales.*'],
        ]
        : [
            ['kitchen.board', 'Tablero', 'kitchen.board'],
            ['kitchen.history', 'Entregadas', 'kitchen.history'],
        ];
    $pendingReservations = $user?->role === 'admin'
        ? \App\Models\Reservation::where('status', 'pendiente')->where('reserved_for', '>=', today()->toDateString())->count()
        : 0;
@endphp
<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('pizzeria.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('img/logo-manolo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-masa-50 text-horno-800 antialiased">
    <header class="sticky top-0 z-40 bg-horno-900 text-masa-100 shadow-md" x-data="{ open: false }">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <a href="{{ route('panel') }}" class="flex items-center gap-2.5">
                <x-logo class="h-10 w-10 ring-2 ring-white/20" />
                <span class="font-display text-lg font-semibold leading-none text-white">{{ config('pizzeria.name') }}</span>
            </a>

            <nav class="hidden items-center gap-1 lg:flex" aria-label="Principal">
                @foreach ($links as [$route, $label, $pattern])
                    <a href="{{ route($route) }}"
                       @class([
                           'rounded-lg px-3 py-2 text-sm font-medium transition',
                           'bg-white/10 text-white' => request()->routeIs($pattern),
                           'text-masa-200 hover:bg-white/5 hover:text-white' => ! request()->routeIs($pattern),
                       ])
                       @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}@if ($route === 'admin.reservations.index' && $pendingReservations > 0)<span class="ml-1.5 rounded-full bg-tomate-600 px-1.5 py-0.5 text-[0.65rem] font-bold text-white">{{ $pendingReservations }}</span>@endif</a>
                @endforeach
            </nav>

            <div class="hidden items-center gap-3 lg:flex">
                <div class="text-right leading-tight">
                    <p class="text-sm font-medium text-white">{{ $user?->name }}</p>
                    <p class="text-xs text-masa-300">{{ \App\Enums\Role::tryFrom($user?->role ?? '')?->label() }}</p>
                </div>
                <a href="{{ route('home') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-masa-200 hover:bg-white/10 hover:text-white">Ver sitio</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg px-3 py-2 text-sm font-medium text-masa-200 ring-1 ring-inset ring-white/20 hover:bg-white/10 hover:text-white">Salir</button>
                </form>
            </div>

            <button type="button" class="rounded-lg p-2 text-masa-200 hover:bg-white/10 lg:hidden" x-on:click="open = !open" aria-label="Abrir menú" x-bind:aria-expanded="open">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>

        <div class="border-t border-white/10 px-4 py-3 lg:hidden" x-show="open" x-cloak x-transition>
            <nav class="flex flex-col gap-1" aria-label="Principal móvil">
                @foreach ($links as [$route, $label, $pattern])
                    <a href="{{ route($route) }}" class="rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs($pattern) ? 'bg-white/10 text-white' : 'text-masa-200' }}">{{ $label }}@if ($route === 'admin.reservations.index' && $pendingReservations > 0)<span class="ml-1.5 rounded-full bg-tomate-600 px-1.5 py-0.5 text-[0.65rem] font-bold text-white">{{ $pendingReservations }}</span>@endif</a>
                @endforeach
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="mt-3 flex items-center justify-between border-t border-white/10 pt-3">
                @csrf
                <span class="text-sm text-masa-300">{{ $user?->name }}</span>
                <button type="submit" class="rounded-lg px-3 py-1.5 text-sm font-medium text-white ring-1 ring-inset ring-white/20">Salir</button>
            </form>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8">
        @if ($title)
            <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="font-display text-2xl font-semibold text-horno-900 sm:text-3xl">{{ $title }}</h1>
                    @if ($subtitle)
                        <p class="mt-1 text-sm text-horno-500">{{ $subtitle }}</p>
                    @endif
                </div>
                @isset($actions)
                    <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
                @endisset
            </div>
        @endif

        <x-flash />

        {{ $slot }}
    </main>
</body>
</html>
