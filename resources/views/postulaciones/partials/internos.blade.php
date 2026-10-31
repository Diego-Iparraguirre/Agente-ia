@if (count($internos) === 0)
    <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#FAF7F2] text-amber-900">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0z" />
            </svg>
        </span>
        <h3 class="mt-4 text-base font-semibold text-stone-900">Sin colaboradores internos activos</h3>
        <p class="mt-1 max-w-md text-sm text-stone-500">
            Registra empleados activos con habilidades técnicas para encontrar coincidencias con este requerimiento.
        </p>
        <x-button variant="secondary" class="mt-5" :href="route('empleados.create')">Registrar empleado</x-button>
    </div>
@else
    <x-table :headers="['Candidato', 'Contacto', 'Coincidencia', 'Acciones']">
        @foreach ($internos as $candidato)
            @php
                $persona = $candidato['persona'];
                $postulacion = $candidato['postulacion'];
                $porcentaje = (int) $candidato['porcentaje'];
                $varianteMatch = $porcentaje >= 70 ? 'success' : ($porcentaje >= 40 ? 'info' : 'pending');
                $urlPerfil = route('empleados.show', [
                    'empleado' => $candidato['empleado'],
                    'from' => 'postulaciones',
                    'requerimiento' => $requerimiento->id,
                ]);
            @endphp

            <tr>
                <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-semibold text-amber-900">
                            {{ mb_strtoupper(mb_substr($persona->nombres ?? 'C', 0, 1).mb_substr($persona->apellidos ?? '', 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <a
                                href="{{ $urlPerfil }}"
                                class="block truncate font-medium text-stone-900 underline-offset-2 transition hover:text-amber-900 hover:underline"
                            >
                                {{ $persona->nombre_completo }}
                            </a>
                            <p class="mt-0.5 text-xs text-stone-500">
                                {{ $candidato['empleado']->rol?->nombre_rol ?? 'Personal interno' }}
                            </p>
                        </div>
                    </div>
                </td>

                <td class="px-6 py-4">
                    <p class="text-stone-900">{{ $persona->celular ?: 'Sin celular' }}</p>
                    <p class="mt-0.5 text-xs text-stone-500">{{ $persona->correo ?: 'Sin correo registrado' }}</p>
                </td>

                <td class="px-6 py-4">
                    <x-badge :variant="$varianteMatch">{{ $porcentaje }}%</x-badge>
                    <p class="mt-1 text-[11px] text-stone-500">
                        {{ count($candidato['coincidencias']) }} de {{ count($tecnicas) }} habilidades
                    </p>

                    @if (count($candidato['coincidencias']))
                        <p class="mt-1 text-[11px] text-stone-500">
                            Coincide en {{ implode(', ', $candidato['coincidencias']) }}
                        </p>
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

                        @if ($postulacion?->estaContratada())
                            <x-badge variant="info">Contratado</x-badge>
                        @elseif ($postulacion?->estaEvaluada())
                            <x-badge variant="success">En evaluación</x-badge>
                        @else
                            <form method="POST" action="{{ route('postulaciones.internos.avanzar', [$requerimiento, $candidato['empleado']]) }}">
                                @csrf
                                <input type="hidden" name="tab" value="internos">
                                <x-button type="submit" variant="success" size="sm" :disabled="! $pipelineAbierto" :title="$avisoPipeline">
                                    Avanzar
                                </x-button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-table>
@endif
