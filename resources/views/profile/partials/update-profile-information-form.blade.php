@php
    $inputClass = 'block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900 disabled:bg-stone-50 disabled:text-stone-500';
    $labelClass = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700';
    $bloqueado = $user->esDemo();
@endphp

<form id="send-verification" method="post" action="{{ route('verification.send') }}">
    @csrf
</form>

<form method="post" action="{{ route('profile.update') }}" class="space-y-5">
    @csrf
    @method('patch')

    <div>
        <label for="name" class="{{ $labelClass }}">Nombre</label>
        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name" @disabled($bloqueado)
            @class([$inputClass, 'border-red-400' => $errors->has('name')])>
        <x-input-error class="mt-1" :messages="$errors->get('name')" />
    </div>

    <div>
        <label for="email" class="{{ $labelClass }}">Correo</label>
        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username" @disabled($bloqueado)
            @class([$inputClass, 'border-red-400' => $errors->has('email')])>
        <x-input-error class="mt-1" :messages="$errors->get('email')" />

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <p class="mt-2 text-sm text-stone-700">
                Tu correo aún no está verificado.
                <button form="send-verification" class="font-medium text-amber-900 underline underline-offset-2 hover:text-amber-950">
                    Reenviar el correo de verificación
                </button>
            </p>

            @if (session('status') === 'verification-link-sent')
                <p class="mt-2 text-sm font-medium text-emerald-700">Te enviamos un nuevo enlace de verificación.</p>
            @endif
        @endif
    </div>

    @unless ($bloqueado)
        <div class="flex items-center gap-3">
            <x-button type="submit" variant="primary">Guardar cambios</x-button>

            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2500)" class="text-sm text-emerald-700">Guardado.</p>
            @endif
        </div>
    @endunless
</form>
