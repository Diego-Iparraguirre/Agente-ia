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

        @php
            $estadosFiltro = [
                'todos' => 'Todos',
                'pendiente' => 'Pendientes',
                'firmado' => 'Firmados',
                'completo' => 'Completos',
            ];
            $filtroLabel = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700';
            $filtroInput = 'block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900';
        @endphp

        <form
            method="GET"
            action="{{ route('requerimientos.index') }}"
            class="space-y-4 rounded-xl border border-stone-200 bg-white p-4 shadow-sm"
            role="search"
            x-data
        >
            <input type="hidden" name="estado" value="{{ $filtros['estado'] }}">

            <div class="flex flex-col gap-4 lg:flex-row lg:items-end">
                <div class="flex-1">
                    <label for="q" class="{{ $filtroLabel }}">Buscar</label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                        <input
                            id="q"
                            name="q"
                            type="search"
                            value="{{ $filtros['q'] }}"
                            placeholder="Título del puesto o nombre del reclutador"
                            class="{{ $filtroInput }} pl-9"
                        >
                    </div>
                </div>

                <div class="lg:w-56">
                    <label for="departamento" class="{{ $filtroLabel }}">Departamento</label>
                    <select id="departamento" name="departamento" x-on:change="$el.form.submit()" class="{{ $filtroInput }} pr-9">
                        <option value="">Todos los departamentos</option>
                        @foreach ($departamentos as $departamento)
                            <option value="{{ $departamento->id }}" @selected($filtros['departamento'] === $departamento->id)>
                                {{ $departamento->nombre_departamento }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3 lg:w-80">
                    <div>
                        <label for="desde" class="{{ $filtroLabel }}">Fecha límite desde</label>
                        <input id="desde" name="desde" type="date" value="{{ $filtros['desde'] }}" x-on:change="$el.form.submit()" class="{{ $filtroInput }}">
                    </div>
                    <div>
                        <label for="hasta" class="{{ $filtroLabel }}">Hasta</label>
                        <input id="hasta" name="hasta" type="date" value="{{ $filtros['hasta'] }}" x-on:change="$el.form.submit()" class="{{ $filtroInput }}">
                    </div>
                </div>

                <x-button type="submit" variant="primary" class="shrink-0">Buscar</x-button>
            </div>

            <div class="flex flex-col gap-3 border-t border-stone-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <nav class="flex flex-wrap items-center gap-2" aria-label="Filtrar por estado">
                    @foreach ($estadosFiltro as $valor => $etiqueta)
                        <a
                            href="{{ route('requerimientos.index', array_merge(request()->except(['estado', 'page']), ['estado' => $valor])) }}"
                            @class([
                                'inline-flex items-center rounded-full px-3.5 py-1.5 text-sm font-medium transition-colors',
                                'bg-amber-900 text-white shadow-sm' => $filtros['estado'] === $valor,
                                'border border-stone-300 bg-[#EFE9E1] text-stone-900 hover:bg-[#E5DDCF]' => $filtros['estado'] !== $valor,
                            ])
                        >
                            {{ $etiqueta }}
                        </a>
                    @endforeach
                </nav>

                <div class="flex items-center gap-3 text-xs text-stone-500">
                    <span>{{ $requerimientos->total() }} {{ $requerimientos->total() === 1 ? 'requerimiento' : 'requerimientos' }}</span>
                    @if ($hayFiltros)
                        <x-button variant="secondary" size="sm" :href="route('requerimientos.index')">Limpiar filtros</x-button>
                    @endif
                </div>
            </div>
        </form>

        @if ($requerimientos->isEmpty())
            <x-card>
                <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#FAF7F2] text-amber-900">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                    </span>

                    <h2 class="mt-4 text-lg font-semibold text-stone-900">
                        {{ $hayFiltros ? 'Sin resultados para la búsqueda' : 'Aún no hay requerimientos' }}
                    </h2>
                    <p class="mt-1 max-w-md text-sm text-stone-500">
                        {{ $hayFiltros
                            ? 'Prueba con otro término, estado, departamento o rango de fechas.'
                            : 'Crea el primer requerimiento y define el perfil del puesto con ayuda del asistente.' }}
                    </p>

                    @if ($hayFiltros)
                        <x-button variant="secondary" class="mt-6" :href="route('requerimientos.index')">
                            Limpiar filtros
                        </x-button>
                    @else
                        <x-button variant="primary" class="mt-6" :href="route('requerimientos.create')">
                            Crear requerimiento
                        </x-button>
                    @endif
                </div>
            </x-card>
        @else
            <x-table :headers="['Título', 'Vacantes', 'Departamento', 'Reclutador', 'Fecha límite', 'Estado', 'Acciones']">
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
                        <td class="min-w-[16rem] px-6 py-4">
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

                        <td class="whitespace-nowrap px-6 py-4">
                            {{-- Main actions on one row, aligned to the left; signing goes below to save width. --}}
                            <div class="flex flex-col items-start gap-2">
                                <div class="flex flex-nowrap items-center justify-start gap-2">
                                    <x-button variant="secondary" size="sm" :href="route('requerimientos.show', $requerimiento)">
                                        Ver
                                    </x-button>

                                    @unless ($firmado)
                                        <x-button variant="secondary" size="sm" :href="route('requerimientos.edit', $requerimiento)">
                                            Editar
                                        </x-button>

                                        @if (auth()->user()?->esAdmin())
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
                                        @endif
                                    @endunless
                                </div>

                                @unless ($firmado)
                                    @include('requerimientos.partials.signature-modal', [
                                        'requerimiento' => $requerimiento,
                                        'modalKey' => 'index',
                                        'origen' => 'index',
                                        'triggerSize' => 'sm',
                                    ])
                                @endunless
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
