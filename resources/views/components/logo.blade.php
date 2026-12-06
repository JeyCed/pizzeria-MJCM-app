@props(['alt' => ''])
{{-- Logo de la pizzería: public/img/logo-manolo.png (recortado en círculo, fondo transparente).
     Se usa como <x-logo class="h-10 w-10" />; para cambiarlo en todo el sistema reemplaza ese archivo. --}}
<img src="{{ asset('img/logo-manolo.png') }}" alt="{{ $alt }}" {{ $attributes->merge(['class' => 'rounded-full object-cover']) }}>
