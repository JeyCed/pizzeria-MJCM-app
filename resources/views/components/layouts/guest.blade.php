@props(['title' => null])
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
<body class="min-h-full text-horno-800 antialiased">
    {{ $slot }}
</body>
</html>
