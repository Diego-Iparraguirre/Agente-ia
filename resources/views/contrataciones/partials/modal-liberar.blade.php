{{--
    "Liberar" button + modal for an active hire.
    Expects: $postulacion (estado contratado) and optionally $nombre.
    Hidden for the demo account, which cannot release hires.
--}}
@if (auth()->user()?->puedeEliminarDatos())
@php
    $nombre = $nombre ?? $postulacion->postulante()?->nombre_completo ?? 'este candidato';
    $conErrores = (string) old('liberar_id') === (string) $postulacion->id && $errors->liberacion->any();
    $motivoInicial = $conErrores ? (string) old('motivo') : '';
    $requerimiento = $postulacion->requerimiento;
    $requerimientoCompleto = $requerimiento?->estaCompleto() === true;
    // Releasing the last active hire for a "position ended" reason finalizes the requirement.
    $esUltimoActivo = $requerimiento && $requerimiento->postulacionesContratadas()->count() === 1;
    $reabrirInicial = $conErrores && old('reabrir_vacante') === '1';
    $campo = 'block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 shadow-sm focus:border-amber-900 focus:ring-amber-900';
    $etiqueta = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700';
@endphp

<x-confirm-modal
    title="Liberar contratación"
    :description="'Termina la contratación de '.$nombre.' en «'.($postulacion->requerimiento?->titulo ?? 'este requerimiento').'». Quedará como historial; las actas emitidas no cambian.'"
    confirm-label="Liberar"
    variant="danger"
    trigger-variant="secondary"
    trigger-size="sm"
    :action="route('contrataciones.liberar', $postulacion)"
    :open="$conErrores"
    data-liberar="{{ $postulacion->id }}"
>
    <x-slot name="body">
        <input type="hidden" name="liberar_id" value="{{ $postulacion->id }}">

        @if ($conErrores)
            <ul class="space-y-1 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700" role="alert">
                @foreach ($errors->liberacion->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <div
            x-data="{
                motivo: @js($motivoInicial),
                reabrir: @js($reabrirInicial),
                completo: @js($requerimientoCompleto),
                ultimo: @js($esUltimoActivo),
                elegir(valor) {
                    this.motivo = valor;
                    // Resignation or dismissal usually needs a replacement; a finished position never does.
                    this.reabrir = this.completo && @js(\App\Services\Contratacion\LiberacionContratos::MOTIVOS_CON_REEMPLAZO).includes(valor);
                },
                get finaliza() {
                    if (this.reabrir || ! this.ultimo) return false;
                    if (this.motivo === 'requerimiento_finalizado') return true;
                    return this.completo && ['fin_contrato', 'no_renovacion'].includes(this.motivo);
                },
            }"
            class="space-y-4"
        >
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="motivo-{{ $postulacion->id }}" class="{{ $etiqueta }}">Motivo</label>
                    <select id="motivo-{{ $postulacion->id }}" name="motivo" required x-bind:value="motivo" x-on:change="elegir($event.target.value)" class="{{ $campo }}">
                        <option value="">Selecciona…</option>
                        @foreach (\App\Models\Postulacion::MOTIVOS_LIBERACION as $valor => $texto)
                            <option value="{{ $valor }}">{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="fecha-liberacion-{{ $postulacion->id }}" class="{{ $etiqueta }}">Fecha</label>
                    <input
                        id="fecha-liberacion-{{ $postulacion->id }}"
                        type="date"
                        name="fecha"
                        required
                        max="{{ today()->toDateString() }}"
                        value="{{ $conErrores ? old('fecha') : today()->toDateString() }}"
                        class="{{ $campo }}"
                    >
                </div>
            </div>

            <div>
                <label for="observacion-{{ $postulacion->id }}" class="{{ $etiqueta }}">
                    Observación <span class="font-normal normal-case tracking-normal text-stone-500">(opcional)</span>
                </label>
                <textarea id="observacion-{{ $postulacion->id }}" name="observacion" rows="2" maxlength="255" class="{{ $campo }}">{{ $conErrores ? old('observacion') : '' }}</textarea>
            </div>

            <div class="space-y-2 rounded-lg border border-stone-200 bg-[#FAF7F2] px-3 py-3">
                <label class="flex items-start gap-2 text-sm text-stone-700" x-bind:class="(! completo || motivo === 'requerimiento_finalizado') && 'opacity-50'">
                    <input
                        type="checkbox"
                        name="reabrir_vacante"
                        value="1"
                        x-model="reabrir"
                        x-bind:disabled="! completo || motivo === 'requerimiento_finalizado'"
                        class="mt-0.5 rounded border-stone-300 text-amber-900 focus:ring-amber-900"
                    >
                    <span>
                        Reabrir la vacante para un reemplazo
                        <span class="block text-xs text-stone-500">
                            {{ $requerimientoCompleto
                                ? 'El requerimiento está completo: volverá a "Firmado" para contratar a otra persona.'
                                : 'El requerimiento sigue abierto: la vacante se libera automáticamente.' }}
                        </span>
                    </span>
                </label>

                @if ($postulacion->fk_persona)
                    <label class="flex items-start gap-2 text-sm text-stone-700">
                        <input
                            type="checkbox"
                            name="deshabilitar_empleado"
                            value="1"
                            x-bind:checked="['renuncia', 'despido'].includes(motivo)"
                            class="mt-0.5 rounded border-stone-300 text-amber-900 focus:ring-amber-900"
                        >
                        <span>
                            Deshabilitar al empleado
                            <span class="block text-xs text-stone-500">Deja de ser personal activo (baja lógica, reversible desde Empleados).</span>
                        </span>
                    </label>
                @endif
            </div>

            <p
                x-show="finaliza"
                style="display: none;"
                class="rounded-lg border border-stone-300 bg-stone-100 px-3 py-2 text-xs text-stone-700"
                data-aviso-finaliza
            >
                Es el último contratado activo: el requerimiento pasará a <strong>Finalizado</strong> y su proceso de postulación quedará cerrado. El acta emitida se conserva.
            </p>
        </div>
    </x-slot>

    Liberar
</x-confirm-modal>
@endif
