@php
    $modalKey = $modalKey ?? 'default';
    $origen = $origen ?? 'index';
    $triggerSize = $triggerSize ?? 'md';
    $passwordId = 'password-'.$requerimiento->id.'-'.$modalKey;
    $modalOpen = $errors->has('password')
        && (string) old('requerimiento_id') === (string) $requerimiento->id
        && old('origen') === $origen;
@endphp

@if (auth()->user()?->puedeFirmar())

<x-confirm-modal
    title="Confirmación de firma digital"
    description="Al firmar este requerimiento se generará el sello digital SHA-256 y no podrá volver a ser editado. Ingresa tu contraseña para autorizar la operación."
    confirm-label="Confirmar y firmar"
    cancel-label="Cancelar"
    variant="success"
    :action="route('requerimientos.aprobar', $requerimiento)"
    :open="$modalOpen"
    :trigger-size="$triggerSize"
>
    <x-slot name="body">
        <input type="hidden" name="requerimiento_id" value="{{ $requerimiento->id }}">
        <input type="hidden" name="origen" value="{{ $origen }}">

        <div>
            <label for="{{ $passwordId }}" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">
                Contraseña actual
            </label>
            <input
                id="{{ $passwordId }}"
                name="password"
                type="password"
                required
                placeholder="Ingresa tu contraseña actual"
                autocomplete="current-password"
                x-ref="passwordInput"
                @class([
                    'block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900',
                    'border-red-400 focus:border-red-500 focus:ring-red-200' => $errors->has('password'),
                ])
            >
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>
    </x-slot>

    Aprobar y firmar
</x-confirm-modal>
@endif
