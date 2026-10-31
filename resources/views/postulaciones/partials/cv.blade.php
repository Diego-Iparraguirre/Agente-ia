@if ($cvs->isEmpty())
    <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#FAF7F2] text-amber-900">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
            </svg>
        </span>
        <h3 class="mt-4 text-base font-semibold text-stone-900">Aún no hay currículums cargados</h3>
        <p class="mt-1 max-w-md text-sm text-stone-500">
            Sube el CV de un candidato para extraer sus datos y habilidades con el asistente de n8n.
        </p>
    </div>
@else
    <x-table :headers="['Candidato', 'Contacto', 'Documento', 'Acciones']">
        @foreach ($cvs as $postulacion)
            @php
                $persona = $postulacion->persona;
            @endphp

            <tr>
                <td class="px-6 py-4">
                    <a
                        href="{{ route('empleados.persona.show', ['persona' => $postulacion->fk_persona, 'from' => 'postulaciones', 'requerimiento' => $requerimiento->id]) }}"
                        class="font-medium text-stone-900 underline-offset-2 transition hover:text-amber-900 hover:underline"
                    >
                        {{ $persona?->nombre_completo ?? 'Candidato sin nombre' }}
                    </a>
                    <p class="mt-0.5 text-xs text-stone-500">
                        Postuló el {{ $postulacion->fec_postulacion?->format('d/m/Y') ?? '—' }}
                    </p>
                </td>

                <td class="px-6 py-4">
                    <p class="text-stone-900">{{ $persona?->celular ?: 'Sin celular' }}</p>
                    <p class="mt-0.5 text-xs text-stone-500">{{ $persona?->correo ?: 'Sin correo registrado' }}</p>
                </td>

                <td class="px-6 py-4">
                    @if ($postulacion->doc_solicitud)
                        <a
                            href="{{ route('postulaciones.cv.download', $postulacion) }}"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center gap-1.5 text-sm font-medium text-amber-900 transition hover:text-amber-950"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-4.5-4.5h7.5m0 0v7.5m0-7.5L10.5 13.5" />
                            </svg>
                            Ver CV
                        </a>
                    @else
                        <span class="text-xs text-stone-500">No adjunto</span>
                    @endif
                </td>

                <td class="px-6 py-4">
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <x-button
                            variant="secondary"
                            size="sm"
                            :href="route('empleados.persona.show', [
                                'persona' => $postulacion->fk_persona,
                                'from' => 'postulaciones',
                                'requerimiento' => $requerimiento->id,
                            ])"
                        >
                            Ver perfil
                        </x-button>

                        @if ($postulacion->estaContratada())
                            <x-badge variant="info">Contratado</x-badge>
                        @elseif ($postulacion->estaEvaluada())
                            <x-badge variant="success">Evaluado</x-badge>
                            <form method="POST" action="{{ route('postulaciones.cambiarEstado', $postulacion) }}">
                                @csrf
                                <input type="hidden" name="tab" value="cv">
                                <x-button type="submit" variant="secondary" size="sm" :disabled="! $pipelineAbierto" :title="$avisoPipeline">Degradar</x-button>
                            </form>
                        @else
                            <x-badge variant="pending">Inicial</x-badge>
                            <form method="POST" action="{{ route('postulaciones.cambiarEstado', $postulacion) }}">
                                @csrf
                                <input type="hidden" name="tab" value="cv">
                                <x-button type="submit" variant="success" size="sm" :disabled="! $pipelineAbierto" :title="$avisoPipeline">Avanzar</x-button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-table>
@endif
