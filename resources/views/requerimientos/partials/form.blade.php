@php
    $detalles = $requerimiento?->detalles ?? [];
    $tituloInicial = old('titulo', $requerimiento?->titulo ?? '');
    $tituloInicial = is_string($tituloInicial) ? $tituloInicial : '';
    $tecnicasOld = old('habilidades_tecnicas', $detalles['habilidades_tecnicas'] ?? []);
    $blandasOld = old('habilidades_blandas', $detalles['habilidades_blandas'] ?? []);

    $tecnicasIniciales = is_array($tecnicasOld) ? implode(', ', $tecnicasOld) : (string) $tecnicasOld;
    $blandasIniciales = is_array($blandasOld) ? implode(', ', $blandasOld) : (string) $blandasOld;

    $mensajeInicial = $requerimiento
        ? 'Hola de nuevo. Puedes continuar la conversación para ajustar el perfil del puesto o reiniciar el chat para empezar de cero.'
        : 'Hola, soy el asistente de perfiles. Cuéntame qué puesto necesitas cubrir y qué tecnologías o competencias debe dominar la persona.';

    $inputClass = 'block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900';
    $labelClass = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700';
    $errorClass = 'border-red-400 focus:border-red-500 focus:ring-red-200';
    $cancelUrl = $requerimiento
        ? route('requerimientos.show', $requerimiento)
        : route('requerimientos.index');
@endphp

<div
    x-data="requerimientoForm({
        webhookUrl: @js($n8nWebhookUrl),
        mensajeInicial: @js($mensajeInicial),
        titulo: @js($tituloInicial),
        habilidadesTecnicas: @js($tecnicasIniciales),
        habilidadesBlandas: @js($blandasIniciales),
        iniciales: { tecnicas: @js($tecnicasIniciales), blandas: @js($blandasIniciales) },
    })"
>
    <form method="POST" action="{{ $action }}" class="space-y-6">
        @csrf
        @if (($method ?? 'POST') !== 'POST')
            @method($method)
        @endif

        @if ($departamentos->isEmpty() || $modalidades->isEmpty() || $empleados->isEmpty())
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Faltan datos maestros (departamentos, modalidades o empleados). Regístralos antes de crear
                requerimientos para poder completar todos los selectores.
                @if (auth()->user()?->puedeAdministrarSistema())
                    <a href="{{ route('configuracion.catalogos.index') }}" class="font-semibold underline underline-offset-2">Ir a Catálogos</a>
                @endif
            </div>
        @endif

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
            <div class="space-y-6 lg:col-span-7">
                <x-card
                    title="Título del puesto"
                    description="Nombre con el que se publicará la vacante."
                >
                    <x-slot name="actions">
                        <x-badge variant="info">Asistido por IA</x-badge>
                    </x-slot>

                    <div>
                        <label for="titulo" class="{{ $labelClass }}">
                            Título del puesto <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="titulo"
                            name="titulo"
                            type="text"
                            x-model="titulo"
                            maxlength="60"
                            @input="tituloAutocompletado = false"
                            value="{{ $tituloInicial }}"
                            placeholder="Ej. Desarrollador Backend Senior"
                            required
                            @class([$inputClass, $errorClass => $errors->has('titulo')])
                        >
                        <p class="mt-1 text-xs text-stone-500">
                            Máximo 60 caracteres. El asistente puede sugerirlo y puedes editarlo antes de guardar.
                        </p>

                        <div
                            x-show="tituloSugerido !== ''"
                            class="mt-2 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900"
                            style="display: none;"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p>
                                    Sugerencia del asistente:
                                    <span class="font-medium" x-text="tituloSugerido"></span>
                                </p>

                                <x-button variant="secondary" size="sm" type="button" @click="usarTituloSugerido">
                                    Usar sugerencia
                                </x-button>
                            </div>
                        </div>

                        <p
                            x-show="tituloAutocompletado"
                            class="mt-1 text-xs text-emerald-700"
                            style="display: none;"
                        >
                            Título sugerido por el asistente. Puedes editarlo antes de guardar.
                        </p>

                        <x-input-error :messages="$errors->get('titulo')" class="mt-1" />
                    </div>
                </x-card>

                <x-card title="Datos generales" description="Vacantes, plazos y responsables del puesto solicitado.">
                    <div class="space-y-6">
                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <div>
                                <label for="cantidad_vacantes" class="{{ $labelClass }}">
                                    Cantidad de vacantes <span class="text-red-600">*</span>
                                </label>
                                <input
                                    id="cantidad_vacantes"
                                    name="cantidad_vacantes"
                                    type="number"
                                    min="1"
                                    step="1"
                                    value="{{ old('cantidad_vacantes', $requerimiento?->cantidad_vacantes ?? 1) }}"
                                    required
                                    @class([$inputClass, $errorClass => $errors->has('cantidad_vacantes')])
                                >
                                <x-input-error :messages="$errors->get('cantidad_vacantes')" class="mt-1" />
                            </div>

                            <div>
                                <label for="fecha_limite" class="{{ $labelClass }}">
                                    Fecha límite
                                </label>
                                <input
                                    id="fecha_limite"
                                    name="fecha_limite"
                                    type="date"
                                    value="{{ old('fecha_limite', $requerimiento?->fecha_limite?->format('Y-m-d')) }}"
                                    @class([$inputClass, $errorClass => $errors->has('fecha_limite')])
                                >
                                <p class="mt-1 text-xs text-stone-500">Fecha de cierre de postulaciones.</p>
                                <x-input-error :messages="$errors->get('fecha_limite')" class="mt-1" />
                            </div>

                            <div>
                                <label for="fk_departamento" class="{{ $labelClass }}">
                                    Departamento <span class="text-red-600">*</span>
                                </label>
                                <select
                                    id="fk_departamento"
                                    name="fk_departamento"
                                    required
                                    @class([$inputClass, $errorClass => $errors->has('fk_departamento')])
                                >
                                    <option value="">Selecciona un departamento</option>
                                    @foreach ($departamentos as $departamento)
                                        <option
                                            value="{{ $departamento->id }}"
                                            @selected((string) old('fk_departamento', $requerimiento?->fk_departamento) === (string) $departamento->id)
                                        >
                                            {{ $departamento->nombre_departamento }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('fk_departamento')" class="mt-1" />
                            </div>

                            <div>
                                <label for="fk_modalidad" class="{{ $labelClass }}">
                                    Modalidad <span class="text-red-600">*</span>
                                </label>
                                <select
                                    id="fk_modalidad"
                                    name="fk_modalidad"
                                    required
                                    @class([$inputClass, $errorClass => $errors->has('fk_modalidad')])
                                >
                                    <option value="">Selecciona una modalidad</option>
                                    @foreach ($modalidades as $modalidad)
                                        <option
                                            value="{{ $modalidad->id }}"
                                            @selected((string) old('fk_modalidad', $requerimiento?->fk_modalidad) === (string) $modalidad->id)
                                        >
                                            {{ $modalidad->nombre_modalidad }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('fk_modalidad')" class="mt-1" />
                            </div>

                            <div class="sm:col-span-2">
                                <label for="fk_reclutador" class="{{ $labelClass }}">
                                    Reclutador responsable <span class="text-red-600">*</span>
                                </label>
                                <select
                                    id="fk_reclutador"
                                    name="fk_reclutador"
                                    required
                                    @class([$inputClass, $errorClass => $errors->has('fk_reclutador')])
                                >
                                    <option value="">Selecciona un reclutador</option>
                                    @foreach ($empleados as $empleado)
                                        @php
                                            $nombreEmpleado = trim(($empleado->persona?->nombres ?? '').' '.($empleado->persona?->apellidos ?? ''));
                                            $rolEmpleado = $empleado->rol?->nombre_rol;
                                        @endphp
                                        <option
                                            value="{{ $empleado->id }}"
                                            @selected((string) old('fk_reclutador', $requerimiento?->fk_empleado) === (string) $empleado->id)
                                        >
                                            {{ $nombreEmpleado !== '' ? $nombreEmpleado : 'Empleado #'.$empleado->id }}@if ($rolEmpleado) · {{ $rolEmpleado }}@endif
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('fk_reclutador')" class="mt-1" />
                            </div>
                        </div>
                    </div>
                </x-card>

                <x-card
                    title="Perfil de competencias"
                    description="Estas habilidades se guardan en el detalle del requerimiento."
                >
                    <x-slot name="actions">
                        <x-badge variant="info">Asistido por IA</x-badge>
                    </x-slot>

                    <div class="space-y-6">
                        <div>
                            <label for="habilidades_tecnicas" class="{{ $labelClass }}">
                                Habilidades técnicas
                            </label>
                            <input
                                id="habilidades_tecnicas"
                                name="habilidades_tecnicas"
                                type="text"
                                x-model="habilidadesTecnicas"
                                placeholder="Laravel, MySQL, Docker, AWS"
                                @class([$inputClass, $errorClass => $errors->has('habilidades_tecnicas')])
                            >
                            <p class="mt-1 text-xs text-stone-500">
                                Separa cada habilidad con una coma. El asistente puede completar este campo.
                            </p>
                            <x-input-error :messages="$errors->get('habilidades_tecnicas')" class="mt-1" />
                        </div>

                        <div>
                            <label for="habilidades_blandas" class="{{ $labelClass }}">
                                Habilidades blandas
                            </label>
                            <input
                                id="habilidades_blandas"
                                name="habilidades_blandas"
                                type="text"
                                x-model="habilidadesBlandas"
                                placeholder="Comunicación asertiva, Trabajo en equipo, Liderazgo"
                                @class([$inputClass, $errorClass => $errors->has('habilidades_blandas')])
                            >
                            <p class="mt-1 text-xs text-stone-500">
                                Competencias interpersonales esperadas para el puesto.
                            </p>
                            <x-input-error :messages="$errors->get('habilidades_blandas')" class="mt-1" />
                        </div>
                    </div>
                </x-card>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-200 pt-6">
                    <x-button variant="secondary" :href="$cancelUrl">Cancelar</x-button>

                    <x-button type="submit" variant="primary">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        {{ $submitLabel ?? 'Guardar requerimiento' }}
                    </x-button>
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="flex flex-col rounded-xl border border-stone-200 bg-[#FAF7F2] p-4 lg:sticky lg:top-24">
                    <div class="flex items-start justify-between gap-3 border-b border-stone-200 pb-3">
                        <div>
                            <h3 class="text-base font-semibold text-stone-900">Asistente de perfil</h3>
                            <p class="mt-0.5 text-sm text-stone-500">Conversa con el agente para definir el puesto.</p>
                        </div>

                        @if ($agentesDisponibles ?? true)
                        <span class="inline-flex shrink-0 items-center gap-1.5 text-xs font-medium text-stone-500">
                            <span
                                class="h-2 w-2 rounded-full"
                                :class="sinWebhook ? 'bg-stone-300' : (completado ? 'bg-emerald-500' : (cargando ? 'bg-amber-500' : 'bg-emerald-500'))"
                            ></span>
                            <span x-text="sinWebhook ? 'Sin configurar' : (completado ? 'Completado' : (cargando ? 'Escribiendo…' : 'En línea'))"></span>
                        </span>
                        @else
                            <x-badge variant="pending">Superior</x-badge>
                        @endif
                    </div>

                    @if ($agentesDisponibles ?? true)
                    <div class="mt-4 flex h-[460px] flex-col">
                        <div x-ref="conversacion" class="flex-1 space-y-3 overflow-y-auto pr-1">
                            <template x-for="(mensaje, indice) in mensajes" :key="indice">
                                <div class="flex" :class="mensaje.rol === 'usuario' ? 'justify-end' : 'justify-start'">
                                    <div
                                        class="max-w-[85%] rounded-2xl px-3.5 py-2.5 text-sm leading-relaxed"
                                        :class="mensaje.rol === 'usuario'
                                            ? 'rounded-br-sm bg-amber-900 text-white'
                                            : 'rounded-bl-sm border border-stone-200 bg-white text-stone-900'"
                                    >
                                        <template x-if="mensaje.rol === 'usuario'">
                                            <p class="whitespace-pre-line" x-text="mensaje.texto"></p>
                                        </template>
                                        <template x-if="mensaje.rol !== 'usuario'">
                                            <div class="chat-markdown break-words" x-html="window.renderizarMarkdown(mensaje.texto)"></div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <div x-show="cargando" class="flex justify-start" style="display: none;">
                                <div class="flex items-center gap-1.5 rounded-2xl rounded-bl-sm border border-stone-200 bg-white px-4 py-3">
                                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-stone-400"></span>
                                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-stone-400"></span>
                                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-stone-400"></span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 space-y-3">
                            <div
                                x-show="sinWebhook"
                                class="rounded-lg border border-amber-300 bg-amber-100 px-3 py-2 text-xs text-amber-900"
                                style="display: none;"
                            >
                                Configura <code class="font-mono">N8N_REQUERIMIENTOS_WEBHOOK_URL</code> para habilitar el asistente.
                            </div>

                            <div
                                x-show="error"
                                x-text="error"
                                class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700"
                                style="display: none;"
                            ></div>

                            <div
                                x-show="completado"
                                class="rounded-lg border border-emerald-300 bg-emerald-100 px-3 py-2 text-xs text-emerald-900"
                                style="display: none;"
                            >
                                Perfil completado. Las habilidades y, cuando correspondía, el título se cargaron en el formulario; puedes ajustarlos antes de guardar.
                            </div>

                            <div class="flex items-end gap-2">
                                <textarea
                                    rows="1"
                                    x-model="borrador"
                                    x-effect="borrador; $nextTick(() => { $el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 128) + 'px'; })"
                                    @keydown.enter="if (!$event.shiftKey && !$event.isComposing) { $event.preventDefault(); enviarMensaje(); }"
                                    :disabled="cargando || sinWebhook"
                                    placeholder="Escribe tu respuesta… (Shift+Enter para salto de línea)"
                                    class="block max-h-32 min-h-10 w-full resize-none overflow-y-auto rounded-lg border-stone-300 bg-white py-2 px-3 text-sm leading-6 text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900 disabled:bg-stone-100 disabled:text-stone-400"
                                ></textarea>

                                <button
                                    type="button"
                                    @click="enviarMensaje"
                                    :disabled="!puedeEnviar"
                                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-amber-900 text-white shadow-sm transition-colors hover:bg-amber-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-900 disabled:pointer-events-none disabled:opacity-40"
                                >
                                    <span class="sr-only">Enviar mensaje</span>
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                                    </svg>
                                </button>
                            </div>

                            <button
                                type="button"
                                @click="reiniciar"
                                class="text-xs font-medium text-stone-500 transition hover:text-stone-900"
                            >
                                Reiniciar conversación
                            </button>
                        </div>
                    </div>
                    @else
                        <div class="mt-4">
                            @include('planes.partials.bloqueo-premium', [
                                'funcion' => 'Asistente de perfil con IA',
                                'descripcion' => 'El agente te ayuda a definir el puesto, sugiere el título y completa las habilidades técnicas y blandas. Está disponible en el plan Superior; mientras tanto puedes completar el formulario manualmente.',
                            ])
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('requerimientoForm', (config = {}) => ({
            webhookUrl: config.webhookUrl || '',
            mensajeInicial: config.mensajeInicial || 'Hola, ¿en qué puedo ayudarte?',
            sessionId: '',
            mensajes: [],
            borrador: '',
            cargando: false,
            error: null,
            completado: false,
            titulo: config.titulo || '',
            tituloSugerido: '',
            tituloAutocompletado: false,
            habilidadesTecnicas: config.habilidadesTecnicas || '',
            habilidadesBlandas: config.habilidadesBlandas || '',
            iniciales: config.iniciales || { tecnicas: '', blandas: '' },

            init() {
                this.reiniciar();
            },

            get sinWebhook() {
                return this.webhookUrl === '';
            },

            get puedeEnviar() {
                return !this.cargando && !this.sinWebhook && this.borrador.trim() !== '';
            },

            async enviarMensaje() {
                const texto = this.borrador.trim();

                if (!this.puedeEnviar) {
                    return;
                }

                this.mensajes.push({ rol: 'usuario', texto });
                this.borrador = '';
                this.error = null;
                this.cargando = true;
                this.desplazar();

                try {
                    let respuesta;

                    try {
                        respuesta = await fetch(this.webhookUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '',
                            },
                            body: JSON.stringify({
                                action: 'sendMessage',
                                sessionId: this.sessionId,
                                chatInput: texto,
                            }),
                        });
                    } catch (errorRed) {
                        throw new Error('No se pudo contactar al asistente. Verifica tu conexión e intenta nuevamente.');
                    }

                    const textoRespuesta = await respuesta.text();
                    let crudo = {};

                    if (textoRespuesta.trim() !== '') {
                        try {
                            crudo = JSON.parse(textoRespuesta);
                        } catch (errorJson) {
                            if (!respuesta.ok) {
                                throw new Error(`El asistente respondió ${respuesta.status}: ${textoRespuesta.slice(0, 240)}`);
                            }

                            throw new Error('El asistente devolvió una respuesta que no es JSON válido.');
                        }
                    }

                    if (!respuesta.ok) {
                        const detalle = crudo?.message || crudo?.error || null;
                        throw new Error(`El asistente respondió ${respuesta.status}${detalle ? `: ${detalle}` : '.'}`);
                    }

                    let datos = Array.isArray(crudo) ? (crudo[0] ?? {}) : crudo;

                    if (!datos || typeof datos !== 'object') {
                        datos = {};
                    }

                    if (datos.body && typeof datos.body === 'object') {
                        datos = datos.body;
                    }

                    this.procesarRespuesta(datos || {});
                } catch (excepcion) {
                    this.error = excepcion instanceof Error && excepcion.message
                        ? excepcion.message
                        : 'No se pudo procesar la respuesta del asistente de n8n.';

                    console.error('Error del asistente n8n:', excepcion);
                } finally {
                    this.cargando = false;
                    this.desplazar();
                }
            },

            procesarRespuesta(datos) {
                const { texto, perfil, titulo } = this.interpretarRespuesta(datos);

                this.aplicarTituloSugerido(titulo);

                if (texto !== '') {
                    this.mensajes.push({ rol: 'agente', texto });
                }

                if (!perfil) {
                    if (texto === '' && titulo === '') {
                        this.mensajes.push({
                            rol: 'agente',
                            texto: 'No recibí una respuesta válida del asistente. ¿Puedes darme más detalles?',
                        });
                    }

                    return;
                }

                const tecnicas = perfil.habilidades_tecnicas ?? perfil.habilidadesTecnicas ?? perfil.tecnicas;
                const blandas = perfil.habilidades_blandas ?? perfil.habilidadesBlandas ?? perfil.blandas;

                this.habilidadesTecnicas = this.aTexto(tecnicas);
                this.habilidadesBlandas = this.aTexto(blandas);
                this.completado = true;

                const totalTecnicas = this.contar(this.habilidadesTecnicas);
                const totalBlandas = this.contar(this.habilidadesBlandas);

                this.mensajes.push({
                    rol: 'agente',
                    texto: `Perfil completado. Cargué ${totalTecnicas} habilidad(es) técnica(s) y ${totalBlandas} competencia(s) blanda(s) en el formulario.`,
                });
            },

            extraerTitulo(objeto) {
                if (!objeto || typeof objeto !== 'object' || Array.isArray(objeto)) {
                    return '';
                }

                return this.normalizarTitulo(objeto.titulo ?? objeto.title);
            },

            normalizarTitulo(valor) {
                if (typeof valor !== 'string') {
                    return '';
                }

                let titulo = valor.replace(/\s+/g, ' ').trim();

                if (titulo.length > 60) {
                    titulo = titulo.slice(0, 60).trim();

                    const ultimoEspacio = titulo.lastIndexOf(' ');

                    if (ultimoEspacio >= 20) {
                        titulo = titulo.slice(0, ultimoEspacio).trim();
                    }
                }

                return titulo;
            },

            aplicarTituloSugerido(valor) {
                const titulo = this.normalizarTitulo(valor);

                if (titulo === '') {
                    return;
                }

                if (this.titulo.trim() === '') {
                    this.titulo = titulo;
                    this.tituloSugerido = '';
                    this.tituloAutocompletado = true;

                    return;
                }

                if (this.titulo.trim() === titulo) {
                    this.tituloSugerido = '';
                    this.tituloAutocompletado = false;

                    return;
                }

                this.tituloSugerido = titulo;
            },

            usarTituloSugerido() {
                if (this.tituloSugerido === '') {
                    return;
                }

                this.titulo = this.tituloSugerido;
                this.tituloSugerido = '';
                this.tituloAutocompletado = false;
            },

            interpretarRespuesta(datos) {
                const perfilDirecto = this.normalizarPerfil(datos);

                if (perfilDirecto) {
                    let texto = this.textoDePerfil(perfilDirecto);

                    if (texto === '' && typeof datos.output === 'string') {
                        texto = this.interpretarSalida(datos.output).texto;
                    }

                    return {
                        texto,
                        perfil: perfilDirecto,
                        titulo: this.extraerTitulo(datos) || this.extraerTitulo(perfilDirecto),
                    };
                }

                if (datos.output && typeof datos.output === 'object') {
                    const perfilSalida = this.normalizarPerfil(datos.output);

                    if (perfilSalida) {
                        return {
                            texto: this.textoDePerfil(perfilSalida),
                            perfil: perfilSalida,
                            titulo: this.extraerTitulo(datos.output) || this.extraerTitulo(perfilSalida),
                        };
                    }
                }

                const mensaje = datos.mensaje
                    ?? datos.respuesta
                    ?? datos.message
                    ?? datos.text
                    ?? (typeof datos.output === 'string' ? datos.output : null);
                const titulo = this.extraerTitulo(datos)
                    || (datos.output && typeof datos.output === 'object' ? this.extraerTitulo(datos.output) : '');

                if (typeof mensaje === 'string') {
                    const salida = this.interpretarSalida(mensaje);

                    return {
                        texto: salida.texto,
                        perfil: salida.perfil,
                        titulo: titulo || salida.titulo || (salida.perfil ? this.extraerTitulo(salida.perfil) : ''),
                    };
                }

                if (mensaje !== null && mensaje !== undefined) {
                    return {
                        texto: String(mensaje),
                        perfil: null,
                        titulo,
                    };
                }

                return {
                    texto: '',
                    perfil: null,
                    titulo,
                };
            },

            interpretarSalida(texto) {
                const limpio = String(texto).trim();
                const candidatos = [];
                let tituloEncontrado = '';

                for (const coincidencia of limpio.matchAll(/```(?:json)?\s*([\s\S]*?)```/gi)) {
                    candidatos.push(coincidencia[1].trim());
                }

                if (limpio !== '') {
                    candidatos.push(limpio);
                }

                const inicio = limpio.indexOf('{');
                const fin = limpio.lastIndexOf('}');

                if (inicio !== -1 && fin > inicio) {
                    candidatos.push(limpio.slice(inicio, fin + 1));
                }

                for (const candidato of candidatos) {
                    try {
                        const objeto = JSON.parse(candidato);

                        if (!objeto || typeof objeto !== 'object' || Array.isArray(objeto)) {
                            continue;
                        }

                        const titulo = this.extraerTitulo(objeto);

                        if (titulo !== '') {
                            tituloEncontrado = titulo;
                        }

                        const perfil = this.normalizarPerfil(objeto);

                        if (perfil) {
                            return {
                                texto: this.textoDePerfil(perfil),
                                perfil,
                                titulo: titulo || this.extraerTitulo(perfil),
                            };
                        }

                        const mensaje = objeto.mensaje ?? objeto.respuesta ?? objeto.message ?? objeto.text;

                        if (typeof mensaje === 'string' && mensaje.trim() !== '') {
                            return { texto: mensaje, perfil: null, titulo };
                        }
                    } catch (errorJson) {
                        // El texto no es JSON; se sigue evaluando como mensaje normal.
                    }
                }

                return { texto, perfil: null, titulo: tituloEncontrado };
            },

            normalizarPerfil(objeto) {
                if (!objeto || typeof objeto !== 'object' || Array.isArray(objeto)) {
                    return null;
                }

                if (objeto.completado === false || objeto.completado === 'false' || objeto.completado === 0) {
                    return null;
                }

                const tecnicas = objeto.habilidades_tecnicas ?? objeto.habilidadesTecnicas ?? objeto.tecnicas;
                const blandas = objeto.habilidades_blandas ?? objeto.habilidadesBlandas ?? objeto.blandas;

                if (tecnicas === undefined && blandas === undefined) {
                    return null;
                }

                return {
                    ...objeto,
                    completado: true,
                    habilidades_tecnicas: tecnicas,
                    habilidades_blandas: blandas,
                };
            },

            textoDePerfil(perfil) {
                const mensaje = perfil.mensaje ?? perfil.respuesta ?? perfil.message ?? perfil.text;

                if (mensaje === null || mensaje === undefined) {
                    return '';
                }

                return String(mensaje).trim();
            },

            aTexto(valor) {
                if (Array.isArray(valor)) {
                    return valor
                        .filter((elemento) => elemento !== null && elemento !== undefined && String(elemento).trim() !== '')
                        .map((elemento) => String(elemento).trim())
                        .join(', ');
                }

                if (valor === null || valor === undefined) {
                    return '';
                }

                return String(valor).trim();
            },

            contar(texto) {
                return texto === '' ? 0 : texto.split(',').filter((elemento) => elemento.trim() !== '').length;
            },

            generarSessionId() {
                if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
                    return crypto.randomUUID();
                }

                return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (caracter) => {
                    const aleatorio = Math.floor(Math.random() * 16);
                    const valor = caracter === 'x' ? aleatorio : (aleatorio & 0x3) | 0x8;

                    return valor.toString(16);
                });
            },

            reiniciar() {
                this.sessionId = this.generarSessionId();
                this.mensajes = [{ rol: 'agente', texto: this.mensajeInicial }];
                this.borrador = '';
                this.error = null;
                this.completado = false;
                this.tituloSugerido = '';
                this.tituloAutocompletado = false;
                this.habilidadesTecnicas = this.iniciales.tecnicas;
                this.habilidadesBlandas = this.iniciales.blandas;
                this.desplazar();
            },

            desplazar() {
                this.$nextTick(() => {
                    const contenedor = this.$refs.conversacion;

                    if (contenedor) {
                        contenedor.scrollTop = contenedor.scrollHeight;
                    }
                });
            },
        }));
    });
</script>
