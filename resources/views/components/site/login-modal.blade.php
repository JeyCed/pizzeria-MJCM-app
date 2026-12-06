@php
    // Si el inicio de sesión falló, la ventana se vuelve a abrir mostrando el motivo.
    $reopen = $errors->has('email') || $errors->has('password');
@endphp
@guest
    <div x-data="{ show: false }" x-init="@if ($reopen) $store.ui.login = true @endif"
         x-effect="if ($store.ui.login) $nextTick(() => $refs.email?.focus())"
         x-on:keydown.escape.window="$store.ui.login = false"
         class="fixed inset-0 z-[55]" x-bind:class="{ 'pointer-events-none': !$store.ui.login }"
         role="dialog" aria-modal="true" aria-labelledby="login-title" x-bind:aria-hidden="!$store.ui.login">

        <div x-show="$store.ui.login" x-cloak x-transition.opacity.duration.200ms x-on:click="$store.ui.login = false" class="absolute inset-0 bg-black/75 backdrop-blur-sm"></div>

        <div x-show="$store.ui.login" x-cloak x-transition.scale.origin.center.duration.200ms class="absolute inset-0 grid place-items-center overflow-y-auto p-4">
            <div class="relative w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="relative bg-horno-950 px-6 pb-6 pt-8 text-center text-white">
                    <img src="{{ asset('img/fondo-ciudad.jpg') }}" alt="" class="hero-photo absolute inset-0 h-full w-full object-cover opacity-30">
                    <div class="absolute inset-0 bg-tomate-700/30 mix-blend-multiply"></div>
                    <button type="button" x-on:click="$store.ui.login = false" class="absolute right-3 top-3 rounded-full p-2 text-white hover:bg-white/10" aria-label="Cerrar"><x-icon name="x" /></button>
                    <x-logo class="relative mx-auto size-20 ring-4 ring-tomate-600" />
                    <h2 id="login-title" class="relative mt-4 font-display text-3xl font-black">Iniciar sesión</h2>
                    <p class="relative mt-1 text-sm text-horno-200">Acceso para administrador y cocina</p>
                </div>

                <form method="POST" action="{{ route('login.store') }}" class="space-y-4 p-6" x-data="{ pass: false, sending: false }" x-on:submit="sending = true" x-on:pageshow.window="sending = false">
                    @csrf
                    <div>
                        <label for="m-email" class="site-label">Correo</label>
                        <input id="m-email" x-ref="email" name="email" type="email" required autocomplete="username" value="{{ old('email') }}" class="site-input" placeholder="tu@correo.com">
                        @error('email')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="m-pass" class="site-label">Contraseña</label>
                        <div class="relative">
                            <input id="m-pass" name="password" x-bind:type="pass ? 'text' : 'password'" type="password" required autocomplete="current-password" class="site-input pr-24">
                            <button type="button" x-on:click="pass = !pass" class="absolute inset-y-0 right-0 px-4 text-xs font-bold uppercase tracking-wider text-horno-500 hover:text-horno-900" x-text="pass ? 'Ocultar' : 'Mostrar'">Mostrar</button>
                        </div>
                        @error('password')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm text-horno-600">
                        <input type="checkbox" name="remember" value="1" class="size-4 rounded border-horno-300 text-tomate-600 focus:ring-tomate-500">
                        Mantener la sesión iniciada
                    </label>
                    <button type="submit" x-bind:disabled="sending" class="site-btn site-btn-red w-full !py-4 text-base">
                        <span x-show="!sending">Entrar</span><span x-show="sending" x-cloak>Entrando…</span>
                    </button>
                    <p class="text-center text-xs text-horno-500">Administrador y cocina entran a su propio panel automáticamente.</p>
                </form>
            </div>
        </div>
    </div>
@endguest
