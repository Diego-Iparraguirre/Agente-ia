<x-admin-layout :title="'Requerimiento · '.$requerimiento->titulo">
    <x-slot name="header">
        <div class="flex min-w-0 items-center gap-2 text-sm">
            <a href="{{ route('requerimientos.index') }}" class="shrink-0 text-stone-500 transition hover:text-stone-900">
                Requerimientos
            </a>
            <span class="text-stone-300">/</span>
            <span class="truncate font-medium text-stone-900">{{ $requerimiento->titulo }}</span>
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-button variant="secondary" size="sm" :href="route('requerimientos.index')">Volver</x-button>

        @if ($requerimiento->estaFirmado())
            <x-button variant="secondary" size="sm" :href="route('requerimientos.pdf', $requerimiento)">
                Descargar PDF
            </x-button>

            <x-badge variant="success">Aprobado</x-badge>
        @else
            <x-button variant="secondary" size="sm" :href="route('requerimientos.edit', $requerimiento)">
                Editar
            </x-button>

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
    </x-slot>

    @php
        $detalles = $requerimiento->detalles ?? [];
        $tecnicas = $detalles['habilidades_tecnicas'] ?? [];
        $blandas = $detalles['habilidades_blandas'] ?? [];
        $persona = $requerimiento->empleado?->persona;
        $reclutador = trim(($persona?->nombres ?? '').' '.($persona?->apellidos ?? ''));
        $codigo = 'REQ-'.str_pad((string) $requerimiento->id, 5, '0', STR_PAD_LEFT);
    @endphp

    <div class="space-y-6">
        <article class="mx-auto max-w-4xl overflow-hidden rounded-xl border border-stone-200 bg-white text-stone-900 shadow-sm">
            <div class="border-t-4 border-amber-900 p-8 md:p-12">
                <!-- Membrete -->
                <header class="flex flex-col gap-6 border-b-2 border-stone-900 pb-6 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex items-start gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-lg bg-amber-900 text-base font-semibold text-white">
                            A
                        </span>
                        <div>
                            <p class="text-lg font-semibold text-stone-900">Agente</p>
                            <p class="text-[11px] font-semibold uppercase tracking-widest text-stone-500">
                                Gestión de personal
                            </p>
                        </div>
                    </div>

                    <div class="sm:text-right">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Documento</p>
                        <p class="mt-0.5 font-mono text-sm font-semibold text-stone-900">{{ $codigo }}</p>
                        <div class="mt-2">
                            @if ($firma)
                                <x-badge variant="success">Firmado digitalmente</x-badge>
                            @else
                                <x-badge variant="pending">Pendiente de firma</x-badge>
                            @endif
                        </div>
                    </div>
                </header>

                <!-- Título -->
                <div class="border-b border-stone-200 py-8 text-center">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-amber-900">
                        Recursos Humanos
                    </p>
                    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-stone-900 sm:text-3xl">
                        Requerimiento de personal
                    </h1>
                    <p class="mt-2 text-sm text-stone-500">{{ $requerimiento->titulo }}</p>
                </div>

                <!-- Datos generales -->
                <section class="border-b border-stone-200 py-8">
                    <div class="flex items-center gap-3">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#FAF7F2] text-xs font-semibold text-amber-900">
                            1
                        </span>
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-900">
                            Datos generales del puesto
                        </h2>
                    </div>

                    <dl class="mt-6 grid grid-cols-1 gap-x-8 gap-y-5 sm:grid-cols-2">
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Puesto solicitado</dt>
                            <dd class="mt-1 text-sm font-medium text-stone-900">{{ $requerimiento->titulo }}</dd>
                        </div>

                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Vacantes</dt>
                            <dd class="mt-1 text-sm text-stone-900">{{ $requerimiento->cantidad_vacantes }}</dd>
                        </div>

                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Departamento</dt>
                            <dd class="mt-1 text-sm text-stone-900">
                                {{ $requerimiento->departamento?->nombre_departamento ?? '—' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Modalidad</dt>
                            <dd class="mt-1 text-sm text-stone-900">
                                {{ $requerimiento->modalidad?->nombre_modalidad ?? '—' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Reclutador responsable</dt>
                            <dd class="mt-1 text-sm text-stone-900">
                                {{ $reclutador !== '' ? $reclutador : '—' }}
                                @if ($requerimiento->empleado?->rol)
                                    <span class="text-stone-500">· {{ $requerimiento->empleado->rol->nombre_rol }}</span>
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Fecha límite de postulación</dt>
                            <dd class="mt-1 text-sm text-stone-900">
                                {{ $requerimiento->fecha_limite?->format('d/m/Y') ?? 'No definida' }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <!-- Competencias -->
                <section class="border-b border-stone-200 py-8">
                    <div class="flex items-center gap-3">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-[#FAF7F2] text-xs font-semibold text-amber-900">
                            2
                        </span>
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-900">
                            Perfil de competencias
                        </h2>
                    </div>

                    <div class="mt-6 grid grid-cols-1 gap-8 sm:grid-cols-2">
                        <div>
                            <h3 class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                Habilidades técnicas
                            </h3>

                            @if (count($tecnicas))
                                <ul class="mt-3 space-y-2">
                                    @foreach ($tecnicas as $habilidad)
                                        <li class="flex items-start gap-2 text-sm text-stone-900">
                                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-900" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                            </svg>
                                            <span>{{ $habilidad }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="mt-3 text-sm text-stone-500">No especificadas.</p>
                            @endif
                        </div>

                        <div>
                            <h3 class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                Habilidades blandas
                            </h3>

                            @if (count($blandas))
                                <ul class="mt-3 space-y-2">
                                    @foreach ($blandas as $habilidad)
                                        <li class="flex items-start gap-2 text-sm text-stone-900">
                                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-900" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                            </svg>
                                            <span>{{ $habilidad }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="mt-3 text-sm text-stone-500">No especificadas.</p>
                            @endif
                        </div>
                    </div>
                </section>

                <!-- Firma -->
                @if ($firma)
                    <section class="pt-8">
                        <div class="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                    Firma digital
                                </p>
                                <p class="mt-2 text-base font-semibold text-stone-900">
                                    {{ $firma->user?->name ?? 'Usuario no disponible' }}
                                </p>
                                <p class="mt-1 text-sm text-stone-500">
                                    Firmado el {{ $firma->fec_firma?->format('d/m/Y H:i:s') ?? '—' }}
                                </p>
                                <p class="mt-0.5 font-mono text-xs text-stone-500">
                                    IP: {{ $firma->ip_origen ?? 'No registrada' }}
                                </p>
                            </div>

                            <div class="flex h-24 w-24 shrink-0 -rotate-6 flex-col items-center justify-center rounded-full border-2 border-emerald-600/40 text-center text-[9px] font-semibold uppercase leading-tight tracking-wider text-emerald-700">
                                <svg class="mb-1 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Documento<br>firmado
                            </div>
                        </div>

                        <div class="mt-6">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                Huella digital · Hash SHA-256
                            </p>
                            <p class="mt-2 break-all rounded-lg border border-stone-200 bg-[#FAF7F2] px-4 py-3 font-mono text-xs leading-relaxed text-stone-900">
                                {{ $firma->hash }}
                            </p>
                            <p class="mt-2 text-xs text-stone-500">
                                Este código garantiza la integridad del documento. Cualquier modificación posterior alteraría el hash.
                            </p>
                        </div>
                    </section>
                @else
                    <section class="pt-8">
                        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            Este documento aún no cuenta con firma digital. Al aprobarlo se generará un hash SHA-256
                            inmutable y el requerimiento dejará de ser editable.
                        </div>

                        <div class="mt-6 flex flex-wrap items-center justify-end gap-3">
                            <x-button variant="secondary" :href="route('requerimientos.edit', $requerimiento)">
                                Editar requerimiento
                            </x-button>

                            <x-confirm-modal
                                title="Aprobar y firmar"
                                description="¿Aprobar y firmar este requerimiento? Después de firmarlo no podrá editarse ni eliminarse."
                                confirm-label="Aprobar y firmar"
                                variant="success"
                                :action="route('requerimientos.aprobar', $requerimiento)"
                            >
                                Aprobar y firmar
                            </x-confirm-modal>
                        </div>
                    </section>
                @endif
            </div>
        </article>
    </div>
</x-admin-layout>
