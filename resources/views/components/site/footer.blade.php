@php
    $branches = config('pizzeria.branches');
    $social = array_filter(config('pizzeria.social'));
    $wa = preg_replace('/\D+/', '', (string) config('pizzeria.whatsapp'));
@endphp
<footer class="bg-horno-950 text-horno-200">
    <div class="h-1.5 bg-tomate-600"></div>
    <div class="mx-auto grid max-w-7xl gap-12 px-4 py-14 sm:px-6 md:grid-cols-2 lg:grid-cols-4">
        <div>
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <x-logo class="size-16 ring-2 ring-tomate-600" />
                <span class="font-display text-2xl font-black text-white">{{ config('pizzeria.name') }}</span>
            </a>
            <p class="mt-4 max-w-xs text-sm leading-relaxed">{{ config('pizzeria.tagline') }}. Hecha a mano todos los días.</p>
        </div>

        <div id="contacto" class="scroll-mt-24">
            <h2 class="font-display text-lg font-bold text-white">Contacto</h2>
            <ul class="mt-4 space-y-3 text-sm">
                <li><a href="tel:{{ preg_replace('/\D+/', '', config('pizzeria.phone')) }}" class="flex items-center gap-3 hover:text-white"><x-icon name="phone" class="size-5 text-tomate-500" /> {{ config('pizzeria.phone') }}</a></li>
                @if ($wa)
                    <li><a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="flex items-center gap-3 hover:text-white"><x-icon name="whatsapp" class="size-5 text-tomate-500" /> WhatsApp</a></li>
                @endif
                <li><a href="mailto:{{ config('pizzeria.email') }}" class="flex items-center gap-3 hover:text-white"><x-icon name="mail" class="size-5 text-tomate-500" /> {{ config('pizzeria.email') }}</a></li>
                <li class="flex items-start gap-3"><x-icon name="clock" class="size-5 shrink-0 text-tomate-500" /> {{ config('pizzeria.hours') }}</li>
            </ul>
        </div>

        <div id="sucursales" class="scroll-mt-24 lg:col-span-1">
            <h2 class="font-display text-lg font-bold text-white">Sucursales</h2>
            <ul class="mt-4 space-y-5 text-sm">
                @foreach ($branches as $branch)
                    <li class="flex items-start gap-3">
                        <x-icon name="pin" class="mt-0.5 size-5 shrink-0 text-tomate-500" />
                        <div>
                            <p class="font-semibold text-white">{{ $branch['name'] }}</p>
                            <p>{{ $branch['address'] }}</p>
                            <p class="text-horno-400">{{ $branch['hours'] }}</p>
                            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($branch['address']) }}" target="_blank" rel="noopener" class="mt-1 inline-block text-xs font-semibold uppercase tracking-wider text-tomate-400 hover:text-tomate-300">Ver en el mapa</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        <div>
            <h2 class="font-display text-lg font-bold text-white">Síguenos</h2>
            <ul class="mt-4 flex gap-3">
                @foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok'] as $key => $label)
                    @if (! empty($social[$key]))
                        <li>
                            <a href="{{ $social[$key] }}" target="_blank" rel="noopener" aria-label="{{ $label }}"
                               class="grid size-11 place-items-center rounded-full bg-white/10 text-white transition hover:bg-tomate-600">
                                <x-icon :name="$key" />
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>
            <p class="mt-6 text-sm">¿Trabajas aquí?</p>
            <a href="{{ route('login') }}" x-data x-on:click.prevent="$store.ui.login = true" class="text-sm font-semibold text-white underline decoration-tomate-600 underline-offset-4 hover:text-tomate-400">Acceso del personal</a>
        </div>
    </div>

    <div class="border-t border-white/10 px-4 pb-24 pt-5 text-center text-xs text-horno-500 lg:pb-5">
        &copy; {{ now()->year }} {{ config('pizzeria.name') }}. Todos los derechos reservados.
    </div>
</footer>
