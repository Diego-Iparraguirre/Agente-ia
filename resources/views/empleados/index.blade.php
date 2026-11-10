<x-admin-layout title="Empleados">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <span class="text-stone-500">Gestión de personal</span>
            <span class="text-stone-300">/</span>
            <span class="font-medium text-stone-900">Empleados</span>
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-button variant="primary" size="sm" :href="route('empleados.create')">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Nuevo empleado
        </x-button>
    </x-slot>

    @php
        $filtrosRol = $rolSeleccionado ? ['rol' => $rolSeleccionado] : [];
        $estados = [
            'todos' => 'Todos',
            'activo' => 'Activos',
            'inactivo' => 'Inactivos',
        ];
        // The default view (active employees) is not considered a filter.
        $hayFiltros = $estado !== 'activo' || $rolSeleccionado !== null || $busqueda !== '' || $soloIncompletos;
        // Query string shared by the state pills so they keep the other filters.
        $filtrosActuales = array_filter([
            'rol' => $rolSeleccionado,
            'q' => $busqueda !== '' ? $busqueda : null,
            'incompletos' => $soloIncompletos ? 1 : null,
        ]);
    @endphp

    <div class="-m-8 min-h-[calc(100vh-4rem)] bg-white p-8">
        <div class="space-y-6">
            <header>
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Administración de personal</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Empleados</h1>
                <p class="mt-2 max-w-2xl text-base text-stone-500">
                    Administra el personal interno, sus roles y competencias registradas.
                </p>
            </header>

            <div data-dinamico="aviso-incompletos">
                @if ($totalIncompletos > 0)
                    <div class="flex flex-col gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 sm:flex-row sm:items-center sm:justify-between" role="status" data-aviso-incompletos>
                        <div class="flex items-start gap-2">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-700" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.008v.008H12v-.008zM21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <p>
                                <span class="font-semibold">
                                    {{ $totalIncompletos }} {{ $totalIncompletos === 1 ? 'empleado tiene' : 'empleados tienen' }} datos incompletos.
                                </span>
                                Completa su contacto, correo y habilidades para que el registro sea válido. Suele ocurrir con los candidatos recién contratados desde CV o LinkedIn.
                            </p>
                        </div>
                        @if ($soloIncompletos)
                            <x-button variant="secondary" size="sm" class="shrink-0" :href="route('empleados.index', array_filter(['estado' => $estado, 'rol' => $rolSeleccionado, 'q' => $busqueda ?: null]))">Ver todos</x-button>
                        @else
                            <x-button variant="primary" size="sm" class="shrink-0" :href="route('empleados.index', array_filter(['estado' => $estado, 'rol' => $rolSeleccionado, 'q' => $busqueda ?: null, 'incompletos' => 1]))">Ver incompletos</x-button>
                        @endif
                    </div>
                @endif
            </div>

            <form
                method="GET"
                action="{{ route('empleados.index') }}"
                class="space-y-4 rounded-xl border border-stone-200 bg-white p-4 shadow-sm"
                role="search"
                x-data="filtrosDinamicos"
                x-on:submit.prevent="actualizar()"
                x-on:change="actualizar()"
            >
                <input type="hidden" name="estado" value="{{ $estado }}">
                @if ($soloIncompletos)
                    <input type="hidden" name="incompletos" value="1">
                @endif

                <div class="flex flex-col gap-4 lg:flex-row lg:items-end">
                    <x-busqueda class="flex-1" :value="$busqueda" placeholder="Nombres y/o apellidos" />

                    <div class="lg:w-56">
                        <label for="rol" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">
                            Rol
                        </label>
                        <select
                            id="rol"
                            name="rol"
                            class="block w-full rounded-lg border-stone-300 bg-white py-2 pl-3 pr-9 text-sm text-stone-900 shadow-sm focus:border-amber-900 focus:ring-amber-900"
                        >
                            <option value="">Todos los roles</option>
                            @foreach ($roles as $rol)
                                <option value="{{ $rol->id }}" @selected((string) $rolSeleccionado === (string) $rol->id)>
                                    {{ $rol->nombre_rol }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <noscript>
                        <x-button type="submit" variant="secondary" size="sm">Filtrar</x-button>
                    </noscript>
                </div>

                <div class="flex flex-col gap-3 border-t border-stone-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <nav class="flex flex-wrap items-center gap-2" aria-label="Filtrar por estado" data-dinamico="pills">
                        @foreach ($estados as $valor => $etiqueta)
                            <a
                                href="{{ route('empleados.index', array_merge($filtrosActuales, ['estado' => $valor])) }}"
                                @class([
                                    'inline-flex items-center rounded-full px-3.5 py-1.5 text-sm font-medium transition-colors',
                                    'bg-amber-900 text-white shadow-sm' => $estado === $valor,
                                    'border border-stone-300 bg-[#EFE9E1] text-stone-900 hover:bg-[#E5DDCF]' => $estado !== $valor,
                                ])
                            >
                                {{ $etiqueta }}
                            </a>
                        @endforeach
                    </nav>

                    <div class="flex items-center gap-3 text-xs text-stone-500" data-dinamico="resumen">
                        <span>{{ $empleados->total() }} {{ $empleados->total() === 1 ? 'empleado' : 'empleados' }}</span>
                        @if ($hayFiltros)
                            <x-button variant="secondary" size="sm" :href="route('empleados.index')">Limpiar filtros</x-button>
                        @endif
                    </div>
                </div>
            </form>

            <div data-dinamico="resultados" class="space-y-6">
            @if ($empleados->isEmpty())
                <x-card>
                    <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#FAF7F2] text-amber-900">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                            </svg>
                        </span>

                        <h2 class="mt-4 text-lg font-semibold text-stone-900">
                            {{ $hayFiltros ? 'Sin resultados para los filtros' : 'Aún no hay empleados activos' }}
                        </h2>
                        <p class="mt-1 max-w-md text-sm text-stone-500">
                            {{ $hayFiltros
                                ? 'Prueba con otro estado o rol, o limpia los filtros para volver al personal activo.'
                                : 'Registra al primer colaborador para comenzar a administrar el personal interno.' }}
                        </p>

                        @if ($hayFiltros)
                            <x-button variant="secondary" class="mt-6" :href="route('empleados.index')">
                                Limpiar filtros
                            </x-button>
                        @else
                            <x-button variant="primary" class="mt-6" :href="route('empleados.create')">
                                Registrar empleado
                            </x-button>
                        @endif
                    </div>
                </x-card>
            @else
                <x-table :headers="['Empleado', 'Contacto', 'Rol asignado', 'Fecha de incorporación', 'Estado', 'Acciones']">
                    @foreach ($empleados as $empleado)
                        @php
                            $persona = $empleado->persona;
                            $nombreCompleto = trim(($persona?->nombres ?? '').' '.($persona?->apellidos ?? ''));
                            $nombreCompleto = $nombreCompleto !== '' ? $nombreCompleto : 'Empleado sin datos personales';
                        @endphp

                        <tr>
                            <td class="px-6 py-4">
                                <a
                                    href="{{ route('empleados.show', $empleado) }}"
                                    class="font-medium text-stone-900 transition hover:text-amber-900"
                                >
                                    {{ $nombreCompleto }}
                                </a>
                                @php
                                    $faltantes = $persona?->camposFaltantes() ?? ['Datos personales'];
                                    $origenContratacion = $persona?->candidatoOrigen;
                                @endphp
                                <p class="mt-0.5 text-xs text-stone-500">
                                    {{ $origenContratacion ? 'Contratado desde CV/LinkedIn' : 'Personal interno' }}
                                </p>
                                @if ($faltantes !== [])
                                    <span class="mt-1 inline-flex" title="Faltan: {{ implode(', ', $faltantes) }}" data-empleado-incompleto>
                                        <x-badge variant="pending">Datos incompletos</x-badge>
                                    </span>
                                @endif
                            </td>

                            <td class="px-6 py-4">
                                <p class="text-stone-900">{{ $persona?->celular ?? '—' }}</p>
                                <p class="mt-0.5 text-xs text-stone-500">{{ $persona?->correo ?: 'Sin correo registrado' }}</p>
                            </td>

                            <td class="px-6 py-4 text-stone-900">
                                {{ $empleado->rol?->nombre_rol ?? '—' }}
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-stone-900">
                                {{ $empleado->fec_incorporacion?->format('d/m/Y') ?? '—' }}
                            </td>

                            <td class="px-6 py-4">
                                @if ($empleado->activo)
                                    <x-badge variant="success">Activo</x-badge>
                                @else
                                    <x-badge variant="danger">Inactivo</x-badge>
                                @endif
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <x-button variant="secondary" size="sm" :href="route('empleados.show', $empleado)">
                                        Ver
                                    </x-button>

                                    <x-button :variant="$faltantes !== [] ? 'primary' : 'secondary'" size="sm" :href="route('empleados.edit', $empleado)">
                                        {{ $faltantes !== [] ? 'Completar' : 'Editar' }}
                                    </x-button>

                                    @if (auth()->user()?->puedeEliminarDatos())
                                    <x-confirm-modal
                                        :title="$empleado->activo ? 'Deshabilitar empleado' : 'Habilitar empleado'"
                                        :description="$empleado->activo
                                            ? '¿Deshabilitar a '.$nombreCompleto.'? El registro se conservará y podrás habilitarlo nuevamente.'
                                            : '¿Habilitar a '.$nombreCompleto.'? El colaborador volverá a estar disponible para asignaciones.'"
                                        :confirm-label="$empleado->activo ? 'Deshabilitar' : 'Habilitar'"
                                        :variant="$empleado->activo ? 'danger' : 'success'"
                                        :action="route('empleados.deshabilitar', $empleado)"
                                        method="PATCH"
                                        trigger-size="sm"
                                    >
                                        {{ $empleado->activo ? 'Deshabilitar' : 'Habilitar' }}
                                    </x-confirm-modal>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                @if ($empleados->hasPages())
                    <div class="flex justify-end">
                        {{ $empleados->links() }}
                    </div>
                @endif
            @endif
            </div>
        </div>
    </div>
</x-admin-layout>
