@php
    $personaReclutador = $requerimiento->empleado?->persona;
    $reclutador = trim(($personaReclutador?->nombres ?? '').' '.($personaReclutador?->apellidos ?? ''));
    $estados = [
        'pendiente' => ['variante' => 'pending', 'etiqueta' => 'Pendiente'],
        'firmado' => ['variante' => 'success', 'etiqueta' => 'Firmado'],
        'completo' => ['variante' => 'info', 'etiqueta' => 'Completo'],
    ];
    $estadoRequerimiento = $estados[$requerimiento->estado] ?? ['variante' => 'pending', 'etiqueta' => ucfirst($requerimiento->estado)];

    $tabsValidas = ['internos', 'cv', 'linkedin'];
    $tabInicial = (string) old('tab', request()->query('tab', 'internos'));
    $tabInicial = in_array($tabInicial, $tabsValidas, true) ? $tabInicial : 'internos';

    $modalCvAbierto = $errors->has('cv') || old('tab') === 'cv';
    $actaModalAbierta = $errors->has('password') && old('origen') === 'acta';

    $estadoEscaneo = $escaneoLinkedin?->aEstado();
    $escaneoActivo = ($estadoEscaneo['activo'] ?? false) === true;

    $vacantes = max(0, (int) $requerimiento->cantidad_vacantes);
    $progreso = $vacantes > 0 ? min(100, (int) round(($contratados / $vacantes) * 100)) : 0;
@endphp

<x-admin-layout :title="'Postulaciones · '.$requerimiento->titulo">
    <x-slot name="header">
        <div class="flex min-w-0 items-center gap-2 text-sm">
            <a href="{{ route('postulaciones.index') }}" class="shrink-0 text-stone-500 transition hover:text-stone-900">
                Postulaciones
            </a>
            <span class="text-stone-300">/</span>
            <span class="truncate font-medium text-stone-900">{{ $requerimiento->titulo }}</span>
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-button variant="secondary" size="sm" :href="route('postulaciones.index')">Volver</x-button>

        @if ($requerimiento->estaCompleto() && auth()->user()?->puedeFirmar())
            <x-confirm-modal
                :title="$acta ? 'Descargar Acta de Contratación' : 'Generar Acta de Contratación'"
                :description="$acta
                    ? 'El acta de este requerimiento ya fue emitida y firmada. Ingresa tu contraseña para descargar el documento oficial.'
                    : 'Se generará el acta oficial con los candidatos contratados, un hash SHA-256 y un código QR de verificación. Solo se emite una vez por requerimiento. Ingresa tu contraseña para autorizar la emisión.'"
                :confirm-label="$acta ? 'Descargar acta' : 'Generar y firmar acta'"
                variant="success"
                :action="route('postulaciones.acta', $requerimiento)"
                :open="$actaModalAbierta"
                descarga
                x-on:descarga-completada.window="$el.querySelector('[data-etiqueta-acta]')?.replaceChildren('Descargar acta')"
                trigger-size="sm"
            >
                <x-slot name="body">
                    <input type="hidden" name="origen" value="acta">

                    <div>
                        <label for="password-acta-{{ $requerimiento->id }}" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">
                            Contraseña actual
                        </label>
                        <input
                            id="password-acta-{{ $requerimiento->id }}"
                            name="password"
                            type="password"
                            required
                            placeholder="Ingresa tu contraseña actual"
                            autocomplete="current-password"
                            x-ref="passwordInput"
                            @class([
                                'block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900',
                                'border-red-400 focus:border-red-500 focus:ring-red-200' => $errors->has('password'),
                            ])
                        >
                        <x-input-error :messages="$errors->get('password')" class="mt-1" />
                        <p x-show="errores.password" x-text="errores.password?.[0]" class="mt-1 text-xs text-red-600" style="display: none;"></p>
                    </div>
                </x-slot>

                <span data-etiqueta-acta>{{ $acta ? 'Descargar acta' : 'Generar acta' }}</span>
            </x-confirm-modal>
        @elseif ($requerimiento->estaCompleto())
            <x-button variant="success" size="sm" disabled title="Solo un administrador puede emitir el acta">
                Generar acta
            </x-button>
        @else
            <x-button variant="success" size="sm" disabled title="Disponible cuando se cubran todas las vacantes">
                Generar acta
            </x-button>
        @endif
    </x-slot>

    <div
        class="space-y-6"
        x-data="{
            tab: @js($tabInicial),
            modalCv: @js($modalCvAbierto),
            enviandoCv: false,
            cargandoPanel: false,
            errorPanel: false,
            panelUrl: @js(route('postulaciones.evaluados', $requerimiento)),
            escaneo: @js($estadoEscaneo),
            escaneoUrl: @js(route('postulaciones.linkedin.estado', $requerimiento)),
            cancelarUrl: @js(route('postulaciones.linkedin.cancelar', $requerimiento)),
            deteniendo: false,
            linkedinTotal: @js($linkedin->count()),
            segundosEscaneo: 0,
            sondeo: null,
            reloj: null,
            get escaneando() {
                return this.escaneo?.activo === true;
            },
            iniciarSondeo() {
                if (this.sondeo) {
                    return;
                }

                const inicio = this.escaneo?.iniciado ? new Date(this.escaneo.iniciado).getTime() : Date.now();
                const actualizarReloj = () => this.segundosEscaneo = Math.max(0, Math.round((Date.now() - inicio) / 1000));

                actualizarReloj();
                this.reloj = setInterval(actualizarReloj, 1000);
                this.sondeo = setInterval(() => this.consultarEscaneo(), 4000);
            },
            detenerSondeo() {
                clearInterval(this.sondeo);
                clearInterval(this.reloj);
                this.sondeo = null;
                this.reloj = null;
            },
            async detenerEscaneo() {
                if (this.deteniendo) {
                    return;
                }

                this.deteniendo = true;

                try {
                    const respuesta = await fetch(this.cancelarUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '',
                        },
                    });
                    const datos = await respuesta.json();

                    this.escaneo = datos.escaneo;
                    this.detenerSondeo();

                    window.dispatchEvent(new CustomEvent('notificar', {
                        detail: { tipo: 'warning', mensaje: datos.mensaje },
                    }));
                } catch (error) {
                    window.dispatchEvent(new CustomEvent('notificar', {
                        detail: { tipo: 'error', mensaje: 'No se pudo detener el escaneo. Intenta nuevamente.' },
                    }));
                } finally {
                    this.deteniendo = false;
                }
            },
            async consultarEscaneo() {
                try {
                    const respuesta = await fetch(this.escaneoUrl, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    if (! respuesta.ok) {
                        return;
                    }

                    const datos = await respuesta.json();
                    this.escaneo = datos.escaneo;

                    if (this.escaneando) {
                        return;
                    }

                    this.detenerSondeo();

                    if (typeof datos.tabla === 'string') {
                        this.$refs.tablaLinkedin.innerHTML = datos.tabla;
                        this.linkedinTotal = datos.total;

                        if (window.Alpine) {
                            window.Alpine.initTree(this.$refs.tablaLinkedin);
                        }
                    }

                    const tipo = this.escaneo?.estado === 'fallido'
                        ? 'error'
                        : (this.escaneo?.estado === 'completado' && this.escaneo?.registrados > 0 ? 'success' : 'warning');

                    window.dispatchEvent(new CustomEvent('notificar', {
                        detail: { tipo, mensaje: this.escaneo?.mensaje ?? 'El escaneo de LinkedIn finalizó.' },
                    }));
                } catch (error) {
                    // Network hiccup: the next poll will retry.
                }
            },
            async refrescarPanel() {
                this.cargandoPanel = true;
                this.errorPanel = false;

                try {
                    const respuesta = await fetch(this.panelUrl, {
                        headers: {
                            'Accept': 'text/html',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    if (! respuesta.ok) {
                        throw new Error('No se pudo refrescar el panel.');
                    }

                    this.$refs.panelContenido.innerHTML = await respuesta.text();

                    if (window.Alpine) {
                        window.Alpine.initTree(this.$refs.panelContenido);
                    }
                } catch (error) {
                    this.errorPanel = true;
                } finally {
                    this.cargandoPanel = false;
                }
            },
        }"
        x-init="if (escaneando) iniciarSondeo()"
        x-on:keydown.escape.window="modalCv = false"
    >
        <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
            <div class="border-t-4 border-amber-900 p-6">
                <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-amber-900">
                            {{ $requerimiento->departamento?->nombre_departamento ?? 'Sin departamento' }}
                            · {{ $requerimiento->modalidad?->nombre_modalidad ?? 'Sin modalidad' }}
                        </p>
                        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-stone-900">
                            {{ $requerimiento->titulo }}
                        </h1>

                        <dl class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                            <div class="flex items-center gap-2">
                                <dt class="text-stone-500">Reclutador:</dt>
                                <dd class="font-medium text-stone-900">{{ $reclutador !== '' ? $reclutador : '—' }}</dd>
                            </div>
                            <div class="flex items-center gap-2">
                                <dt class="text-stone-500">Fecha límite:</dt>
                                <dd class="font-medium text-stone-900">{{ $requerimiento->fecha_limite?->format('d/m/Y') ?? 'No definida' }}</dd>
                            </div>
                            <div class="flex items-center gap-2">
                                <dt class="text-stone-500">Vacantes:</dt>
                                <dd class="font-medium text-stone-900">{{ $vacantes }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="flex shrink-0 flex-col items-start gap-3 sm:items-end">
                        <x-badge :variant="$estadoRequerimiento['variante']">{{ $estadoRequerimiento['etiqueta'] }}</x-badge>

                        <div class="w-full min-w-48">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-stone-700">{{ $contratados }} contratados</span>
                                <span class="text-stone-500">{{ $vacantesDisponibles }} vacantes libres</span>
                            </div>
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-stone-100">
                                <div class="h-full rounded-full bg-emerald-600" style="width: {{ $progreso }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-4 border-t border-stone-100 pt-5 sm:grid-cols-2">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Habilidades técnicas requeridas</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @forelse ($tecnicas as $habilidad)
                                <span class="inline-flex items-center rounded-full border border-amber-300 bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-900">
                                    {{ $habilidad }}
                                </span>
                            @empty
                                <span class="text-xs text-stone-500">No especificadas</span>
                            @endforelse
                        </div>
                    </div>

                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Habilidades blandas requeridas</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @forelse ($blandas as $habilidad)
                                <span class="inline-flex items-center rounded-full border border-emerald-300 bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-900">
                                    {{ $habilidad }}
                                </span>
                            @empty
                                <span class="text-xs text-stone-500">No especificadas</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @unless ($pipelineAbierto)
            <div class="flex flex-col gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 sm:flex-row sm:items-center sm:justify-between" role="status">
                <div class="flex items-start gap-2">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-700" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.008v.008H12v-.008zM21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <p>{{ $avisoPipeline }} Las acciones de postulación están deshabilitadas.</p>
                </div>

                @if ($requerimiento->estado === 'pendiente')
                    <x-button variant="secondary" size="sm" :href="route('requerimientos.show', $requerimiento)" class="shrink-0">
                        Ver requerimiento
                    </x-button>
                @endif
            </div>
        @endunless

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm lg:col-span-8">
                <div class="flex flex-col gap-3 border-b border-stone-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <nav class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Origen de candidatos">
                        <button
                            type="button"
                            role="tab"
                            x-on:click="tab = 'internos'"
                            x-bind:aria-selected="tab === 'internos'"
                            x-bind:class="tab === 'internos'
                                ? 'bg-amber-900 text-white shadow-sm'
                                : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900'"
                            class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                        >
                            Internos
                            <span class="rounded-full bg-white/20 px-1.5 text-[11px] font-semibold">{{ count($internos) }}</span>
                        </button>

                        <button
                            type="button"
                            role="tab"
                            x-on:click="tab = 'cv'"
                            x-bind:aria-selected="tab === 'cv'"
                            x-bind:class="tab === 'cv'
                                ? 'bg-amber-900 text-white shadow-sm'
                                : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900'"
                            class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                        >
                            CV
                            <span class="rounded-full bg-white/20 px-1.5 text-[11px] font-semibold">{{ $cvs->count() }}</span>
                        </button>

                        <button
                            type="button"
                            role="tab"
                            x-on:click="tab = 'linkedin'"
                            x-bind:aria-selected="tab === 'linkedin'"
                            x-bind:class="tab === 'linkedin'
                                ? 'bg-amber-900 text-white shadow-sm'
                                : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900'"
                            class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                        >
                            LinkedIn
                            <span x-show="escaneando" @style(['display: none' => ! $escaneoActivo]) title="Escaneo en curso">
                                <svg class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                    </svg>
                            </span>
                            <span class="rounded-full bg-white/20 px-1.5 text-[11px] font-semibold" x-text="linkedinTotal">{{ $linkedin->count() }}</span>
                        </button>
                    </nav>
                </div>

                <div>
                    <div x-show="tab === 'internos'" role="tabpanel">
                        @include('postulaciones.partials.internos')
                    </div>

                    <div x-show="tab === 'cv'" role="tabpanel" style="display: none;">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 bg-[#FAF7F2] px-5 py-3">
                            <p class="text-xs text-stone-600">
                                Sube un CV en PDF. El asistente extrae los datos del candidato.
                            </p>
                            @if (! $agentesDisponibles)
                                @include('planes.partials.bloqueo-premium', ['funcion' => 'Subir CV', 'compacto' => true])
                            @elseif ($pipelineAbierto)
                                <x-button variant="primary" size="sm" x-on:click="modalCv = true">
                                    Subir CV
                                </x-button>
                            @else
                                <x-button variant="primary" size="sm" disabled :title="$avisoPipeline">
                                    Subir CV
                                </x-button>
                            @endif
                        </div>

                        @include('postulaciones.partials.cv')
                    </div>

                    <div x-show="tab === 'linkedin'" role="tabpanel" style="display: none;">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 bg-[#FAF7F2] px-5 py-3">
                            <p class="text-xs text-stone-600">
                                Busca hasta 5 perfiles compatibles con las habilidades técnicas del requerimiento.
                            </p>
                            @if (! $agentesDisponibles)
                                @include('planes.partials.bloqueo-premium', ['funcion' => 'Escanear candidatos', 'compacto' => true])
                            @elseif ($pipelineAbierto)
                                <x-button variant="success" size="sm" disabled x-show="escaneando" :style="$escaneoActivo ? null : 'display: none'">
                                    <svg class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                    </svg>
                                    Escaneando…
                                </x-button>

                                <div x-show="! escaneando" @style(['display: none' => $escaneoActivo])>
                                    <x-confirm-modal
                                        title="Escanear candidatos en LinkedIn"
                                        description="Se buscarán hasta 5 perfiles compatibles con las habilidades técnicas de este requerimiento. El escaneo se ejecuta en segundo plano (suele tardar entre 20 y 60 segundos) y puedes seguir trabajando mientras tanto. Los perfiles encontrados se registrarán en estado inicial."
                                        confirm-label="Iniciar escaneo"
                                        variant="success"
                                        :action="route('postulaciones.linkedin.escanear', $requerimiento)"
                                        trigger-size="sm"
                                    >
                                        Escanear candidatos
                                    </x-confirm-modal>
                                </div>
                            @else
                                <x-button variant="success" size="sm" disabled :title="$avisoPipeline">
                                    Escanear candidatos
                                </x-button>
                            @endif
                        </div>

                        <div
                            x-show="escaneando"
                            @style(['display: none' => ! $escaneoActivo])
                            class="flex items-start gap-3 border-b border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900"
                            role="status"
                            aria-live="polite"
                        >
                            <svg class="mt-0.5 h-5 w-5 shrink-0 animate-spin text-amber-800" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold">
                                    <span x-text="escaneo?.estado === 'en_cola' ? 'Escaneo en cola…' : 'Escaneando LinkedIn…'">Escaneando LinkedIn…</span>
                                    <span class="ml-1 font-normal text-amber-800" x-text="segundosEscaneo + ' s'"></span>
                                </p>
                                <p class="mt-0.5 text-xs text-amber-800">
                                    El agente está buscando hasta 5 perfiles compatibles; suele tardar entre 20 y 60 segundos.
                                    Puedes seguir trabajando en otras pestañas o páginas: el escaneo continúa en segundo plano y te avisaremos al terminar.
                                </p>
                                <p x-show="escaneo?.estado === 'en_cola' && segundosEscaneo > 20" style="display: none;" class="mt-1 text-xs font-medium text-amber-900">
                                    El escaneo aún no ha comenzado. Verifica que el procesador de tareas esté activo (<code>composer dev</code> o <code>php artisan queue:work</code>).
                                </p>
                            </div>

                            <form
                                method="POST"
                                action="{{ route('postulaciones.linkedin.cancelar', $requerimiento) }}"
                                x-on:submit.prevent="detenerEscaneo()"
                                class="shrink-0"
                            >
                                @csrf
                                <x-button type="submit" variant="secondary" size="sm" x-bind:disabled="deteniendo">
                                    <span x-text="deteniendo ? 'Deteniendo…' : 'Detener escaneo'">Detener escaneo</span>
                                </x-button>
                            </form>
                        </div>

                        <div x-ref="tablaLinkedin">
                            @include('postulaciones.partials.linkedin')
                        </div>
                    </div>
                </div>
            </section>

            <aside class="space-y-4 lg:col-span-4">
                <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
                    <div class="flex items-start justify-between gap-3 border-b border-stone-200 px-5 py-4">
                        <div>
                            <h2 class="text-base font-semibold text-stone-900">Candidatos evaluados</h2>
                            <p class="mt-0.5 text-xs text-stone-500">
                                {{ $contratados }} contratados · {{ $vacantesDisponibles }} vacantes disponibles
                            </p>
                        </div>

                        <button
                            type="button"
                            x-on:click="refrescarPanel()"
                            x-bind:disabled="cargandoPanel"
                            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-stone-300 bg-[#EFE9E1] text-stone-700 transition hover:bg-[#E5DDCF] focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-900 disabled:opacity-50"
                            title="Refrescar panel"
                        >
                            <span class="sr-only">Refrescar panel</span>
                            <svg class="h-4 w-4" x-bind:class="cargandoPanel ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992V4.356m-4.992 4.992l3.181-3.182a9 9 0 10-2.328 9.019M3.515 14.652h4.992v4.992m-4.992-4.992l3.181 3.182a9 9 0 10 2.328-9.019" />
                            </svg>
                        </button>
                    </div>

                    <div x-ref="panelContenido" x-bind:class="cargandoPanel ? 'opacity-60' : ''" class="transition-opacity">
                        @include('postulaciones.partials.evaluados-contenido')
                    </div>

                    <div x-show="errorPanel" class="border-t border-red-200 bg-red-50 px-5 py-3 text-xs text-red-700" role="alert">
                        No se pudo actualizar el panel. Intenta nuevamente.
                    </div>

                    <div class="border-t border-stone-200 bg-[#FAF7F2] px-5 py-4">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-stone-700">{{ $contratados }} de {{ $vacantes }} vacantes cubiertas</span>
                            <span class="text-stone-500">{{ $progreso }}%</span>
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-stone-200">
                            <div class="h-full rounded-full bg-emerald-600" style="width: {{ $progreso }}%"></div>
                        </div>

                        <p class="mt-3 text-[11px] leading-relaxed text-stone-500">
                            @if ($requerimiento->estaCompleto())
                                El requerimiento está completo. Puedes emitir el acta de contratación desde la cabecera.
                            @else
                                El requerimiento se marcará como completo al cubrir todas sus vacantes.
                            @endif
                        </p>
                    </div>
                </section>
            </aside>
        </div>

        <!-- Modal de carga de CV -->
        <div
            x-show="modalCv"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-stone-900/50 p-4 backdrop-blur-sm"
            style="display: none;"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-cv-title"
            x-on:click.self="modalCv = false"
        >
            <div class="w-full max-w-lg rounded-2xl border border-stone-200 bg-white p-6 text-stone-900 shadow-xl">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="modal-cv-title" class="text-lg font-semibold text-stone-900">Subir currículum</h2>
                        <p class="mt-1 text-sm text-stone-600">
                            Adjunta el archivo del candidato en formato PDF. El agente de IA procesará el documento y registrará automáticamente sus competencias y datos de contacto.
                        </p>
                    </div>

                    <button
                        type="button"
                        x-on:click="modalCv = false"
                        class="rounded-lg p-1.5 text-stone-500 transition hover:bg-stone-100 hover:text-stone-900"
                    >
                        <span class="sr-only">Cerrar</span>
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form
                    method="POST"
                    action="{{ route('postulaciones.cv.store', $requerimiento) }}"
                    enctype="multipart/form-data"
                    class="mt-5 space-y-4"
                    x-on:submit="enviandoCv = true"
                >
                    @csrf
                    <input type="hidden" name="tab" value="cv">

                    <div>
                        <label for="cv-archivo" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">
                            Archivo del currículum
                        </label>
                        <input
                            id="cv-archivo"
                            name="cv"
                            type="file"
                            required
                            accept="application/pdf"
                            class="block w-full cursor-pointer rounded-lg border border-stone-300 bg-white text-sm text-stone-700 file:mr-3 file:border-0 file:bg-[#EFE9E1] file:px-3 file:py-2.5 file:text-sm file:font-medium file:text-stone-900 hover:file:bg-[#E5DDCF] focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-900"
                        >
                        <x-input-error :messages="$errors->get('cv')" class="mt-1" />
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <x-button type="button" variant="secondary" x-on:click="modalCv = false">Cancelar</x-button>
                        <x-button
                            type="submit"
                            variant="primary"
                            x-bind:disabled="enviandoCv"
                        >
                            <svg
                                x-show="enviandoCv"
                                style="display: none;"
                                class="h-4 w-4 animate-spin"
                                fill="none"
                                viewBox="0 0 24 24"
                            >
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                            </svg>
                            <span x-text="enviandoCv ? 'Procesando...' : 'Procesar y registrar'">Procesar y registrar</span>
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-admin-layout>
