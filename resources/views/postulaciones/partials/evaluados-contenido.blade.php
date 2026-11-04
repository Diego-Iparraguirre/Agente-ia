@if ($evaluados->isEmpty())
    <div class="flex flex-col items-center justify-center px-4 py-10 text-center">
        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-[#FAF7F2] text-amber-900">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </span>
        <p class="mt-3 text-sm font-medium text-stone-900">Sin candidatos evaluados</p>
        <p class="mt-1 text-xs leading-relaxed text-stone-500">
            Avanza candidatos internos, currículums o perfiles de LinkedIn para verlos en este panel.
        </p>
    </div>
@else
    <div class="divide-y divide-stone-100">
        @foreach ($evaluados as $postulacion)
            @php
                $persona = $postulacion->postulante();
                $origen = $postulacion->origen?->nombre_origen ?? 'Candidato';
                $origenVariante = match ($origen) {
                    'Interno' => 'info',
                    'CV' => 'success',
                    'LinkedIn' => 'pending',
                    default => 'danger',
                };
            @endphp

            <div class="px-5 py-4">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-semibold text-amber-900">
                        {{ mb_strtoupper(mb_substr($persona?->nombres ?? 'C', 0, 1).mb_substr($persona?->apellidos ?? '', 0, 1)) }}
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="truncate text-sm font-medium text-stone-900">
                                {{ $persona?->nombre_completo ?? 'Candidato sin nombre' }}
                            </p>
                            <x-badge :variant="$origenVariante">{{ $origen }}</x-badge>
                        </div>

                        <p class="mt-0.5 truncate text-xs text-stone-500">
                            {{ $persona?->celular ?: 'Sin celular' }}
                            @if ($persona?->correo)
                                · {{ $persona->correo }}
                            @endif
                        </p>

                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            @if ($postulacion->estaContratada())
                                <x-badge variant="info">Contratado</x-badge>
                            @else
                                <x-badge variant="success">Evaluado</x-badge>
                            @endif

                            @if ($postulacion->estaEvaluada() && $vacantesDisponibles === 0)
                                <span class="text-[11px] font-medium text-amber-900">Cupo completo</span>
                            @endif
                        </div>

                        @if ($postulacion->estaEvaluada())
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('postulaciones.cambiarEstado', $postulacion) }}">
                                    @csrf
                                    <x-button type="submit" variant="secondary" size="sm" :disabled="! $pipelineAbierto" :title="$avisoPipeline">Degradar</x-button>
                                </form>

                                @if ($puedeContratar)
                                    @php
                                        $nuevoEmpleado = $postulacion->esExterna() && $postulacion->fk_persona === null;
                                    @endphp
                                    <x-confirm-modal
                                        title="Contratar candidato"
                                        :description="'¿Confirmas la contratación de '.($persona?->nombre_completo ?? 'este candidato').'? Se descontará una vacante del requerimiento.'"
                                        confirm-label="Contratar"
                                        variant="success"
                                        :action="route('postulaciones.contratar', $postulacion)"
                                        trigger-size="sm"
                                    >
                                        <x-slot name="body">
                                            @if ($nuevoEmpleado)
                                                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-900">
                                                    Es un candidato externo: al contratarlo se registrará como empleado activo.
                                                </div>
                                                <div>
                                                    <label for="fk-rol-{{ $postulacion->id }}" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">
                                                        Rol del nuevo empleado
                                                    </label>
                                                    <select
                                                        id="fk-rol-{{ $postulacion->id }}"
                                                        name="fk_rol"
                                                        required
                                                        class="block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 shadow-sm focus:border-amber-900 focus:ring-amber-900"
                                                    >
                                                        @foreach ($rolesContratacion as $rol)
                                                            <option value="{{ $rol->id }}" @selected($rol->id === $rolPorDefecto)>{{ $rol->nombre_rol }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            @endif
                                            <div>
                                                <label for="fin-contrato-{{ $postulacion->id }}" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">
                                                    Fecha de fin de contrato <span class="font-normal normal-case tracking-normal text-stone-500">(opcional)</span>
                                                </label>
                                                <input
                                                    id="fin-contrato-{{ $postulacion->id }}"
                                                    type="date"
                                                    name="fin_contrato"
                                                    min="{{ today()->toDateString() }}"
                                                    class="block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 shadow-sm focus:border-amber-900 focus:ring-amber-900"
                                                >
                                                <p class="mt-1 text-xs text-stone-500">Te avisaremos en el dashboard cuando el contrato esté por terminar.</p>
                                            </div>
                                        </x-slot>

                                        Contratar
                                    </x-confirm-modal>
                                @else
                                    <x-button type="button" variant="secondary" size="sm" disabled :title="$avisoPipeline">
                                        {{ $vacantesDisponibles === 0 ? 'Sin vacantes' : 'Contratar' }}
                                    </x-button>
                                @endif
                            </div>
                        @elseif ($postulacion->estaContratada() && auth()->user()?->puedeGestionarPostulaciones())
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                @include('contrataciones.partials.modal-liberar', ['postulacion' => $postulacion, 'nombre' => $persona?->nombre_completo])
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
