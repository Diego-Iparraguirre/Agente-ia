<x-admin-layout title="Postulaciones">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <span class="text-stone-500">Gestión de personal</span>
            <span class="text-stone-300">/</span>
            <span class="font-medium text-stone-900">Postulaciones</span>
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-button variant="secondary" size="sm" :href="route('requerimientos.index')">
            Ver requerimientos
        </x-button>
    </x-slot>

    @php
        $filtros = [
            'todos' => 'Todos',
            'firmado' => 'Firmados',
            'completo' => 'Completos',
            'finalizado' => 'Finalizados',
        ];
    @endphp

    <div class="space-y-6">
        <header>
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Reclutamiento</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Postulaciones</h1>
            <p class="mt-2 max-w-2xl text-base text-stone-500">
                Selecciona un requerimiento para gestionar su pipeline de candidatos internos, currículums y perfiles de LinkedIn.
            </p>
        </header>

        <form
            method="GET"
            action="{{ route('postulaciones.index') }}"
            class="flex flex-col gap-4 rounded-xl border border-stone-200 bg-white p-4 shadow-sm lg:flex-row lg:items-end lg:justify-between"
            role="search"
            x-data="filtrosDinamicos"
            x-on:submit.prevent="actualizar()"
        >
            <input type="hidden" name="estado" value="{{ $estado }}">

            <nav class="flex flex-wrap items-center gap-2" aria-label="Filtrar requerimientos por estado" data-dinamico="pills">
                @foreach ($filtros as $valor => $etiqueta)
                    <a
                        href="{{ route('postulaciones.index', array_filter(['estado' => $valor, 'q' => $busqueda])) }}"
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

            <x-busqueda class="lg:w-80" :value="$busqueda" placeholder="Nombre del requerimiento" />

            <noscript>
                <x-button type="submit" variant="primary" size="sm">Filtrar</x-button>
            </noscript>
        </form>

        <div data-dinamico="resultados" class="space-y-6">
        @if ($requerimientos->isEmpty())
            <x-card>
                <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#FAF7F2] text-amber-900">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                        </svg>
                    </span>

                    <h2 class="mt-4 text-lg font-semibold text-stone-900">
                        {{ $busqueda !== '' ? 'Sin requerimientos para la búsqueda' : match ($estado) {
                            'todos' => 'Aún no hay requerimientos',
                            'firmado' => 'No hay requerimientos firmados',
                            default => 'Sin requerimientos en este estado',
                        } }}
                    </h2>
                    <p class="mt-1 max-w-md text-sm text-stone-500">
                        {{ $busqueda !== '' ? 'Prueba con otro nombre o cambia el filtro de estado.' : match ($estado) {
                            'todos' => 'Crea y firma un requerimiento para comenzar a recibir postulaciones.',
                            'firmado' => 'Firma un requerimiento para abrir su proceso de postulación, o revisa los completos en el filtro correspondiente.',
                            default => 'Prueba con otro filtro para ver los procesos disponibles.',
                        } }}
                    </p>

                    <x-button variant="primary" class="mt-6" :href="route('requerimientos.index')">
                        Ir a requerimientos
                    </x-button>
                </div>
            </x-card>
        @else
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($requerimientos as $requerimiento)
                    @php
                        $persona = $requerimiento->empleado?->persona;
                        $reclutador = trim(($persona?->nombres ?? '').' '.($persona?->apellidos ?? ''));
                        $estados = [
                            'pendiente' => ['variante' => 'pending', 'etiqueta' => 'Pendiente'],
                            'firmado' => ['variante' => 'success', 'etiqueta' => 'Firmado'],
                            'completo' => ['variante' => 'info', 'etiqueta' => 'Completo'],
                            'finalizado' => ['variante' => 'danger', 'etiqueta' => 'Finalizado'],
                        ];
                        $estadoRequerimiento = $estados[$requerimiento->estado] ?? ['variante' => 'pending', 'etiqueta' => ucfirst($requerimiento->estado)];
                        $contratados = (int) ($requerimiento->postulaciones_contratadas_count ?? 0);
                        $vacantes = (int) $requerimiento->cantidad_vacantes;
                        $avance = $vacantes > 0 ? min(100, (int) round(($contratados / $vacantes) * 100)) : 0;
                    @endphp

                    <a
                        href="{{ route('postulaciones.show', $requerimiento) }}"
                        class="group flex flex-col rounded-2xl border border-stone-200 bg-white p-6 shadow-sm transition hover:border-amber-900/40 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-900 focus-visible:ring-offset-2"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                    {{ $requerimiento->departamento?->nombre_departamento ?? 'Sin departamento' }}
                                </p>
                                <h2 class="mt-1 line-clamp-2 text-lg font-semibold text-stone-900 group-hover:text-amber-900">
                                    {{ $requerimiento->titulo }}
                                </h2>
                            </div>

                            <x-badge :variant="$estadoRequerimiento['variante']">
                                {{ $estadoRequerimiento['etiqueta'] }}
                            </x-badge>
                        </div>

                        <dl class="mt-5 space-y-2 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-stone-500">Fecha límite</dt>
                                <dd class="font-medium text-stone-900">
                                    {{ $requerimiento->fecha_limite?->format('d/m/Y') ?? 'No definida' }}
                                </dd>
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-stone-500">Reclutador</dt>
                                <dd class="truncate font-medium text-stone-900">
                                    {{ $reclutador !== '' ? $reclutador : '—' }}
                                </dd>
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-stone-500">Modalidad</dt>
                                <dd class="font-medium text-stone-900">
                                    {{ $requerimiento->modalidad?->nombre_modalidad ?? '—' }}
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-5 border-t border-stone-100 pt-4">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-stone-700">
                                    {{ $contratados }} de {{ $vacantes }} vacantes cubiertas
                                </span>
                                <span class="flex items-center gap-2 text-stone-500">
                                    @if ($requerimiento->escaneo_linkedin_activo)
                                        <span class="inline-flex items-center gap-1 font-medium text-amber-900" title="Escaneo de LinkedIn en segundo plano">
                                            <svg class="h-3 w-3 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                            </svg>
                                            Escaneando LinkedIn
                                        </span>
                                        <span aria-hidden="true">·</span>
                                    @endif
                                    {{ $requerimiento->postulaciones_count }} postulaciones
                                </span>
                            </div>

                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-stone-100">
                                <div class="h-full rounded-full bg-emerald-600" style="width: {{ $avance }}%"></div>
                            </div>
                        </div>

                        <div class="mt-5 flex items-center justify-end gap-2 text-sm font-medium text-amber-900">
                            Gestionar pipeline
                            <svg class="h-4 w-4 transition group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </div>
                    </a>
                @endforeach
            </div>

            @if ($requerimientos->hasPages())
                <div class="flex justify-end">
                    {{ $requerimientos->links() }}
                </div>
            @endif
        @endif
        </div>
    </div>
</x-admin-layout>
