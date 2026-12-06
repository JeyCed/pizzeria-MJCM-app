@props(['name', 'category' => null])
{{-- Ilustración de la comida. Para usar fotos reales, cambia esta línea por: <img src="{{ asset('img/pizzas/'.Str::slug($name).'.jpg') }}" alt="{{ $name }}" loading="lazy" {{ $attributes }}> --}}
{!! \App\Support\FoodArt::svg($name, $category, $attributes->get('class', '')) !!}
