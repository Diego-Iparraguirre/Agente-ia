<x-guest-layout>
    <div class="mb-8">
        <h1 class="text-2xl font-semibold tracking-tight text-stone-900">Bienvenido de nuevo</h1>
        <p class="mt-1.5 text-sm text-stone-500">
            Ingresa con tu cuenta para continuar con tus procesos de selección.
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form
        method="POST"
        action="{{ route('login') }}"
        class="space-y-5"
        x-data="{ verContrasena: false, bloqMayus: false, enviando: false }"
        x-on:submit="enviando = true"
        data-formulario-login
    >
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Correo electrónico')" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="tucorreo@empresa.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <div class="flex items-center justify-between gap-4">
                <x-input-label for="password" :value="__('Contraseña')" />

                @if (Route::has('password.request'))
                    <a class="rounded-md text-xs font-medium text-stone-600 hover:text-amber-900 focus:outline-none focus:ring-2 focus:ring-amber-900 focus:ring-offset-2" href="{{ route('password.request') }}">
                        ¿Olvidaste tu contraseña?
                    </a>
                @endif
            </div>

            <div class="relative mt-1">
                <x-text-input
                    id="password"
                    class="block w-full pr-11"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Tu contraseña"
                    x-bind:type="verContrasena ? 'text' : 'password'"
                    x-on:keyup="bloqMayus = $event.getModifierState && $event.getModifierState('CapsLock')"
                    x-on:keydown="bloqMayus = $event.getModifierState && $event.getModifierState('CapsLock')"
                    x-on:blur="bloqMayus = false"
                />

                <button
                    type="button"
                    class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-stone-500 transition hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-900"
                    x-on:click="verContrasena = ! verContrasena"
                    x-bind:aria-label="verContrasena ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                    x-bind:aria-pressed="verContrasena"
                    aria-label="Mostrar contraseña"
                    data-ver-contrasena
                >
                    <svg x-show="! verContrasena" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <svg x-show="verContrasena" style="display: none;" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                </button>
            </div>

            <p x-show="bloqMayus" style="display: none;" class="mt-2 flex items-center gap-1.5 text-xs font-medium text-amber-800" role="status" data-aviso-bloq-mayus>
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.008v.008H12v-.008zM21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Bloq Mayús está activado.
            </p>

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <label for="remember_me" class="inline-flex items-center">
            <input id="remember_me" type="checkbox" class="rounded border-stone-300 text-amber-900 shadow-sm focus:ring-amber-900" name="remember">
            <span class="ms-2 text-sm text-stone-600">Mantener la sesión iniciada</span>
        </label>

        <x-button variant="primary" type="submit" class="w-full justify-center py-3" x-bind:disabled="enviando">
            <svg x-show="enviando" style="display: none;" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <span x-text="enviando ? 'Ingresando…' : 'Iniciar sesión'">Iniciar sesión</span>
        </x-button>
    </form>

    @if (config('app.sitio_venta'))
    <p class="mt-8 text-center text-sm text-stone-500">
        ¿Tu empresa aún no usa {{ config('app.name') }}?
        <a href="{{ url('/').'#contacto' }}" class="font-medium text-stone-900 underline underline-offset-2 hover:text-amber-900">
            Contáctanos
        </a>
    </p>
    @endif
</x-guest-layout>
