@if ($linkedin->isEmpty())
    <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#FAF7F2] text-amber-900">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" />
            </svg>
        </span>
        <h3 class="mt-4 text-base font-semibold text-stone-900">Aún no hay perfiles de LinkedIn</h3>
        <p class="mt-1 max-w-md text-sm text-stone-500">
            Escanea candidatos según las habilidades técnicas del requerimiento y súmalos al pipeline.
        </p>
    </div>
@else
    <x-table :headers="['Candidato', 'Contacto', 'LinkedIn', 'Acciones']">
        @foreach ($linkedin as $postulacion)
            @php
                $persona = $postulacion->persona;
                $urlPerfil = route('empleados.persona.show', [
                    'persona' => $postulacion->fk_persona,
                    'from' => 'postulaciones',
                    'requerimiento' => $requerimiento->id,
                ]);
            @endphp

            <tr>
                <td class="px-6 py-4">
                    <a
                        href="{{ $urlPerfil }}"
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
                    @if ($postulacion->enlace_perfil)
                        <a
                            href="{{ $postulacion->enlace_perfil }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 text-sm font-medium text-amber-900 transition hover:text-amber-950"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-4.5-4.5h7.5m0 0v7.5m0-7.5L10.5 13.5" />
                            </svg>
                            Abrir en LinkedIn
                        </a>
                    @else
                        <span class="text-xs text-stone-500">Sin enlace</span>
                    @endif
                </td>

                <td class="px-6 py-4">
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <x-button
                            variant="secondary"
                            size="sm"
                            :href="$urlPerfil"
                        >
                            Ver perfil
                        </x-button>
                        @if ($postulacion->estaContratada())
                            <x-badge variant="info">Contratado</x-badge>
                        @elseif ($postulacion->estaEvaluada())
                            <x-badge variant="success">Evaluado</x-badge>
                            <form method="POST" action="{{ route('postulaciones.cambiarEstado', $postulacion) }}">
                                @csrf
                                <input type="hidden" name="tab" value="linkedin">
                                <x-button type="submit" variant="secondary" size="sm" :disabled="! $pipelineAbierto" :title="$avisoPipeline">Degradar</x-button>
                            </form>
                        @else
                            <x-badge variant="pending">Inicial</x-badge>
                            <form method="POST" action="{{ route('postulaciones.cambiarEstado', $postulacion) }}">
                                @csrf
                                <input type="hidden" name="tab" value="linkedin">
                                <x-button type="submit" variant="success" size="sm" :disabled="! $pipelineAbierto" :title="$avisoPipeline">Avanzar</x-button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-table>
@endif
