@php
    $persona = $empleado?->persona;

    $normalizarHabilidades = static function (mixed $valor): array {
        if (is_string($valor)) {
            $decodificadas = json_decode($valor, true);

            $valor = json_last_error() === JSON_ERROR_NONE && is_array($decodificadas)
                ? $decodificadas
                : explode(',', $valor);
        }

        if (! is_array($valor)) {
            return [];
        }

        return collect($valor)
            ->filter(fn (mixed $habilidad): bool => is_string($habilidad) && trim($habilidad) !== '')
            ->map(fn (string $habilidad): string => trim($habilidad))
            ->unique()
            ->values()
            ->all();
    };

    $tecnicasIniciales = $normalizarHabilidades(
        old('habilidades_tecnicas', data_get($persona?->habilidades, 'tecnicas', []))
    );
    $blandasIniciales = $normalizarHabilidades(
        old('habilidades_blandas', data_get($persona?->habilidades, 'blandas', []))
    );

    $pasoInicial = $errors->hasAny(['nombres', 'apellidos', 'celular', 'correo'])
        ? 1
        : ($errors->any() ? 2 : 1);

    $inputClass = 'block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900';
    $labelClass = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700';
    $errorClass = 'border-red-400 focus:border-red-500 focus:ring-red-200';
    $cancelUrl = $empleado
        ? route('empleados.show', $empleado)
        : route('empleados.index');
@endphp

<div
    x-data="empleadoForm({
        pasoInicial: {{ $pasoInicial }},
        tecnicas: @js($tecnicasIniciales),
        blandas: @js($blandasIniciales),
    })"
>
    <form method="POST" action="{{ $action }}" class="space-y-6" novalidate>
        @csrf
        @if (($method ?? 'POST') !== 'POST')
            @method($method)
        @endif

        <div class="rounded-xl border border-stone-200 bg-white p-4 shadow-sm">
            <ol class="flex flex-col gap-3 sm:flex-row sm:items-center sm:gap-6">
                <li class="flex items-center gap-3">
                    <span
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold transition-colors"
                        :class="paso === 1 ? 'bg-amber-900 text-white' : 'bg-[#EFE9E1] text-stone-600'"
                    >
                        1
                    </span>
                    <div>
                        <p class="text-sm font-semibold" :class="paso === 1 ? 'text-stone-900' : 'text-stone-500'">
                            Identificación y contacto
                        </p>
                        <p class="text-xs text-stone-500">Datos personales</p>
                    </div>
                </li>

                <li class="hidden h-px flex-1 bg-stone-200 sm:block"></li>

                <li class="flex items-center gap-3">
                    <span
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-semibold transition-colors"
                        :class="paso === 2 ? 'bg-amber-900 text-white' : 'bg-[#EFE9E1] text-stone-600'"
                    >
                        2
                    </span>
                    <div>
                        <p class="text-sm font-semibold" :class="paso === 2 ? 'text-stone-900' : 'text-stone-500'">
                            Competencias y rol
                        </p>
                        <p class="text-xs text-stone-500">Perfil profesional</p>
                    </div>
                </li>
            </ol>
        </div>

        <div x-show="paso === 1" class="space-y-6">
            <x-card title="Paso 1 · Datos personales" description="Información de identificación y contacto del colaborador.">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label for="nombres" class="{{ $labelClass }}">
                            Nombres <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="nombres"
                            name="nombres"
                            type="text"
                            value="{{ old('nombres', $persona?->nombres) }}"
                            maxlength="150"
                            required
                            x-ref="nombres"
                            x-on:keydown.enter.prevent="validarPaso1()"
                            placeholder="Ej. Ana María"
                            @class([$inputClass, $errorClass => $errors->has('nombres')])
                        >
                        <p x-show="errores.nombres" x-text="errores.nombres" class="mt-1 text-xs text-red-600"></p>
                        <x-input-error :messages="$errors->get('nombres')" class="mt-1" />
                    </div>

                    <div>
                        <label for="apellidos" class="{{ $labelClass }}">
                            Apellidos <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="apellidos"
                            name="apellidos"
                            type="text"
                            value="{{ old('apellidos', $persona?->apellidos) }}"
                            maxlength="150"
                            required
                            x-ref="apellidos"
                            x-on:keydown.enter.prevent="validarPaso1()"
                            placeholder="Ej. Pérez López"
                            @class([$inputClass, $errorClass => $errors->has('apellidos')])
                        >
                        <p x-show="errores.apellidos" x-text="errores.apellidos" class="mt-1 text-xs text-red-600"></p>
                        <x-input-error :messages="$errors->get('apellidos')" class="mt-1" />
                    </div>

                    <div>
                        <label for="celular" class="{{ $labelClass }}">
                            Celular <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="celular"
                            name="celular"
                            type="text"
                            inputmode="tel"
                            maxlength="20"
                            value="{{ old('celular', \App\Support\Telefono::normalizar($persona?->celular)) }}"
                            required
                            x-ref="celular"
                            x-on:blur="$el.value = normalizarCelular($el.value)"
                            x-on:keydown.enter.prevent="validarPaso1()"
                            placeholder="999999999"
                            @class([$inputClass, $errorClass => $errors->has('celular')])
                        >
                        <p class="mt-1 text-xs text-stone-500">9 dígitos. Se acepta con código de país (+51), que se quita al guardar.</p>
                        <p x-show="errores.celular" x-text="errores.celular" class="mt-1 text-xs text-red-600"></p>
                        <x-input-error :messages="$errors->get('celular')" class="mt-1" />
                    </div>

                    <div>
                        <label for="correo" class="{{ $labelClass }}">
                            Correo electrónico <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="correo"
                            name="correo"
                            type="email"
                            value="{{ old('correo', $persona?->correo) }}"
                            maxlength="100"
                            x-ref="correo"
                            x-on:keydown.enter.prevent="validarPaso1()"
                            placeholder="nombre@empresa.com"
                            @class([$inputClass, $errorClass => $errors->has('correo')])
                        >
                        <p class="mt-1 text-xs text-stone-500">Obligatorio. Debe tener un formato de correo válido.</p>
                        <p x-show="errores.correo" x-text="errores.correo" class="mt-1 text-xs text-red-600"></p>
                        <x-input-error :messages="$errors->get('correo')" class="mt-1" />
                    </div>
                </div>
            </x-card>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-200 pt-6">
                <x-button variant="secondary" :href="$cancelUrl">Cancelar</x-button>

                <x-button variant="primary" type="button" x-on:click="validarPaso1()">
                    Siguiente
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </x-button>
            </div>
        </div>

        <div x-show="paso === 2" class="space-y-6" style="display: none;">
            <x-card title="Paso 2 · Perfil profesional y competencias" description="Asigna el rol corporativo y registra las habilidades del colaborador.">
                <div class="space-y-6">
                    <div>
                        <label for="fk_rol" class="{{ $labelClass }}">
                            Rol corporativo <span class="text-red-600">*</span>
                        </label>
                        <select
                            id="fk_rol"
                            name="fk_rol"
                            required
                            x-ref="fkRol"
                            x-on:change="errorRol = ''"
                            @class([$inputClass, $errorClass => $errors->has('fk_rol')])
                        >
                            <option value="">Selecciona un rol</option>
                            @foreach ($roles as $rol)
                                <option
                                    value="{{ $rol->id }}"
                                    @selected((string) old('fk_rol', $empleado?->fk_rol) === (string) $rol->id)
                                >
                                    {{ $rol->nombre_rol }}
                                </option>
                            @endforeach
                        </select>
                        <p x-show="errorRol" x-text="errorRol" class="mt-1 text-xs text-red-600"></p>
                        <x-input-error :messages="$errors->get('fk_rol')" class="mt-1" />
                    </div>

                    <div>
                        <label for="nueva_tecnica" class="{{ $labelClass }}">
                            Habilidades técnicas <span class="text-red-600">*</span>
                        </label>
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <input
                                id="nueva_tecnica"
                                type="text"
                                x-model="nuevaTecnica"
                                x-on:keydown.enter.prevent="agregarTecnica()"
                                maxlength="50"
                                placeholder="Ej. Laravel, MySQL, Docker"
                                class="{{ $inputClass }}"
                            >
                            <x-button variant="secondary" type="button" x-on:click="agregarTecnica()">
                                Agregar
                            </x-button>
                        </div>
                        <p class="mt-1 text-xs text-stone-500">
                            Presiona Enter o el botón Agregar para incorporar cada competencia.
                        </p>
                        <p x-show="errorTecnica" x-text="errorTecnica" class="mt-1 text-xs text-red-600"></p>

                        <div x-show="tecnicas.length > 0" class="mt-3 flex flex-wrap gap-2">
                            <template x-for="(tecnica, index) in tecnicas" :key="tecnica">
                                <button
                                    type="button"
                                    x-on:click="quitarTecnica(index)"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700 transition hover:bg-emerald-100"
                                    title="Quitar habilidad"
                                >
                                    <span x-text="tecnica"></span>
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </template>
                        </div>

                        <p x-show="tecnicas.length === 0" class="mt-3 text-xs text-stone-500">
                            Aún no has agregado habilidades técnicas.
                        </p>

                        <x-input-error :messages="$errors->get('habilidades_tecnicas')" class="mt-1" />
                        <x-input-error :messages="$errors->get('habilidades_tecnicas.*')" class="mt-1" />
                    </div>

                    <div>
                        <label for="nueva_blanda" class="{{ $labelClass }}">
                            Habilidades blandas <span class="text-red-600">*</span>
                        </label>
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <input
                                id="nueva_blanda"
                                type="text"
                                x-model="nuevaBlanda"
                                x-on:keydown.enter.prevent="agregarBlanda()"
                                maxlength="50"
                                placeholder="Ej. Comunicación asertiva, Liderazgo"
                                class="{{ $inputClass }}"
                            >
                            <x-button variant="secondary" type="button" x-on:click="agregarBlanda()">
                                Agregar
                            </x-button>
                        </div>
                        <p class="mt-1 text-xs text-stone-500">
                            Presiona Enter o el botón Agregar para incorporar cada competencia.
                        </p>
                        <p x-show="errorBlanda" x-text="errorBlanda" class="mt-1 text-xs text-red-600"></p>

                        <div x-show="blandas.length > 0" class="mt-3 flex flex-wrap gap-2">
                            <template x-for="(blanda, index) in blandas" :key="blanda">
                                <button
                                    type="button"
                                    x-on:click="quitarBlanda(index)"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700 transition hover:bg-emerald-100"
                                    title="Quitar habilidad"
                                >
                                    <span x-text="blanda"></span>
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </template>
                        </div>

                        <p x-show="blandas.length === 0" class="mt-3 text-xs text-stone-500">
                            Aún no has agregado habilidades blandas.
                        </p>

                        <x-input-error :messages="$errors->get('habilidades_blandas')" class="mt-1" />
                        <x-input-error :messages="$errors->get('habilidades_blandas.*')" class="mt-1" />
                    </div>
                </div>
            </x-card>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-200 pt-6">
                <x-button variant="secondary" type="button" x-on:click="paso = 1">
                    Atrás
                </x-button>

                <x-button variant="primary" type="submit" x-on:click="validarPaso2($event)">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    {{ $submitLabel ?? 'Guardar empleado' }}
                </x-button>
            </div>
        </div>

        <input type="hidden" name="habilidades_tecnicas" :value="JSON.stringify(tecnicas)">
        <input type="hidden" name="habilidades_blandas" :value="JSON.stringify(blandas)">
    </form>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('empleadoForm', (config = {}) => ({
            paso: Number(config.pasoInicial) === 2 ? 2 : 1,
            tecnicas: Array.isArray(config.tecnicas) ? [...config.tecnicas] : [],
            blandas: Array.isArray(config.blandas) ? [...config.blandas] : [],
            nuevaTecnica: '',
            nuevaBlanda: '',
            errorTecnica: '',
            errorBlanda: '',
            errorRol: '',
            errores: {
                nombres: '',
                apellidos: '',
                celular: '',
                correo: '',
            },

            // Same rule as App\Support\Telefono: +51 987 654 321 → 987654321 (never truncates).
            normalizarCelular(valor) {
                let digitos = String(valor ?? '').replace(/\D/g, '');

                if (digitos.startsWith('00')) {
                    digitos = digitos.slice(2);
                }

                if (digitos.length === 11 && digitos.startsWith('519')) {
                    digitos = digitos.slice(2);
                }

                return digitos;
            },

            validarPaso1() {
                this.errores = { nombres: '', apellidos: '', celular: '', correo: '' };
                let valido = true;

                const nombres = this.$refs.nombres.value.trim();
                const apellidos = this.$refs.apellidos.value.trim();
                const celular = this.normalizarCelular(this.$refs.celular.value);
                this.$refs.celular.value = celular;
                const correo = this.$refs.correo.value.trim();

                if (nombres === '') {
                    this.errores.nombres = 'Ingresa los nombres.';
                    valido = false;
                } else if (nombres.length > 150) {
                    this.errores.nombres = 'Los nombres no deben superar los 150 caracteres.';
                    valido = false;
                }

                if (apellidos === '') {
                    this.errores.apellidos = 'Ingresa los apellidos.';
                    valido = false;
                } else if (apellidos.length > 150) {
                    this.errores.apellidos = 'Los apellidos no deben superar los 150 caracteres.';
                    valido = false;
                }

                if (! /^\d{9}$/.test(celular)) {
                    this.errores.celular = 'El celular debe tener 9 dígitos (se acepta con +51).';
                    valido = false;
                }

                if (correo === '') {
                    this.errores.correo = 'El correo es obligatorio.';
                    valido = false;
                } else if (! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo)) {
                    this.errores.correo = 'Ingresa un correo electrónico válido.';
                    valido = false;
                }

                if (valido) {
                    this.paso = 2;
                }
            },

            validarPaso2(event) {
                if (this.$refs.fkRol.value === '') {
                    event.preventDefault();
                    this.errorRol = 'Selecciona un rol corporativo.';
                    this.$refs.fkRol.focus();
                }
            },

            agregarTecnica() {
                const valor = this.nuevaTecnica.trim();

                if (valor === '') {
                    return;
                }

                if (valor.length > 50) {
                    this.errorTecnica = 'La habilidad no debe superar los 50 caracteres.';
                    return;
                }

                if (! this.tecnicas.includes(valor)) {
                    this.tecnicas.push(valor);
                }

                this.nuevaTecnica = '';
                this.errorTecnica = '';
            },

            quitarTecnica(index) {
                this.tecnicas.splice(index, 1);
            },

            agregarBlanda() {
                const valor = this.nuevaBlanda.trim();

                if (valor === '') {
                    return;
                }

                if (valor.length > 50) {
                    this.errorBlanda = 'La habilidad no debe superar los 50 caracteres.';
                    return;
                }

                if (! this.blandas.includes(valor)) {
                    this.blandas.push(valor);
                }

                this.nuevaBlanda = '';
                this.errorBlanda = '';
            },

            quitarBlanda(index) {
                this.blandas.splice(index, 1);
            },
        }));
    });
</script>
