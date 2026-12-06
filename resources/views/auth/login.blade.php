<x-layouts.guest title="Iniciar sesión">
    <div class="relative min-h-screen overflow-hidden bg-horno-950">
        {{-- Fondo: foto de la ciudad (public/img/fondo-ciudad.jpg) con capa oscura para que se lea el formulario --}}
        <img src="{{ asset('img/fondo-ciudad.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover" fetchpriority="high">
        <div class="absolute inset-0 bg-black/55"></div>
        <div class="absolute inset-0 bg-tomate-900/25"></div>

        {{-- Letrero superior --}}
        <x-banner class="relative z-10" />

        <div class="relative z-10 flex min-h-[calc(100vh-2.5rem)] items-center justify-center px-4 py-10">
            <div class="w-full max-w-md">
                <div class="mb-6 flex flex-col items-center text-center">
                    <x-logo class="h-32 w-32 shadow-2xl ring-4 ring-white/10" :alt="config('pizzeria.name')" />
                    <h1 class="sr-only">{{ config('pizzeria.name') }}</h1>
                    <p class="mt-4 text-sm font-medium tracking-wide text-masa-200">{{ config('pizzeria.tagline') }}</p>
                </div>

                <form method="POST" action="{{ route('login.store') }}" class="card space-y-5 bg-white/95 p-6 shadow-2xl backdrop-blur sm:p-8" novalidate>
                    @csrf

                    <div>
                        <h2 class="text-xl font-semibold text-horno-900">Iniciar sesión</h2>
                        <p class="mt-1 text-sm text-horno-500">Entra con tu cuenta de administrador o de cocina.</p>
                    </div>

                    <div>
                        <label for="email" class="label">Correo</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                               class="input" placeholder="tu@correo.com" aria-describedby="email-error">
                        @error('email')
                            <p id="email-error" class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-data="{ show: false }">
                        <label for="password" class="label">Contraseña</label>
                        <div class="relative">
                            <input id="password" name="password" x-bind:type="show ? 'text' : 'password'" type="password" required autocomplete="current-password" class="input pr-20">
                            <button type="button" x-on:click="show = !show" class="absolute inset-y-0 right-0 px-3.5 text-xs font-semibold text-horno-500 hover:text-horno-800" x-text="show ? 'Ocultar' : 'Mostrar'">Mostrar</button>
                        </div>
                        @error('password')
                            <p class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="flex items-center gap-2 text-sm text-horno-600">
                        <input type="checkbox" name="remember" value="1" class="size-4 rounded border-horno-300 text-tomate-600 focus:ring-tomate-500">
                        Mantener la sesión iniciada
                    </label>

                    <button type="submit" class="btn btn-primary btn-lg w-full">Entrar</button>
                </form>

                <p class="mt-5 text-center"><a href="{{ route('home') }}" class="text-sm font-semibold text-horno-600 underline decoration-tomate-600 underline-offset-4 hover:text-tomate-700">&larr; Volver al sitio</a></p>
                <p class="mt-3 text-center text-xs text-masa-200/80">{{ config('pizzeria.address') }} · Tel. {{ config('pizzeria.phone') }}</p>
            </div>
        </div>
    </div>
</x-layouts.guest>
