@props(['title' => null, 'description' => null])
@php
    $name = config('pizzeria.name');
    $desc = $description ?? config('pizzeria.tagline').'. Pide en línea, reserva tu mesa y recoge tu pizza recién horneada.';
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Restaurant',
        'name' => $name,
        'description' => $desc,
        'servesCuisine' => 'Pizza',
        'image' => asset('img/fondo-ciudad.jpg'),
        'logo' => asset('img/logo-manolo.png'),
        'telephone' => config('pizzeria.phone'),
        'email' => config('pizzeria.email'),
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => config('pizzeria.address'), 'addressCountry' => 'MX'],
        'openingHours' => config('pizzeria.hours'),
    ];
@endphp
<!DOCTYPE html>
<html lang="es" class="scroll-smooth scroll-pt-24">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0a0a0a">
    <title>{{ $title ? $title.' · ' : '' }}{{ $name }}</title>
    <meta name="description" content="{{ $desc }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $title ? $title.' · ' : '' }}{{ $name }}">
    <meta property="og:description" content="{{ $desc }}">
    <meta property="og:image" content="{{ asset('img/fondo-ciudad.jpg') }}">
    <meta property="og:locale" content="es_MX">
    <link rel="icon" type="image/png" href="{{ asset('img/logo-manolo.png') }}">
    <script type="application/ld+json">@json($schema, JSON_UNESCAPED_UNICODE)</script>
    <script>window.PIZZERIA = @json(['maxQuantity' => config('pizzeria.max_quantity')]);</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-masa-50 text-horno-800 antialiased">
    <a href="#contenido" class="sr-only z-[60] rounded-lg bg-white px-4 py-2 font-semibold text-horno-950 focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Saltar al contenido</a>

    <x-banner />
    <x-site.header />

    <main id="contenido">
        {{ $slot }}
    </main>

    <x-site.footer />
    <x-site.cart />
    <x-site.login-modal />
</body>
</html>
