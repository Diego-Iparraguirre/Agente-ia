<x-admin-layout title="Requerimientos">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <span class="text-stone-500">Gestión de personal</span>
            <span class="text-stone-300">/</span>
            <span class="font-medium text-stone-900">Requerimientos</span>
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-button variant="primary" size="sm" :href="route('requerimientos.create')">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Nuevo requerimiento
        </x-button>
    </x-slot>

    <div class="space-y-6">
        <header>
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Procesos de selección</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Requerimientos de personal</h1>
            <p class="mt-2 max-w-2xl text-base text-stone-500">
                Administra las solicitudes de personal, su perfil de competencias y el estado de su firma digital.
            </p>
        </header>

        @if ($requerimientos->isEmpty())
            <x-card>
                <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#FAF7F2] text-amber-900">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                    </span>

                    <h2 class="mt-4 text-lg font-semibold text-stone-900">Aún no hay requerimientos</h2>
                    <p class="mt-1 max-w-md text-sm text-stone-500">
                        Crea el primer requerimiento y define el perfil del puesto con ayuda del asistente.
                    </p>

                    <x-button variant="primary" class="mt-6" :href="route('requerimientos.create')">
                        Crear requerimiento
                    </x-button>
                </div>
            </x-card>
        @else
            <x-table :headers="['Título', 'Vacantes', 'Departamento', 'Reclutador', 'Fecha límite', 'Estado de firma', 'Acciones']">
                @foreach ($requerimientos as $requerimiento)
                    @php
                        $persona = $requerimiento->empleado?->persona;
                        $reclutador = trim(($persona?->nombres ?? '').' '.($persona?->apellidos ?? ''));
                        $firmado = $requerimiento->estaFirmado();
                        $estados = [
                            'pendiente' => ['variante' => 'pending', 'etiqueta' => 'Pendiente'],
                            'firmado' => ['variante' => 'success', 'etiqueta' => 'Firmado'],
                            'completo' => ['variante' => 'info', 'etiqueta' => 'Completo'],
                        ];
                        $estado = $estados[$requerimiento->estado] ?? ['variante' => 'pending', 'etiqueta' => ucfirst($requerimiento->estado)];
                    @endphp

                    <tr>
                        <td class="px-6 py-4">
                            <a
                                href="{{ route('requerimientos.show', $requerimiento) }}"
                                class="font-medium text-stone-900 transition hover:text-amber-900"
                            >
                                {{ $requerimiento->titulo }}
                            </a>
                            <p class="mt-0.5 text-xs text-stone-500">
                                {{ $requerimiento->modalidad?->nombre_modalidad ?? 'Sin modalidad' }}
                            </p>
                        </td>

                        <td class="px-6 py-4 text-stone-900">{{ $requerimiento->cantidad_vacantes }}</td>

                        <td class="px-6 py-4 text-stone-900">
                            {{ $requerimiento->departamento?->nombre_departamento ?? '—' }}
                        </td>

                        <td class="px-6 py-4 text-stone-900">
                            {{ $reclutador !== '' ? $reclutador : '—' }}
                        </td>

                        <td class="whitespace-nowrap px-6 py-4 text-stone-900">
                            {{ $requerimiento->fecha_limite?->format('d/m/Y') ?? '—' }}
                        </td>

                        <td class="px-6 py-4">
                            <x-badge :variant="$estado['variante']">{{ $estado['etiqueta'] }}</x-badge>
                        </td>

                        <td class="px-6 py-4">
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <x-button variant="secondary" size="sm" :href="route('requerimientos.show', $requerimiento)">
                                    Ver
                                </x-button>

                                @if ($firmado)
                                    <x-badge variant="success">Aprobado</x-badge>
                                @else
                                    <x-button variant="secondary" size="sm" :href="route('requerimientos.edit', $requerimiento)">
                                        Editar
                                    </x-button>

                                    <x-confirm-modal
                                        title="Eliminar requerimiento"
                                        description="¿Eliminar este requerimiento? Esta acción no se puede deshacer."
                                        confirm-label="Eliminar"
                                        variant="danger"
                                        :action="route('requerimientos.destroy', $requerimiento)"
                                        method="DELETE"
                                        trigger-size="sm"
                                    >
                                        Eliminar
                                    </x-confirm-modal>

                                    <x-confirm-modal
                                        title="Aprobar y firmar"
                                        description="¿Aprobar y firmar este requerimiento? Después de firmarlo no podrá editarse ni eliminarse."
                                        confirm-label="Aprobar y firmar"
                                        variant="success"
                                        :action="route('requerimientos.aprobar', $requerimiento)"
                                        trigger-size="sm"
                                    >
                                        Aprobar y firmar
                                    </x-confirm-modal>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>

            @if ($requerimientos->hasPages())
                <div class="flex justify-end">
                    {{ $requerimientos->links() }}
                </div>
            @endif
        @endif
    </div>
</x-admin-layout>
