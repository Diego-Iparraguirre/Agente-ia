<x-guest-layout>
    <div class="mb-8">
        <h1 class="text-2xl font-semibold tracking-tight text-stone-900">Crear cuenta</h1>
        <p class="mt-1.5 text-sm text-stone-500">
            Regístrate para gestionar requerimientos y postulaciones de personal.
        </p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Nombre completo')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Correo electrónico')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Contraseña')" />
            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div>
            <x-input-label for="password_confirmation" :value="__('Confirmar contraseña')" />
            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <!-- Privacy Policy Consent -->
        <div>
            <label for="politica_privacidad" class="flex items-start gap-3">
                <input
                    id="politica_privacidad"
                    type="checkbox"
                    name="politica_privacidad"
                    value="1"
                    class="mt-0.5 rounded border-stone-300 text-amber-900 shadow-sm focus:ring-amber-900"
                    @checked(old('politica_privacidad'))
                    required
                >
                <span class="text-sm leading-relaxed text-stone-600">
                    He leído y acepto la <a href="{{ route('politicas.privacidad') }}" target="_blank" class="text-stone-900 underline font-medium hover:text-amber-900">Política de Privacidad</a> para la evaluación de candidatos internos y externos.
                </span>
            </label>
            <x-input-error :messages="$errors->get('politica_privacidad')" class="mt-2" />
        </div>

        <x-button variant="primary" type="submit" class="w-full justify-center">
            Crear cuenta
        </x-button>
    </form>

    <p class="mt-6 text-center text-sm text-stone-500">
        ¿Ya tienes una cuenta?
        <a href="{{ route('login') }}" class="text-stone-900 underline font-medium hover:text-amber-900">
            Inicia sesión
        </a>
    </p>
</x-guest-layout>
