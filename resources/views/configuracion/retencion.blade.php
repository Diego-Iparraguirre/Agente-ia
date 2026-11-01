@php
    $inputClass = 'block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900';
    $labelClass = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700';
    $modalAbierto = $errors->has('password') && old('origen') === 'depuracion';
@endphp

<x-configuracion-layout activa="retencion" titulo="Retención de datos">
    <div class="rounded-lg border border-stone-200 bg-[#FAF7F2] px-4 py-3 text-sm text-stone-700">
        Conserva solo los datos personales necesarios (Ley N.° 29733 de Protección de Datos Personales).
        Se depuran los <span class="font-semibold">candidatos externos no contratados</span> cuyos requerimientos se completaron
        hace más del plazo configurado, junto con sus currículums. Los empleados y los candidatos contratados nunca se eliminan.
    </div>

    <x-card title="Plazo de retención" description="Días desde que el requerimiento cubrió todas sus vacantes.">
        <form method="POST" action="{{ route('configuracion.retencion.update') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            @csrf
            @method('PUT')
            <div class="sm:w-56">
                <label for="dias" class="{{ $labelClass }}">Días ({{ $minimo }} a {{ $maximo }})</label>
                <input id="dias" name="dias" type="number" min="{{ $minimo }}" max="{{ $maximo }}" required value="{{ old('dias', $dias) }}"
                    @class([$inputClass, 'border-red-400 focus:border-red-500 focus:ring-red-200' => $errors->has('dias')])>
            </div>
            <x-button type="submit" variant="secondary" class="shrink-0">Guardar plazo</x-button>
        </form>
        <x-input-error :messages="$errors->get('dias')" class="mt-1" />
    </x-card>

    <x-card title="Vista previa de la depuración" :description="'Con el plazo actual de '.$dias.' días.'">
        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-3" data-resumen-retencion>
            <div class="rounded-lg border border-stone-200 p-4">
                <dt class="text-xs font-semibold uppercase tracking-wider text-stone-500">Candidatos</dt>
                <dd class="mt-1 text-2xl font-semibold text-stone-900">{{ $resumen['candidatos'] }}</dd>
            </div>
            <div class="rounded-lg border border-stone-200 p-4">
                <dt class="text-xs font-semibold uppercase tracking-wider text-stone-500">Postulaciones</dt>
                <dd class="mt-1 text-2xl font-semibold text-stone-900">{{ $resumen['postulaciones'] }}</dd>
            </div>
            <div class="rounded-lg border border-stone-200 p-4">
                <dt class="text-xs font-semibold uppercase tracking-wider text-stone-500">Archivos de CV</dt>
                <dd class="mt-1 text-2xl font-semibold text-stone-900">{{ $resumen['archivos'] }}</dd>
            </div>
        </dl>

        @if ($resumen['requerimientos']->isNotEmpty())
            <div class="mt-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Requerimientos afectados</p>
                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-stone-700">
                    @foreach ($resumen['requerimientos'] as $titulo)
                        <li>{{ $titulo }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mt-6 flex flex-col gap-3 border-t border-stone-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-stone-500">La depuración es definitiva y queda registrada en la auditoría.</p>

            @if ($resumen['candidatos'] > 0)
                <x-confirm-modal
                    title="Depurar candidatos"
                    :description="'Se eliminarán definitivamente '.$resumen['candidatos'].' candidato(s), '.$resumen['postulaciones'].' postulación(es) y '.$resumen['archivos'].' archivo(s) de CV. Ingresa tu contraseña para confirmar.'"
                    confirm-label="Depurar ahora"
                    variant="danger"
                    :action="route('configuracion.retencion.depurar')"
                    :open="$modalAbierto"
                >
                    <x-slot name="body">
                        <input type="hidden" name="origen" value="depuracion">
                        <div>
                            <label for="password-depuracion" class="{{ $labelClass }}">Contraseña actual</label>
                            <input id="password-depuracion" name="password" type="password" required autocomplete="current-password" x-ref="passwordInput"
                                placeholder="Ingresa tu contraseña actual" class="{{ $inputClass }}">
                            <x-input-error :messages="$errors->get('password')" class="mt-1" />
                        </div>
                    </x-slot>

                    Depurar ahora
                </x-confirm-modal>
            @else
                <x-button variant="secondary" disabled title="No hay candidatos que cumplan el plazo">Depurar ahora</x-button>
            @endif
        </div>
    </x-card>
</x-configuracion-layout>
