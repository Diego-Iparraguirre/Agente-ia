<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <p class="max-w-2xl text-sm text-stone-600">
        Al eliminar tu cuenta perderás el acceso al sistema. Los requerimientos, firmas y registros de auditoría de la organización se conservan.
    </p>

    <x-button variant="danger" class="shrink-0" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
        Eliminar cuenta
    </x-button>
</div>

<x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
    <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
        @csrf
        @method('delete')

        <h2 class="text-lg font-semibold text-stone-900">¿Eliminar tu cuenta?</h2>
        <p class="mt-1 text-sm text-stone-600">Esta acción no se puede deshacer. Ingresa tu contraseña para confirmar.</p>

        <div class="mt-5">
            <label for="password" class="sr-only">Contraseña</label>
            <input id="password" name="password" type="password" placeholder="Contraseña" autocomplete="current-password"
                @class(['block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 shadow-sm focus:border-amber-900 focus:ring-amber-900 sm:w-3/4', 'border-red-400' => $errors->userDeletion->has('password')])>
            <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1" />
        </div>

        <div class="mt-6 flex justify-end gap-3">
            <x-button variant="secondary" x-on:click="$dispatch('close')">Cancelar</x-button>
            <x-button type="submit" variant="danger">Eliminar cuenta</x-button>
        </div>
    </form>
</x-modal>
