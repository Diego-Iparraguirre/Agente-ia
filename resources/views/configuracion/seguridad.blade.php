@php
    $inputClass = 'block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900';
    $labelClass = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700';
@endphp

<x-configuracion-layout activa="seguridad" titulo="Seguridad y sesiones">
    <x-card title="Duración de las sesiones" description="Minutos de inactividad tras los cuales el usuario debe volver a iniciar sesión.">
        <form method="POST" action="{{ route('configuracion.seguridad.duracion') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            @csrf
            @method('PUT')
            <div class="sm:w-56">
                <label for="duracion" class="{{ $labelClass }}">Minutos ({{ $minimo }} a {{ $maximo }})</label>
                <input id="duracion" name="duracion" type="number" min="{{ $minimo }}" max="{{ $maximo }}" required value="{{ old('duracion', $duracion) }}"
                    @class([$inputClass, 'border-red-400 focus:border-red-500 focus:ring-red-200' => $errors->has('duracion')])>
            </div>
            <x-button type="submit" variant="secondary" class="shrink-0">Guardar duración</x-button>
        </form>
        <x-input-error :messages="$errors->get('duracion')" class="mt-1" />
        <p class="mt-2 text-xs text-stone-500">
            {{ $duracionPersonalizada ? 'Configurado aquí' : 'Valor del .env' }} · .env: {{ $duracionOriginal }} minutos. Aplica desde la siguiente acción de cada usuario.
        </p>
    </x-card>

    <x-card title="Sesiones activas" :description="'Sesiones con actividad en los últimos '.$duracion.' minutos.'">
        @if ($sesiones->where('actual', false)->isNotEmpty())
            <x-slot name="actions">
                <x-confirm-modal
                    title="Cerrar las demás sesiones"
                    description="Todos los demás usuarios (y tus otras sesiones) deberán iniciar sesión nuevamente. Tu sesión actual se mantiene."
                    confirm-label="Cerrar sesiones"
                    variant="danger"
                    trigger-variant="secondary"
                    :action="route('configuracion.seguridad.sesiones.cerrar-otras')"
                    trigger-size="sm"
                >
                    Cerrar todas las demás
                </x-confirm-modal>
            </x-slot>
        @endif

        @unless ($usaBaseDeDatos)
            <p class="text-sm text-amber-800">Las sesiones no se guardan en la base de datos (SESSION_DRIVER), por eso no pueden listarse.</p>
        @endunless

        @if ($sesiones->isEmpty())
            <p class="py-4 text-center text-sm text-stone-500">No hay sesiones activas registradas.</p>
        @else
            <div class="-mx-6 -mb-6 overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm" data-sesiones>
                    <thead class="border-y border-stone-200 bg-[#F9F7F4]">
                        <tr>
                            @foreach (['Usuario', 'Dispositivo', 'IP', 'Última actividad', 'Acciones'] as $columna)
                                <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-stone-700">{{ $columna }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sesiones as $sesion)
                            <tr class="border-b border-stone-100 last:border-b-0" data-sesion="{{ $sesion['id'] }}">
                                <td class="px-6 py-4">
                                    <p class="text-stone-900">
                                        {{ $sesion['usuario']?->nombreVisible() ?? 'Usuario eliminado' }}
                                        @if ($sesion['actual'])
                                            <span class="ml-1"><x-badge variant="success">Esta sesión</x-badge></span>
                                        @endif
                                    </p>
                                    <p class="text-xs text-stone-500">{{ $sesion['usuario']?->email }}</p>
                                </td>
                                <td class="px-6 py-4 text-stone-700">{{ $sesion['dispositivo'] }}</td>
                                <td class="whitespace-nowrap px-6 py-4 font-mono text-xs text-stone-600">{{ $sesion['ip'] ?? '—' }}</td>
                                <td class="whitespace-nowrap px-6 py-4 text-stone-700">
                                    {{ $sesion['ultima_actividad']->format('d/m/Y H:i') }}
                                    <span class="block text-xs text-stone-500">{{ $sesion['ultima_actividad']->diffForHumans() }}</span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    @if ($sesion['actual'])
                                        <span class="text-xs text-stone-500">Tu sesión actual</span>
                                    @else
                                        <x-confirm-modal
                                            title="Cerrar sesión"
                                            :description="'Se cerrará esta sesión de '.($sesion['usuario']?->nombreVisible() ?? 'este usuario').' ('.$sesion['dispositivo'].'). Deberá iniciar sesión nuevamente.'"
                                            confirm-label="Cerrar sesión"
                                            variant="danger"
                                            trigger-variant="secondary"
                                            :action="route('configuracion.seguridad.sesiones.cerrar', $sesion['id'])"
                                            method="DELETE"
                                            trigger-size="sm"
                                        >
                                            Cerrar sesión
                                        </x-confirm-modal>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</x-configuracion-layout>
