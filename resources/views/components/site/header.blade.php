@php
    $user = auth()->user();
    $home = route('home');
    $hasPromos = \App\Models\Promotion::query()->where('active', true)->exists();
    $nav = array_filter([
        [route('menu'), 'Menú', true],
        [$home.'#promociones', 'Promociones', $hasPromos],
        [$home.'#reservaciones', 'Reservaciones', true],
        [$home.'#conocenos', 'Conócenos', true],
    ], fn ($i) => $i[2]);
@endphp
<header x-data="{ open: false, account: false }" x-on:keydown.escape.window="open = false; account = false"
        class="sticky top-0 z-40 border-b border-white/10 bg-horno-950/95 text-white backdrop-blur">
    <div class="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-6 lg:h-20">
        <button type="button" class="-ml-2 rounded-full p-2 text-white hover:bg-white/10 lg:hidden" x-on:click="open = !open"
                x-bind:aria-expanded="open" aria-controls="menu-movil" aria-label="Abrir o cerrar el menú">
            <x-icon name="menu" x-show="!open" />
            <x-icon name="x" x-show="open" x-cloak />
        </button>

        <a href="{{ $home }}" class="flex items-center gap-3" aria-label="{{ config('pizzeria.name') }}, ir al inicio">
            <x-logo class="size-11 ring-2 ring-tomate-600 lg:size-12" />
            <span class="hidden font-display text-xl font-black tracking-tight sm:block">{{ config('pizzeria.name') }}</span>
        </a>

        <nav class="mx-auto hidden items-center gap-1 lg:flex" aria-label="Principal">
            @foreach ($nav as [$href, $label])
                <a href="{{ $href }}" class="rounded-full px-4 py-2 text-sm font-semibold uppercase tracking-wider text-horno-200 transition hover:bg-white/10 hover:text-white">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-1 sm:gap-2 lg:ml-0">
            <a href="{{ $home }}#sucursales" class="flex items-center gap-2 rounded-full p-2.5 text-white hover:bg-white/10 lg:px-3" aria-label="Localización y sucursales">
                <x-icon name="pin" />
                <span class="hidden text-sm font-semibold xl:inline">Localización</span>
            </a>

            <div class="relative">
                @guest
                    <a href="{{ route('login') }}" x-on:click.prevent="$store.ui.login = true" class="flex items-center gap-2 rounded-full p-2.5 text-white hover:bg-white/10 lg:px-3" aria-label="Iniciar sesión (administrador y cocina)">
                        <x-icon name="user" />
                        <span class="hidden text-sm font-semibold xl:inline">Entrar</span>
                    </a>
                @else
                    <button type="button" x-on:click="account = !account" x-bind:aria-expanded="account" aria-haspopup="menu"
                            class="flex items-center gap-2 rounded-full p-2.5 text-white hover:bg-white/10 lg:px-3" aria-label="Mi cuenta">
                        <x-icon name="user" />
                        <span class="hidden max-w-28 truncate text-sm font-semibold xl:inline">{{ $user->name }}</span>
                    </button>
                    <div x-show="account" x-cloak x-transition x-on:click.outside="account = false" role="menu"
                         class="absolute right-0 mt-2 w-52 overflow-hidden rounded-2xl bg-white text-horno-800 shadow-xl ring-1 ring-black/10">
                        <a href="{{ route('panel') }}" role="menuitem" class="flex items-center gap-2 px-4 py-3 text-sm font-semibold hover:bg-masa-100"><x-icon name="panel" class="size-4" /> Ir a mi panel</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" role="menuitem" class="flex w-full items-center gap-2 border-t border-horno-100 px-4 py-3 text-left text-sm font-semibold text-tomate-700 hover:bg-tomate-50"><x-icon name="logout" class="size-4" /> Salir</button>
                        </form>
                    </div>
                @endguest
            </div>

            <button type="button" x-on:click="$store.cart.open = true"
                    class="relative flex items-center gap-2 rounded-full bg-tomate-600 p-2.5 text-white shadow-lg shadow-tomate-900/40 hover:bg-tomate-500 lg:px-4"
                    aria-label="Abrir carrito">
                <x-icon name="cart" />
                <span class="hidden text-sm font-bold uppercase tracking-wider lg:inline">Carrito</span>
                <span x-show="$store.cart.count > 0" x-cloak x-text="$store.cart.count"
                      class="absolute -right-1 -top-1 grid min-w-5 place-items-center rounded-full bg-white px-1 text-xs font-black leading-5 text-tomate-700"></span>
            </button>
        </div>
    </div>

    <nav id="menu-movil" x-show="open" x-cloak x-transition class="border-t border-white/10 bg-horno-950 px-4 py-3 lg:hidden" aria-label="Principal móvil">
        <ul class="grid gap-1">
            @foreach ($nav as [$href, $label])
                <li><a href="{{ $href }}" x-on:click="open = false" class="block rounded-xl px-4 py-3 text-base font-semibold uppercase tracking-wider text-horno-100 hover:bg-white/10">{{ $label }}</a></li>
            @endforeach
        </ul>
    </nav>
</header>
