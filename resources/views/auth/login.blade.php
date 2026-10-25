<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-stone-900">Iniciar sesión</h1>
        <p class="mt-1 text-sm text-stone-500">
            Accede al sistema de gestión de personal y requerimientos.
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Correo electrónico')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Contraseña')" />
            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me and Forgot Password -->
        <div class="flex items-center justify-between gap-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-stone-300 text-amber-900 shadow-sm focus:ring-amber-900" name="remember">
                <span class="ms-2 text-sm text-stone-600">Recordarme</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm text-stone-600 hover:text-stone-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-stone-500" href="{{ route('password.request') }}">
                    ¿Olvidaste tu contraseña?
                </a>
            @endif
        </div>

        <x-button variant="primary" type="submit" class="w-full justify-center">
            Iniciar sesión
        </x-button>
    </form>

    <p class="mt-6 text-center text-sm text-stone-500">
        ¿No tienes una cuenta?
        <a href="{{ route('register') }}" class="text-stone-900 underline font-medium hover:text-amber-900">
            Regístrate aquí
        </a>
    </p>
</x-guest-layout>
