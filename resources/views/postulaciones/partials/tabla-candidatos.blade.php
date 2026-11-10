{{--
    Shared candidate table for the Internos, CV and LinkedIn tabs.
    Params:
      $candidatos  iterable of ['persona', 'postulacion', 'coincidencias', 'porcentaje', ('empleado')]
      $origen      'internos' | 'cv' | 'linkedin'
    Rules: same columns in every tab, no state badges next to the buttons; the row color
    marks hired candidates: green = hired for THIS requirement, gray = internal employee
    already hired for ANOTHER requirement (still listed, may fit better here).
--}}
@php
    // LinkedIn profiles rarely list skills, so that table does not show the match.
    $mostrarCoincidencia = $origen !== 'linkedin';
    $hayContratados = collect($candidatos)->contains(fn (array $c): bool => $c['postulacion']?->estaContratada() === true);
    $hayContratadosEnOtro = collect($candidatos)->contains(fn (array $c): bool => ($c['contratadoEn'] ?? []) !== [] && $c['postulacion']?->estaContratada() !== true);
@endphp

@if ($hayContratados || $hayContratadosEnOtro)
    <p class="flex flex-wrap items-center gap-x-5 gap-y-1 border-b border-stone-100 px-5 py-2 text-[11px] text-stone-500">
        @if ($hayContratados)
            <span class="inline-flex items-center gap-2">
                <span class="inline-block h-3 w-3 rounded-sm border-l-4 border-emerald-600 bg-emerald-50" aria-hidden="true"></span>
                Contratado para este requerimiento
            </span>
        @endif
        @if ($hayContratadosEnOtro)
            <span class="inline-flex items-center gap-2" data-leyenda-contratado-otro>
                <span class="inline-block h-3 w-3 rounded-sm border-l-4 border-stone-400 bg-stone-100" aria-hidden="true"></span>
                Contratado en otro requerimiento
            </span>
        @endif
    </p>
@endif

<x-table flush :headers="$mostrarCoincidencia ? ['Candidato', 'Contacto', 'Coincidencia', 'Acciones'] : ['Candidato', 'Contacto', 'Acciones']">
    @foreach ($candidatos as $candidato)
        @php
            $persona = $candidato['persona'];
            $postulacion = $candidato['postulacion'];
            $contratado = $postulacion?->estaContratada() === true;
            $contratadoEn = $contratado ? [] : ($candidato['contratadoEn'] ?? []);
            $enOtro = $contratadoEn !== [];
            $liberado = $postulacion?->estaLiberada() === true;
            $porcentaje = (int) $candidato['porcentaje'];
            $varianteMatch = $porcentaje >= 70 ? 'success' : ($porcentaje >= 40 ? 'info' : 'pending');
            $contexto = ['from' => 'postulaciones', 'requerimiento' => $requerimiento->id];
            // Internal / hired applicants open the employee profile; external ones their candidate profile.
            $urlPerfil = match (true) {
                $origen === 'internos' => route('empleados.show', ['empleado' => $candidato['empleado'], ...$contexto]),
                $postulacion->fk_persona !== null => route('empleados.persona.show', ['persona' => $postulacion->fk_persona, ...$contexto]),
                default => route('postulaciones.candidato.show', ['candidato' => $postulacion->fk_candidato, ...$contexto]),
            };
            $subtitulo = $origen === 'internos'
                ? ($candidato['empleado']->rol?->nombre_rol ?? 'Personal interno').($enOtro ? ' · Contratado' : '')
                : 'Postuló el '.($postulacion->fec_postulacion?->format('d/m/Y') ?? '—');

            if ($liberado) {
                $subtitulo = 'Liberado · '.($postulacion->motivoLiberacionEtiqueta() ?? 'Sin motivo').' · '.($postulacion->liberado_at?->format('d/m/Y') ?? '—');
            }
        @endphp

        <tr
            @class(['!bg-emerald-50 hover:!bg-emerald-100/70' => $contratado, '!bg-stone-100 hover:!bg-stone-200/70' => $enOtro, 'opacity-60' => $liberado])
            @if ($contratado) data-contratado title="Contratado para este requerimiento" @endif
            @if ($liberado) data-liberado title="Liberado de este requerimiento" @endif
            @if ($enOtro) data-contratado-otro title="Contratado en «{{ implode('», «', $contratadoEn) }}»" @endif
        >
            <td @class(['px-6 py-4', 'border-l-4 border-emerald-600' => $contratado, 'border-l-4 border-stone-400' => $enOtro])>
                <div class="flex items-center gap-3">
                    <span @class([
                        'flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                        'bg-emerald-100 text-emerald-900' => $contratado,
                        'bg-stone-200 text-stone-700' => $enOtro,
                        'bg-amber-100 text-amber-900' => ! $contratado && ! $enOtro,
                    ])>
                        {{ mb_strtoupper(mb_substr($persona?->nombres ?? 'C', 0, 1).mb_substr($persona?->apellidos ?? '', 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <a
                            href="{{ $urlPerfil }}"
                            class="block truncate font-medium text-stone-900 underline-offset-2 transition hover:text-amber-900 hover:underline"
                        >
                            {{ $persona?->nombre_completo ?? 'Candidato sin nombre' }}
                        </a>
                        <p class="mt-0.5 text-xs text-stone-500">{{ $subtitulo }}</p>
                    </div>
                </div>
            </td>

            <td class="px-6 py-4">
                <p class="text-stone-900">{{ $persona?->celular ?: 'Sin celular' }}</p>
                <p class="mt-0.5 text-xs text-stone-500">{{ $persona?->correo ?: 'Sin correo registrado' }}</p>
            </td>

            @if ($mostrarCoincidencia)
                <td class="px-6 py-4">
                    <x-badge :variant="$varianteMatch">{{ $porcentaje }}%</x-badge>
                    <p class="mt-1 text-[11px] text-stone-500">
                        {{ count($candidato['coincidencias']) }} de {{ count($tecnicas) }} habilidades
                    </p>
                </td>
            @endif

            <td class="whitespace-nowrap px-6 py-4">
                <div class="flex flex-nowrap items-center justify-end gap-2">
                    <x-button variant="secondary" size="sm" :href="$urlPerfil">Ver perfil</x-button>

                    @if ($origen === 'cv' && $postulacion?->doc_solicitud)
                        <x-button variant="secondary" size="sm" :href="route('postulaciones.cv.download', $postulacion)" target="_blank" rel="noopener">
                            Ver CV
                        </x-button>
                    @endif

                    @if ($origen === 'linkedin' && $postulacion?->enlace_perfil)
                        <x-button variant="secondary" size="sm" :href="$postulacion->enlace_perfil" target="_blank" rel="noopener noreferrer">
                            Abrir LinkedIn
                        </x-button>
                    @endif

                    @if ($contratado || $liberado)
                        {{-- Hired or released: no state action; the row itself identifies it. --}}
                    @elseif ($postulacion?->estaEvaluada())
                        <form method="POST" action="{{ route('postulaciones.cambiarEstado', $postulacion) }}">
                            @csrf
                            <input type="hidden" name="tab" value="{{ $origen }}">
                            <x-button type="submit" variant="secondary" size="sm" :disabled="! $pipelineAbierto" :title="$avisoPipeline">Degradar</x-button>
                        </form>
                    @elseif ($postulacion)
                        <form method="POST" action="{{ route('postulaciones.cambiarEstado', $postulacion) }}">
                            @csrf
                            <input type="hidden" name="tab" value="{{ $origen }}">
                            <x-button type="submit" variant="success" size="sm" :disabled="! $pipelineAbierto" :title="$avisoPipeline">Avanzar</x-button>
                        </form>
                    @elseif ($origen === 'internos')
                        <form method="POST" action="{{ route('postulaciones.internos.avanzar', [$requerimiento, $candidato['empleado']]) }}">
                            @csrf
                            <input type="hidden" name="tab" value="internos">
                            <x-button type="submit" variant="success" size="sm" :disabled="! $pipelineAbierto" :title="$avisoPipeline">Avanzar</x-button>
                        </form>
                    @endif
                </div>
            </td>
        </tr>
    @endforeach
</x-table>
