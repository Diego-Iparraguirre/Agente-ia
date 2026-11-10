@php
    $persona = $persona ?? $empleado?->persona;
    $desdePostulaciones = request()->query('from') === 'postulaciones';
    $requerimientoId = request()->query('requerimiento');
    $urlVolver = $desdePostulaciones
        ? ($requerimientoId ? route('postulaciones.show', $requerimientoId) : route('postulaciones.index'))
        : route('empleados.index');
    $nombreCompleto = trim(($persona?->nombres ?? '').' '.($persona?->apellidos ?? ''));
    $nombreCompleto = $nombreCompleto !== ''
        ? $nombreCompleto
        : ($empleado ? 'Empleado sin datos personales' : 'Candidato sin datos personales');
    $tecnicas = $persona?->habilidadesTecnicas() ?? [];
    $habilidadesRequeridas = $habilidadesRequeridas ?? null;
    $coincidencia = app(\App\Services\Postulacion\CoincidenciaHabilidades::class);
    $resumenCoincidencia = $habilidadesRequeridas !== null
        ? $coincidencia->calcular($habilidadesRequeridas, $tecnicas)
        : null;
    $blandas = $persona?->habilidadesBlandas() ?? [];
    $etiquetaExpediente = $empleado ? 'Expediente de personal' : 'Perfil del candidato';
@endphp

<x-admin-layout :title="($empleado ? 'Empleado' : 'Candidato').' · '.$nombreCompleto">
    <x-slot name="header">
        <div class="flex min-w-0 items-center gap-2 text-sm">
            <a
                href="{{ $desdePostulaciones ? route('postulaciones.index') : route('empleados.index') }}"
                class="shrink-0 text-stone-500 transition hover:text-stone-900"
            >
                {{ $desdePostulaciones ? 'Postulaciones' : 'Empleados' }}
            </a>
            <span class="text-stone-300">/</span>
            <span class="truncate font-medium text-stone-900">{{ $nombreCompleto }}</span>
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-button variant="secondary" size="sm" :href="$urlVolver">Volver</x-button>
        @if ($empleado && ! $desdePostulaciones)
            <x-button variant="primary" size="sm" :href="route('empleados.edit', $empleado)">Editar</x-button>
        @endif
    </x-slot>

    <div class="-m-8 min-h-[calc(100vh-4rem)] bg-white p-8">
        @php
            $faltantesEmpleado = $empleado && $persona instanceof \App\Models\Persona ? $persona->camposFaltantes() : [];
        @endphp

        @if ($faltantesEmpleado !== [])
            <div class="mx-auto mb-6 flex max-w-4xl flex-col gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 sm:flex-row sm:items-center sm:justify-between" role="status" data-aviso-incompleto>
                <p>
                    <span class="font-semibold">Registro incompleto.</span>
                    Faltan: {{ implode(', ', $faltantesEmpleado) }}.
                </p>
                <x-button variant="primary" size="sm" class="shrink-0" :href="route('empleados.edit', $empleado)">Completar datos</x-button>
            </div>
        @endif

        <article class="mx-auto max-w-4xl overflow-hidden rounded-xl border border-stone-200 bg-white text-stone-900 shadow-sm">
            <div class="border-t-4 border-amber-900 p-8 md:p-10">
                <header class="flex flex-col gap-5 border-b border-stone-200 pb-6 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex items-start gap-4">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-amber-100 text-base font-semibold text-amber-900">
                            {{ mb_strtoupper(mb_substr($persona?->nombres ?? 'E', 0, 1).mb_substr($persona?->apellidos ?? '', 0, 1)) }}
                        </span>

                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-amber-900">
                                {{ $etiquetaExpediente }}
                            </p>
                            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-stone-900 sm:text-3xl">
                                {{ $nombreCompleto }}
                            </h1>
                            <p class="mt-1 text-sm text-stone-500">
                                @if ($empleado)
                                    {{ $empleado->rol?->nombre_rol ?? 'Sin rol asignado' }}
                                @else
                                    Candidato en proceso de selección
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        @if ($empleado)
                            @if ($empleado->activo)
                                <x-badge variant="success">Activo</x-badge>
                            @else
                                <x-badge variant="danger">Inactivo</x-badge>
                            @endif
                        @else
                            <x-badge variant="info">Candidato</x-badge>
                        @endif
                    </div>
                </header>

                <section class="border-b border-stone-200 py-8">
                    <div class="flex items-center gap-3">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#FAF7F2] text-xs font-semibold text-amber-900">
                            1
                        </span>
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-900">
                            Datos personales
                        </h2>
                    </div>

                    <dl class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="rounded-lg border border-stone-200 bg-[#FAF7F2] p-4">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Celular</dt>
                            <dd class="mt-1 text-sm font-medium text-stone-900">{{ $persona?->celular ?? '—' }}</dd>
                        </div>

                        <div class="rounded-lg border border-stone-200 bg-[#FAF7F2] p-4">
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Correo electrónico</dt>
                            <dd class="mt-1 break-all text-sm font-medium text-stone-900">{{ $persona?->correo ?: 'Sin correo registrado' }}</dd>
                        </div>

                        @if ($empleado)
                            <div class="rounded-lg border border-stone-200 bg-[#FAF7F2] p-4">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Rol corporativo</dt>
                                <dd class="mt-1 text-sm font-medium text-stone-900">{{ $empleado->rol?->nombre_rol ?? 'Sin rol asignado' }}</dd>
                            </div>

                            <div class="rounded-lg border border-stone-200 bg-[#FAF7F2] p-4">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Fecha de incorporación</dt>
                                <dd class="mt-1 text-sm font-medium text-stone-900">
                                    {{ $empleado->fec_incorporacion?->format('d/m/Y') ?? '—' }}
                                </dd>
                            </div>
                        @endif
                    </dl>
                </section>

                <section class="border-b border-stone-200 py-8">
                    <div class="flex items-center gap-3">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#FAF7F2] text-xs font-semibold text-amber-900">
                            2
                        </span>
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-900">
                            Competencias registradas
                        </h2>
                    </div>

                    <div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Habilidades técnicas</h3>

                            @if ($resumenCoincidencia !== null)
                                <div class="mt-2 space-y-1" data-coincidencia-requerimiento>
                                    <p class="text-xs text-stone-700">
                                        <span class="font-semibold">{{ count($resumenCoincidencia['coincidencias']) }} de {{ count($habilidadesRequeridas) }}</span>
                                        habilidades requeridas por «{{ $requerimientoContexto->titulo }}»
                                    </p>
                                    <p class="flex items-center gap-3 text-[11px] text-stone-500">
                                        <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-emerald-600"></span>Coincide</span>
                                        <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-red-500"></span>No requerida</span>
                                    </p>
                                </div>
                            @endif

                            @if (count($tecnicas))
                                <div class="mt-3 flex flex-wrap gap-2">
                                    @foreach ($tecnicas as $tecnica)
                                        @if ($resumenCoincidencia === null)
                                            <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">
                                                {{ $tecnica }}
                                            </span>
                                        @elseif ($coincidencia->coincide($tecnica, $habilidadesRequeridas))
                                            <span class="inline-flex items-center gap-1 rounded-full border border-emerald-300 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-800" data-habilidad-coincide>
                                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                </svg>
                                                {{ $tecnica }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-full border border-red-200 bg-red-50 px-3 py-1 text-xs font-medium text-red-700" data-habilidad-no-coincide>
                                                {{ $tecnica }}
                                            </span>
                                        @endif
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-3 text-sm text-stone-500">Sin habilidades técnicas registradas.</p>
                            @endif
                        </div>

                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Habilidades blandas</h3>

                            @if (count($blandas))
                                <div class="mt-3 flex flex-wrap gap-2">
                                    @foreach ($blandas as $blanda)
                                        <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">
                                            {{ $blanda }}
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-3 text-sm text-stone-500">Sin habilidades blandas registradas.</p>
                            @endif
                        </div>
                    </div>
                </section>

                <footer class="flex flex-wrap items-center justify-between gap-3 pt-6">
                    <x-button variant="secondary" :href="$urlVolver">
                        Volver al listado
                    </x-button>

                    @if ($empleado && ! $desdePostulaciones)
                        <div class="flex flex-wrap items-center gap-2">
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
                            >
                                {{ $empleado->activo ? 'Deshabilitar' : 'Habilitar' }}
                            </x-confirm-modal>
                            @endif

                            <x-button variant="primary" :href="route('empleados.edit', $empleado)">
                                Editar empleado
                            </x-button>
                        </div>
                    @endif
                </footer>
            </div>
        </article>
    </div>
</x-admin-layout>
