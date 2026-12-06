@use('App\Support\Money')
@php
    $name = config('pizzeria.name');
    [$first, $rest] = array_pad(explode(' ', $name, 2), 2, '');
    $icons = ['Pizzas' => 'pizza', 'Complementos' => 'sticks', 'Bebidas' => 'cup', 'Postres' => 'cone', 'Combos' => 'gift'];
    $firstCategory = $menu[0]['id'] ?? 0;
    $maxParty = (int) config('pizzeria.reservations.max_party');
    $today = now()->toDateString();
    $lastDay = now()->addDays((int) config('pizzeria.reservations.days_ahead'))->toDateString();
    $values = [
        ['flame', 'Horno de leña', 'Masa crujiente por fuera y esponjosa por dentro, con ese sabor ahumado que no se logra en otro horno.'],
        ['leaf', 'Ingredientes frescos', 'Verduras, quesos y salsas preparados cada día. Nada de atajos.'],
        ['users', 'Para compartir', 'Mesas para familia y amigos, y pedidos listos para llevar a casa.'],
    ];
@endphp
<x-layouts.public>

    {{-- ── Portada ───────────────────────────────────────────────────────── --}}
    <section class="relative isolate overflow-hidden bg-horno-950 text-white" aria-labelledby="titulo-portada">
        <img src="{{ asset('img/fondo-ciudad.jpg') }}" alt="" class="hero-photo absolute inset-0 -z-20 h-full w-full object-cover" fetchpriority="high">
        <div class="absolute inset-0 -z-10 bg-gradient-to-b from-horno-950/75 via-horno-950/50 to-horno-950"></div>
        <div class="absolute inset-0 -z-10 bg-tomate-700/30 mix-blend-multiply"></div>

        <x-food-art name="Pepperoni" category="Pizzas" class="spin-slow pointer-events-none absolute -right-32 top-1/2 -z-10 hidden w-[34rem] -translate-y-1/2 opacity-95 drop-shadow-2xl lg:block" />

        <div class="mx-auto flex min-h-[min(88svh,48rem)] max-w-7xl flex-col justify-center px-4 pb-28 pt-16 sm:px-6">
            <p class="inline-flex w-fit items-center gap-2 rounded-full bg-white/10 px-4 py-1.5 text-xs font-bold uppercase tracking-[0.2em] ring-1 ring-white/20 backdrop-blur">
                <x-icon name="flame" class="size-4 text-tomate-400" /> {{ config('pizzeria.tagline') }}
            </p>
            <h1 id="titulo-portada" class="mt-6 font-display text-6xl font-black leading-[0.92] tracking-tight sm:text-8xl lg:text-9xl">
                {{ $first }}@if ($rest)<br><span class="text-tomate-500">{{ $rest }}</span>@endif
            </h1>
            <p class="mt-6 max-w-xl text-lg text-horno-100 sm:text-xl">
                Pizza de masa madre horneada al momento. Pide en línea, recógela caliente o reserva tu mesa.
            </p>
            <div class="mt-9 flex flex-wrap gap-3">
                <a href="#menu" class="site-btn site-btn-red">Ver el menú</a>
                <a href="#reservaciones" class="site-btn site-btn-line">Reservar mesa</a>
            </div>
        </div>
    </section>

    {{-- ── Categorías + carrusel (comparten estado) ────────────────────────── --}}
    <div x-data="menuTabs({{ $firstCategory }})">

        <section class="relative z-10 -mt-16 px-4 sm:px-6" aria-label="Categorías">
            <div class="mx-auto max-w-7xl rounded-[2rem] bg-horno-950 px-4 py-6 shadow-2xl ring-1 ring-white/10 sm:px-8">
                <ul class="no-scrollbar flex snap-x gap-5 overflow-x-auto px-2 pb-1 sm:justify-center sm:gap-8">
                    @foreach ($menu as $category)
                        <li class="snap-start">
                            <button type="button"
                                    x-on:click="show({{ $category['id'] }}); document.getElementById('menu').scrollIntoView({ behavior: 'smooth' })"
                                    x-bind:aria-pressed="active === {{ $category['id'] }}"
                                    class="group flex w-20 flex-col items-center gap-2.5 sm:w-24">
                                <span class="grid size-16 place-items-center rounded-full text-white ring-2 transition sm:size-20"
                                      x-bind:class="active === {{ $category['id'] }} ? 'bg-tomate-600 ring-tomate-400' : 'bg-horno-800 ring-white/15 group-hover:bg-horno-700'">
                                    <x-icon :name="$icons[$category['name']] ?? 'pizza'" class="size-8 sm:size-9" />
                                </span>
                                <span class="text-center text-xs font-bold uppercase tracking-wider text-white">{{ $category['name'] }}</span>
                            </button>
                        </li>
                    @endforeach
                    @foreach (array_filter([
                        ['#promociones', 'Promos', 'percent', $promotions->isNotEmpty()],
                        ['#reservaciones', 'Reservar', 'calendar', true],
                        ['#sucursales', 'Sucursales', 'pin', true],
                    ], fn ($l) => $l[3]) as [$href, $label, $icon])
                        <li class="snap-start">
                            <a href="{{ $href }}" class="group flex w-20 flex-col items-center gap-2.5 sm:w-24">
                                <span class="grid size-16 place-items-center rounded-full bg-white/5 text-white ring-2 ring-dashed ring-white/30 transition group-hover:bg-white/15 sm:size-20">
                                    <x-icon :name="$icon" class="size-8 sm:size-9" />
                                </span>
                                <span class="text-center text-xs font-bold uppercase tracking-wider text-horno-200">{{ $label }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section id="menu" class="scroll-mt-24 py-16 sm:py-20" aria-labelledby="titulo-menu">
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <p class="text-xs font-bold uppercase tracking-[0.25em] text-tomate-600">Pide en línea</p>
                <h2 id="titulo-menu" class="mt-2 font-display text-4xl font-black tracking-tight text-horno-950 sm:text-5xl">Nuestro menú</h2>

                <noscript><p class="mt-4 rounded-xl bg-queso-300/40 px-4 py-3 text-sm font-medium text-amber-900">Para armar tu pedido en línea necesitas activar JavaScript. También puedes llamarnos al {{ config('pizzeria.phone') }}.</p></noscript>

                @forelse ($menu as $category)
                    <div x-show="active === {{ $category['id'] }}" @unless ($loop->first) x-cloak @endunless class="mt-8" role="region" aria-label="{{ $category['name'] }}">
                        <div class="flex items-center justify-between gap-4">
                            <h3 class="font-display text-2xl font-bold text-horno-900">{{ $category['name'] }}
                                <span class="ml-2 text-base font-medium text-horno-400">{{ count($category['products']) }} {{ count($category['products']) === 1 ? 'opción' : 'opciones' }}</span>
                            </h3>
                            <div class="hidden gap-2 md:flex">
                                <button type="button" x-on:click="scroll(-1)" class="grid size-11 place-items-center rounded-full bg-white text-horno-900 shadow ring-1 ring-horno-200 hover:bg-horno-950 hover:text-white" aria-label="Anterior"><x-icon name="left" /></button>
                                <button type="button" x-on:click="scroll(1)" class="grid size-11 place-items-center rounded-full bg-white text-horno-900 shadow ring-1 ring-horno-200 hover:bg-horno-950 hover:text-white" aria-label="Siguiente"><x-icon name="right" /></button>
                            </div>
                        </div>

                        <ul x-ref="track-{{ $category['id'] }}" tabindex="0" aria-label="Productos de {{ $category['name'] }}"
                            class="no-scrollbar -mx-4 mt-6 flex snap-x snap-mandatory gap-5 overflow-x-auto px-4 pb-8 pt-1 sm:-mx-6 sm:px-6">
                            @foreach ($category['products'] as $product)
                                @php $min = min(array_column($product['sizes'], 'price_cents')); $multi = count($product['sizes']) > 1; @endphp
                                <li class="w-[17rem] shrink-0 snap-start sm:w-72" x-data="productCard(@js($product['name']), @js($product['sizes']))">
                                    <article class="group flex h-full flex-col overflow-hidden rounded-3xl bg-horno-950 text-white shadow-xl ring-1 ring-black/10">
                                        <div class="relative grid place-items-center bg-[radial-gradient(circle_at_50%_45%,#8f111a_0%,#0a0a0a_72%)] px-6 pb-4 pt-9">
                                            @if ($multi)
                                                <span class="absolute left-4 top-4 rounded-full bg-tomate-600 px-3 py-1 text-[0.7rem] font-bold uppercase tracking-wider">Desde {{ Money::format($min / 100) }}</span>
                                            @endif
                                            <x-food-art :name="$product['name']" :category="$category['name']" class="size-44 drop-shadow-2xl transition duration-500 group-hover:rotate-6 group-hover:scale-105" />
                                        </div>
                                        <div class="flex flex-1 flex-col p-5">
                                            <h4 class="font-display text-2xl font-bold leading-tight">{{ $product['name'] }}</h4>
                                            @if ($product['description'])
                                                <p class="mt-1.5 line-clamp-3 text-sm leading-relaxed text-horno-300">{{ $product['description'] }}</p>
                                            @endif

                                            @if ($multi)
                                                <div class="mt-4 flex flex-wrap gap-2" role="group" aria-label="Tamaño de {{ $product['name'] }}">
                                                    <template x-for="(s, i) in sizes" x-bind:key="s.id">
                                                        <button type="button" x-on:click="index = i" x-bind:aria-pressed="index === i"
                                                                x-bind:class="index === i ? 'bg-white text-horno-950' : 'bg-white/10 text-white hover:bg-white/20'"
                                                                class="rounded-full px-3.5 py-1.5 text-xs font-bold transition" x-text="s.name"></button>
                                                    </template>
                                                </div>
                                            @endif

                                            <div class="mt-auto flex items-center justify-between gap-3 pt-6">
                                                <p class="font-display text-3xl font-black text-queso-400" x-text="money(size.price_cents)" aria-live="polite">{{ Money::format($product['sizes'][0]['price_cents'] / 100) }}</p>
                                                <button type="button" x-on:click="add()" class="site-btn site-btn-red !px-4 !py-2.5" x-bind:aria-label="'Agregar ' + name + ' al carrito'">
                                                    <span x-show="!added" class="flex items-center gap-1.5"><x-icon name="plus" class="size-4" /> Agregar</span>
                                                    <span x-show="added" x-cloak class="flex items-center gap-1.5"><x-icon name="check" class="size-4" /> Listo</span>
                                                </button>
                                            </div>
                                        </div>
                                    </article>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="mt-8 rounded-2xl border-2 border-dashed border-horno-200 px-6 py-14 text-center text-horno-500">Estamos actualizando el menú. Vuelve en unos minutos o llámanos al {{ config('pizzeria.phone') }}.</p>
                @endforelse
                <p class="mt-2 text-center"><a href="{{ route('menu') }}" class="site-btn bg-horno-950 text-white hover:bg-tomate-600">Ver menú completo</a></p>
            </div>
        </section>
    </div>

    {{-- ── Promociones (se administran desde el sistema) ───────────────────── --}}
    @if ($promotions->isNotEmpty())
        <section id="promociones" class="relative isolate scroll-mt-24 overflow-hidden bg-horno-950 py-20 text-white" aria-labelledby="titulo-promos">
            <div class="absolute -left-24 -top-24 -z-10 size-80 rounded-full bg-tomate-700/40 blur-3xl"></div>
            <div class="absolute -bottom-32 -right-16 -z-10 size-96 rounded-full bg-tomate-900/60 blur-3xl"></div>
            <div class="mx-auto max-w-7xl px-4 sm:px-6">
                <p class="text-xs font-bold uppercase tracking-[0.25em] text-tomate-400">Ahorra más</p>
                <h2 id="titulo-promos" class="mt-2 font-display text-4xl font-black tracking-tight sm:text-5xl">Promociones</h2>

                <ul class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($promotions as $promo)
                        @php $size = $promo->size; @endphp
                        <li @if ($size) x-data="promoCard({{ $size->id }}, @js($size->product->name), @js($size->name), {{ $size->price_cents }})" @endif
                            class="flex flex-col rounded-3xl bg-gradient-to-br from-tomate-600 to-tomate-900 p-7 shadow-xl ring-1 ring-white/10">
                            @if ($promo->tag)
                                <span class="w-fit rounded-full bg-white px-3 py-1 text-xs font-black uppercase tracking-widest text-tomate-700">{{ $promo->tag }}</span>
                            @endif
                            <h3 class="mt-4 font-display text-3xl font-black leading-tight">{{ $promo->title }}</h3>
                            @if ($promo->description)
                                <p class="mt-2 text-sm leading-relaxed text-white/85">{{ $promo->description }}</p>
                            @endif
                            @if ($size)
                                <div class="mt-auto flex items-end justify-between gap-3 pt-7">
                                    <p class="font-display text-4xl font-black text-queso-300">{{ $size->price_label }}</p>
                                    <button type="button" x-on:click="add()" class="site-btn bg-white text-tomate-700 hover:bg-horno-950 hover:text-white !px-4 !py-2.5">
                                        <span x-show="!added" class="flex items-center gap-1.5"><x-icon name="plus" class="size-4" /> Pedir</span>
                                        <span x-show="added" x-cloak class="flex items-center gap-1.5"><x-icon name="check" class="size-4" /> Listo</span>
                                    </button>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- ── Tamaños y especificaciones ──────────────────────────────────────── --}}
    <section id="tamanos" class="scroll-mt-24 py-20" aria-labelledby="titulo-tamanos">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <p class="text-xs font-bold uppercase tracking-[0.25em] text-tomate-600">Elige el ideal para ti</p>
            <h2 id="titulo-tamanos" class="mt-2 font-display text-4xl font-black tracking-tight text-horno-950 sm:text-5xl">Tamaños y especificaciones</h2>

            <x-site.size-guide :sizes="$sizes" />
        </div>
    </section>

    {{-- ── Reservaciones ───────────────────────────────────────────────────── --}}
    <section id="reservaciones" class="relative isolate scroll-mt-24 overflow-hidden bg-horno-950 py-20 text-white" aria-labelledby="titulo-reservar">
        <div class="absolute -right-24 top-10 -z-10 size-96 rounded-full bg-tomate-700/30 blur-3xl"></div>
        <div class="mx-auto grid max-w-7xl items-start gap-12 px-4 sm:px-6 lg:grid-cols-5">
            <div class="lg:col-span-2">
                <p class="text-xs font-bold uppercase tracking-[0.25em] text-tomate-400">Te guardamos tu mesa</p>
                <h2 id="titulo-reservar" class="mt-2 font-display text-4xl font-black tracking-tight sm:text-5xl">Reserva tu mesa</h2>
                <p class="mt-5 text-lg text-horno-200">Cuéntanos cuándo vienes y cuántos son. Recibimos tu solicitud al instante y te confirmamos por teléfono.</p>
                <ul class="mt-8 space-y-3 text-horno-100">
                    <li class="flex items-center gap-3"><x-icon name="clock" class="size-5 text-tomate-400" /> {{ config('pizzeria.hours') }}</li>
                    <li class="flex items-center gap-3"><x-icon name="users" class="size-5 text-tomate-400" /> Grupos de 1 a {{ $maxParty }} personas</li>
                    <li class="flex items-center gap-3"><x-icon name="phone" class="size-5 text-tomate-400" /> ¿Más personas? Llama al {{ config('pizzeria.phone') }}</li>
                </ul>
            </div>

            <div class="rounded-3xl bg-masa-50 p-6 text-horno-800 shadow-2xl sm:p-8 lg:col-span-3">
                @if (session('reserved'))
                    <div class="mb-6 flex items-start gap-3 rounded-2xl bg-albahaca-100 px-4 py-4 text-sm font-medium text-albahaca-800 ring-1 ring-inset ring-albahaca-200" role="status">
                        <x-icon name="check" class="mt-0.5 size-5 shrink-0" /> <span>{{ session('reserved') }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('shop.reservation') }}" class="grid gap-5 sm:grid-cols-2" x-data="{ sending: false }" x-on:submit="sending = true" x-on:pageshow.window="sending = false" novalidate>
                    @csrf
                    <div>
                        <label for="r-name" class="site-label">Nombre</label>
                        <input id="r-name" name="name" type="text" required maxlength="60" autocomplete="name" value="{{ old('name') }}" class="site-input" @error('name') aria-invalid="true" @enderror>
                        @error('name')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="r-phone" class="site-label">Teléfono (10 dígitos)</label>
                        <input id="r-phone" name="phone" type="tel" inputmode="numeric" required maxlength="16" autocomplete="tel-national" placeholder="55 1234 5678" value="{{ old('phone') }}" class="site-input" @error('phone') aria-invalid="true" @enderror>
                        @error('phone')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="r-date" class="site-label">Fecha</label>
                        <input id="r-date" name="reserved_for" type="date" required min="{{ $today }}" max="{{ $lastDay }}" value="{{ old('reserved_for') }}" class="site-input" @error('reserved_for') aria-invalid="true" @enderror>
                        @error('reserved_for')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="r-time" class="site-label">Hora</label>
                        <select id="r-time" name="reserved_time" required class="site-input" @error('reserved_time') aria-invalid="true" @enderror>
                            <option value="" disabled @selected(! old('reserved_time'))>Elige un horario</option>
                            @foreach ($slots as $slot)
                                <option value="{{ $slot }}" @selected(old('reserved_time') === $slot)>{{ date('g:i a', strtotime($slot)) }}</option>
                            @endforeach
                        </select>
                        @error('reserved_time')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="r-party" class="site-label">Personas</label>
                        <select id="r-party" name="party_size" required class="site-input" @error('party_size') aria-invalid="true" @enderror>
                            @for ($n = 1; $n <= $maxParty; $n++)
                                <option value="{{ $n }}" @selected((int) old('party_size', 2) === $n)>{{ $n }} {{ $n === 1 ? 'persona' : 'personas' }}</option>
                            @endfor
                        </select>
                        @error('party_size')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="r-notes" class="site-label">Comentarios <span class="font-normal normal-case text-horno-400">(opcional)</span></label>
                        <input id="r-notes" name="notes" type="text" maxlength="200" placeholder="Cumpleaños, silla para bebé…" value="{{ old('notes') }}" class="site-input">
                        @error('notes')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="absolute -left-[9999px]" aria-hidden="true">
                        <label for="r-website">No llenar este campo</label>
                        <input id="r-website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>
                    @error('website')<p class="field-error sm:col-span-2">{{ $message }}</p>@enderror
                    <div class="sm:col-span-2">
                        <button type="submit" x-bind:disabled="sending" class="site-btn site-btn-red w-full !py-4 text-base">
                            <span x-show="!sending">Solicitar reservación</span>
                            <span x-show="sending" x-cloak>Enviando…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    {{-- ── Conócenos ───────────────────────────────────────────────────────── --}}
    <section id="conocenos" class="scroll-mt-24 py-20 sm:py-24" aria-labelledby="titulo-conocenos">
        <div class="mx-auto grid max-w-7xl items-center gap-14 px-4 sm:px-6 lg:grid-cols-2">
            <div class="relative">
                <div class="absolute -bottom-4 -left-4 size-full rounded-[2rem] bg-tomate-600" aria-hidden="true"></div>
                <img src="{{ asset('img/fondo-ciudad.jpg') }}" alt="Vista de la Ciudad de México en blanco y negro" loading="lazy"
                     class="hero-photo relative aspect-[4/3] w-full rounded-[2rem] object-cover shadow-2xl">
                <img src="{{ asset('img/logo-manolo.png') }}" alt="" loading="lazy" class="absolute -right-3 -top-6 size-24 rounded-full ring-4 ring-masa-50 sm:size-28">
            </div>

            <div>
                <p class="text-xs font-bold uppercase tracking-[0.25em] text-tomate-600">Nuestra historia</p>
                <h2 id="titulo-conocenos" class="mt-2 font-display text-4xl font-black tracking-tight text-horno-950 sm:text-5xl">Conócenos</h2>
                <p class="mt-5 text-lg leading-relaxed text-horno-600">
                    {{ $name }} Hola, Este concepto nacio desde la imaginacion de un niño que siempre su platillo favorito fue la pizza, algun dia penso en hacer su propio restaurante, lo logro, un lugar basado en tradicion, nostalgia y sobretodo amor por la gastronomia pero sobretodo un agradecimiento al comencal.
                </p>
                <ul class="mt-8 grid gap-4">
                    @foreach ($values as [$icon, $title, $text])
                        <li class="flex gap-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-horno-100">
                            <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-horno-950 text-tomate-500"><x-icon :name="$icon" /></span>
                            <div>
                                <h3 class="font-display text-lg font-bold text-horno-950">{{ $title }}</h3>
                                <p class="text-sm leading-relaxed text-horno-600">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>
</x-layouts.public>
