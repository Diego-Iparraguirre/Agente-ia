@php
    $inputClass = 'block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 shadow-sm focus:border-amber-900 focus:ring-amber-900 disabled:bg-stone-50';
    $labelClass = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700';
    $bloqueado = auth()->user()->esDemo();
    $campos = [
        ['update_password_current_password', 'current_password', 'Contraseña actual', 'current-password'],
        ['update_password_password', 'password', 'Nueva contraseña', 'new-password'],
        ['update_password_password_confirmation', 'password_confirmation', 'Confirmar nueva contraseña', 'new-password'],
    ];
@endphp

<form method="post" action="{{ route('password.update') }}" class="space-y-5">
    @csrf
    @method('put')

    @foreach ($campos as [$id, $nombre, $etiqueta, $autocompletar])
        <div>
            <label for="{{ $id }}" class="{{ $labelClass }}">{{ $etiqueta }}</label>
            <input id="{{ $id }}" name="{{ $nombre }}" type="password" autocomplete="{{ $autocompletar }}" @disabled($bloqueado)
                @class([$inputClass, 'border-red-400' => $errors->updatePassword->has($nombre)])>
            <x-input-error :messages="$errors->updatePassword->get($nombre)" class="mt-1" />
        </div>
    @endforeach

    @unless ($bloqueado)
        <div class="flex items-center gap-3">
            <x-button type="submit" variant="primary">Actualizar contraseña</x-button>

            @if (session('status') === 'password-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2500)" class="text-sm text-emerald-700">Contraseña actualizada.</p>
            @endif
        </div>
    @endunless
</form>
