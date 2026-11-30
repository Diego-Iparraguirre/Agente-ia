<x-admin-layout title="Soporte">
    <div class="mx-auto max-w-2xl">
        <div class="mb-6">
            <h2 class="text-lg font-semibold text-stone-900">Contactar soporte</h2>
            <p class="mt-1 text-sm text-stone-500">
                ¿Tenés un problema técnico o querés hacernos llegar un reclamo? Completá el formulario y te respondemos a la brevedad.
            </p>
        </div>

        <x-card>
            <form method="POST" action="{{ route('soporte.store') }}" class="space-y-5">
                @csrf

                <div>
                    <x-input-label for="tipo" value="Tipo de solicitud" />
                    <select
                        id="tipo"
                        name="tipo"
                        required
                        class="mt-1 block w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-amber-900 focus:ring-amber-900"
                    >
                        <option value="">— Seleccioná una opción —</option>
                        @foreach ($tipos as $valor => $etiqueta)
                            <option value="{{ $valor }}" @selected(old('tipo') === $valor)>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('tipo')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="asunto" value="Asunto" />
                    <x-text-input
                        id="asunto"
                        name="asunto"
                        type="text"
                        class="mt-1 block w-full"
                        :value="old('asunto')"
                        required
                        maxlength="150"
                        placeholder="Describe brevemente el problema"
                    />
                    <x-input-error :messages="$errors->get('asunto')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="mensaje" value="Descripción" />
                    <textarea
                        id="mensaje"
                        name="mensaje"
                        rows="6"
                        required
                        minlength="10"
                        maxlength="3000"
                        class="mt-1 block w-full rounded-lg border-stone-300 text-sm shadow-sm focus:border-amber-900 focus:ring-amber-900"
                        placeholder="Explicá con detalle lo que ocurre o lo que necesitás."
                    >{{ old('mensaje') }}</textarea>
                    <x-input-error :messages="$errors->get('mensaje')" class="mt-2" />
                </div>

                <div class="flex justify-end">
                    <x-button type="submit" variant="primary">Enviar solicitud</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-admin-layout>
