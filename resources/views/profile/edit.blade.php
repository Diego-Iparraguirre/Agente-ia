<x-admin-layout title="Mi perfil">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <span class="text-stone-500">Cuenta</span>
            <span class="text-stone-300">/</span>
            <span class="font-medium text-stone-900">Mi perfil</span>
        </div>
    </x-slot>

    <div class="space-y-6">
        <header>
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Cuenta</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Mi perfil</h1>
            <p class="mt-2 max-w-2xl text-base text-stone-500">Actualiza tu nombre, tu correo y tu contraseña de acceso.</p>
        </header>

        @if ($user->esDemo())
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status">
                <span class="font-semibold">La cuenta demo no se puede modificar.</span>
                Contáctanos para tener tu propia instalación con las cuentas de tu equipo.
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <x-card title="Datos de la cuenta" description="Tu nombre y el correo con el que inicias sesión.">
                @include('profile.partials.update-profile-information-form')
            </x-card>

            <x-card title="Cambiar contraseña" description="Usa una contraseña larga y difícil de adivinar.">
                @include('profile.partials.update-password-form')
            </x-card>
        </div>

        @unless ($user->esDemo())
            <x-card title="Eliminar cuenta" description="Se eliminará tu acceso de forma permanente.">
                @include('profile.partials.delete-user-form')
            </x-card>
        @endunless
    </div>
</x-admin-layout>
