<x-admin-layout title="Contrataciones">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <span class="text-stone-500">Gestión de personal</span>
            <span class="text-stone-300">/</span>
            <span class="font-medium text-stone-900">Contrataciones</span>
        </div>
    </x-slot>

    @php
        $vistas = ['activos' => 'Activos ('.$totalActivos.')', 'liberados' => 'Liberados ('.$totalLiberados.')'];
        $hayFiltros = $busqueda !== '' || $fin !== null;
        $campo = 'block w-full rounded-lg border-stone-300 bg-white py-2 pl-3 pr-9 text-sm text-stone-900 shadow-sm focus:border-amber-900 focus:ring-amber-900';
    @endphp

    <div class="-m-8 min-h-[calc(100vh-4rem)] bg-white p-8">
        <div class="space-y-6">
            <header>
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Gestión de personal</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Contrataciones</h1>
                <p class="mt-2 max-w-2xl text-base text-stone-500">
                    Personas contratadas en cada requerimiento. Libera a quienes terminan su contrato para que vuelvan a estar disponibles.
                </p>
            </header>

            <form
                method="GET"
                action="{{ route('contrataciones.index') }}"
                class="space-y-4 rounded-xl border border-stone-200 bg-white p-4 shadow-sm"
                role="search"
                x-data="filtrosDinamicos"
                x-on:submit.prevent="actualizar()"
                x-on:change="actualizar()"
            >
                <input type="hidden" name="vista" value="{{ $vista }}">

                <div class="flex flex-col gap-4 lg:flex-row lg:items-end">
                    <x-busqueda class="flex-1" :value="$busqueda" placeholder="Persona o requerimiento" />

                    @if ($vista === 'activos')
                        <div class="lg:w-64">
                            <label for="fin" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">Fin de contrato</label>
                            <select id="fin" name="fin" class="{{ $campo }}">
                                <option value="">Todos</option>
                                @foreach ($filtrosFin as $valor => $texto)
                                    <option value="{{ $valor }}" @selected($fin === $valor)>{{ $texto }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <noscript>
                        <x-button type="submit" variant="secondary" size="sm">Filtrar</x-button>
                    </noscript>
                </div>

                <div class="flex flex-col gap-3 border-t border-stone-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <nav class="flex flex-wrap items-center gap-2" aria-label="Contrataciones activas o liberadas">
                        @foreach ($vistas as $valor => $etiqueta)
                            <a
                                href="{{ route('contrataciones.index', array_filter(['vista' => $valor, 'q' => $busqueda ?: null])) }}"
                                @class([
                                    'inline-flex items-center rounded-full px-3.5 py-1.5 text-sm font-medium transition-colors',
                                    'bg-amber-900 text-white shadow-sm' => $vista === $valor,
                                    'border border-stone-300 bg-[#EFE9E1] text-stone-900 hover:bg-[#E5DDCF]' => $vista !== $valor,
                                ])
                            >
                                {{ $etiqueta }}
                            </a>
                        @endforeach
                    </nav>

                    <div class="flex items-center gap-3 text-xs text-stone-500" data-dinamico="resumen">
                        <span>{{ $contrataciones->total() }} {{ $contrataciones->total() === 1 ? 'resultado' : 'resultados' }}</span>
                        @if ($hayFiltros)
                            <x-button variant="secondary" size="sm" :href="route('contrataciones.index', ['vista' => $vista])">Limpiar filtros</x-button>
                        @endif
                    </div>
                </div>
            </form>

            <div data-dinamico="resultados" class="space-y-6">
                @if ($contrataciones->isEmpty())
                    <x-card>
                        <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
                            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#FAF7F2] text-amber-900">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>
                            <h2 class="mt-4 text-lg font-semibold text-stone-900">
                                @if ($hayFiltros)
                                    Sin resultados para los filtros
                                @elseif ($vista === 'liberados')
                                    Aún no hay contrataciones liberadas
                                @else
                                    Aún no hay contrataciones activas
                                @endif
                            </h2>
                            <p class="mt-1 max-w-md text-sm text-stone-500">
                                {{ $hayFiltros
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : 'Las personas contratadas desde el pipeline de Postulaciones aparecerán aquí.' }}
                            </p>
                        </div>
                    </x-card>
                @else
                    <x-table :headers="$vista === 'liberados'
                        ? ['Persona', 'Requerimiento', 'Contratado', 'Liberado', 'Motivo']
                        : ['Persona', 'Requerimiento', 'Contratado', 'Fin de contrato', 'Acciones']">
                        @foreach ($contrataciones as $postulacion)
                            @php
                                $persona = $postulacion->postulante();
                                $empleado = $postulacion->persona?->empleado;
                                $urlPerfil = $postulacion->fk_persona
                                    ? route('empleados.persona.show', $postulacion->fk_persona)
                                    : ($postulacion->fk_candidato ? route('postulaciones.candidato.show', $postulacion->fk_candidato) : null);
                                $dias = $postulacion->diasParaFinContrato();
                            @endphp

                            <tr data-contratacion="{{ $postulacion->id }}">
                                <td class="px-6 py-4">
                                    @if ($urlPerfil)
                                        <a href="{{ $urlPerfil }}" class="font-medium text-stone-900 transition hover:text-amber-900">
                                            {{ $persona?->nombre_completo ?? 'Candidato sin nombre' }}
                                        </a>
                                    @else
                                        <span class="font-medium text-stone-900">{{ $persona?->nombre_completo ?? 'Candidato sin nombre' }}</span>
                                    @endif
                                    <p class="mt-0.5 text-xs text-stone-500">
                                        {{ $postulacion->origen?->nombre_origen ?? 'Candidato' }}
                                        @if ($empleado && ! $empleado->activo)
                                            · Empleado deshabilitado
                                        @endif
                                    </p>
                                </td>

                                <td class="px-6 py-4">
                                    @if ($postulacion->requerimiento)
                                        <a href="{{ route('postulaciones.show', $postulacion->requerimiento) }}" class="text-stone-900 transition hover:text-amber-900">
                                            {{ $postulacion->requerimiento->titulo }}
                                        </a>
                                    @else
                                        <span class="text-stone-500">—</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-6 py-4 text-stone-900">
                                    {{ $postulacion->contratado_at?->format('d/m/Y') ?? '—' }}
                                </td>

                                @if ($vista === 'liberados')
                                    <td class="whitespace-nowrap px-6 py-4 text-stone-900">
                                        {{ $postulacion->liberado_at?->format('d/m/Y') ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <x-badge variant="pending">{{ $postulacion->motivoLiberacionEtiqueta() ?? '—' }}</x-badge>
                                        @if ($postulacion->observacion_liberacion)
                                            <p class="mt-1 max-w-xs text-xs text-stone-500">{{ $postulacion->observacion_liberacion }}</p>
                                        @endif
                                    </td>
                                @else
                                    <td class="whitespace-nowrap px-6 py-4">
                                        @if ($dias === null)
                                            <span class="text-stone-500">Sin fecha</span>
                                        @else
                                            <p class="text-stone-900">{{ $postulacion->fin_contrato->format('d/m/Y') }}</p>
                                            @if ($dias < 0)
                                                <x-badge variant="danger">Vencido hace {{ abs($dias) }} {{ abs($dias) === 1 ? 'día' : 'días' }}</x-badge>
                                            @elseif ($dias === 0)
                                                <x-badge variant="danger">Termina hoy</x-badge>
                                            @elseif ($dias <= 15)
                                                <x-badge variant="pending">Termina en {{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}</x-badge>
                                            @endif
                                        @endif
                                    </td>

                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap items-center justify-end gap-2">
                                            @php
                                                $erroresFin = (string) old('fin_id') === (string) $postulacion->id && $errors->finContrato->any();
                                            @endphp
                                            <x-confirm-modal
                                                title="Fecha de fin de contrato"
                                                :description="'Define hasta cuándo va el contrato de '.($persona?->nombre_completo ?? 'esta persona').'. Déjala vacía si es indefinido.'"
                                                confirm-label="Guardar"
                                                variant="primary"
                                                trigger-variant="secondary"
                                                trigger-size="sm"
                                                method="PATCH"
                                                :action="route('contrataciones.actualizarFin', $postulacion)"
                                                :open="$erroresFin"
                                            >
                                                <x-slot name="body">
                                                    <input type="hidden" name="fin_id" value="{{ $postulacion->id }}">
                                                    @if ($erroresFin)
                                                        <p class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700" role="alert">{{ $errors->finContrato->first() }}</p>
                                                    @endif
                                                    <div>
                                                        <label for="fin-contrato-{{ $postulacion->id }}" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">Fin de contrato</label>
                                                        <input
                                                            id="fin-contrato-{{ $postulacion->id }}"
                                                            type="date"
                                                            name="fin_contrato"
                                                            min="{{ today()->toDateString() }}"
                                                            value="{{ $postulacion->fin_contrato?->toDateString() }}"
                                                            class="block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 shadow-sm focus:border-amber-900 focus:ring-amber-900"
                                                        >
                                                    </div>
                                                </x-slot>

                                                {{ $postulacion->fin_contrato ? 'Editar fin' : 'Definir fin' }}
                                            </x-confirm-modal>

                                            @include('contrataciones.partials.modal-liberar', ['postulacion' => $postulacion, 'nombre' => $persona?->nombre_completo])
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </x-table>

                    @if ($contrataciones->hasPages())
                        <div class="flex justify-end">
                            {{ $contrataciones->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-admin-layout>
