@php
    $qrBase64 = base64_encode(
        \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(180)->margin(1)->generate($codigoQr)
    );

    $metodoInicial = old('metodo', 'yape');
    $metodoInicial = in_array($metodoInicial, \App\Models\Pago::METODOS, true) ? $metodoInicial : 'yape';

    $inputClass = 'block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900';
    $labelClass = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700';
    $errorClass = 'border-red-400 focus:border-red-500 focus:ring-red-200';

    $billeteras = [
        'yape' => ['nombre' => 'Yape', 'numero' => '987 654 321', 'color' => 'text-[#742384]'],
        'plin' => ['nombre' => 'Plin', 'numero' => '912 345 678', 'color' => 'text-[#0E7C86]'],
    ];
@endphp

<x-admin-layout :title="($esRenovacion ? 'Renovar · ' : 'Pago · ').$plan->nombre_plan">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('planes.index') }}" class="text-stone-500 transition hover:text-stone-900">Planes y pagos</a>
            <span class="text-stone-300">/</span>
            <span class="font-medium text-stone-900">Pago {{ $plan->nombre_plan }}</span>
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-button variant="secondary" size="sm" :href="route('planes.index')">Volver</x-button>
    </x-slot>

    <div class="space-y-6">
        <div class="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status">
            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-700" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
            </svg>
            <p>
                <span class="font-semibold">Pago simulado.</span>
                Este es un prototipo académico: no se procesa dinero real ni se guardan datos de tarjeta. Al confirmar, el plan se activa de inmediato.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <aside class="lg:col-span-5">
                <x-card title="Resumen del pedido" :description="$esRenovacion ? 'Renovación de la suscripción de la organización.' : 'Suscripción para toda la organización.'">
                    @if ($esRenovacion)
                        <p class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-900">
                            Los días se suman al vencimiento actual: no pierdes el tiempo que ya pagaste.
                        </p>
                    @endif

                    <dl class="space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-stone-500">Plan</dt>
                            <dd class="flex items-center gap-2 font-medium text-stone-900">
                                {{ $plan->nombre_plan }}
                                <x-badge variant="success">Agentes de IA</x-badge>
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-stone-500">Modalidad</dt>
                            <dd class="font-medium text-stone-900">
                                {{ $plan->modalidad() }}@if ($plan->esRecurrente()) · {{ $plan->duracion_dias }} días @endif
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-stone-500">{{ $esRenovacion ? 'Nuevo vencimiento' : 'Activo hasta' }}</dt>
                            <dd class="font-medium text-stone-900" data-vence-at>{{ $venceAt?->format('d/m/Y') ?? 'Sin vencimiento' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-stone-500">Alcance</dt>
                            <dd class="font-medium text-stone-900">Todos los usuarios</dd>
                        </div>
                    </dl>

                    <ul class="mt-5 space-y-2 border-t border-stone-100 pt-5 text-sm text-stone-900">
                        @foreach (['Asistente de perfil con IA', 'Extracción de CV con IA', 'Escaneo de LinkedIn con IA'] as $funcion)
                            <li class="flex items-start gap-2.5">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                                {{ $funcion }}
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-5 flex items-baseline justify-between border-t-2 border-stone-900 pt-4">
                        <span class="text-sm font-semibold uppercase tracking-wider text-stone-700">Total {{ $plan->periodoEtiqueta() }}</span>
                        <span class="text-2xl font-semibold tracking-tight text-stone-900">{{ $plan->precioFormateado() }}</span>
                    </div>
                </x-card>
            </aside>

            <section class="lg:col-span-7">
                <form
                    method="POST"
                    action="{{ route('planes.pago.confirmar', $plan) }}"
                    x-data="{
                        metodo: @js($metodoInicial),
                        tipoDocumento: @js(old('tipo_documento', $empresa?->tipo_documento ?? 'RUC')),
                        enviando: false,
                        codigoDemo() {
                            const campo = this.$root.querySelector('input[name=codigo_operacion]:not([disabled])');

                            if (campo) {
                                campo.value = String(Math.floor(100000 + Math.random() * 900000));
                            }
                        },
                        tarjetaDemo() {
                            this.$refs.numeroTarjeta.value = '4242 4242 4242 4242';
                            this.$refs.nombreTitular.value = @js(auth()->user()->name);
                            this.$refs.vencimiento.value = '12/' + String((new Date().getFullYear() + 3) % 100).padStart(2, '0');
                            this.$refs.cvv.value = '123';
                        },
                        confirmar() {
                            if (this.enviando) {
                                return;
                            }

                            // Short simulated processing time before submitting.
                            this.enviando = true;
                            setTimeout(() => this.$el.submit(), 1200);
                        },
                    }"
                    x-on:submit.prevent="confirmar()"
                    class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm"
                >
                    @csrf
                    <input type="hidden" name="metodo" x-bind:value="metodo" value="{{ $metodoInicial }}">

                    <div class="space-y-4 border-b border-stone-200 px-6 py-5" data-datos-facturacion>
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <h3 class="text-base font-semibold text-stone-900">Datos de facturación</h3>
                                <p class="mt-0.5 text-xs text-stone-500">
                                    {{ $empresa ? 'Precargados desde Configuración; puedes corregirlos antes de pagar.' : 'Se guardarán como datos de la empresa en Configuración.' }}
                                </p>
                            </div>
                            <x-badge variant="info">
                                <span x-text="tipoDocumento === 'RUC' ? 'Se emitirá Factura electrónica' : 'Se emitirá Boleta de venta electrónica'">Se emitirá Factura electrónica</span>
                            </x-badge>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label for="tipo_documento" class="{{ $labelClass }}">Documento</label>
                                <select id="tipo_documento" name="tipo_documento" x-model="tipoDocumento" class="{{ $inputClass }} pr-9">
                                    <option value="RUC" @selected(old('tipo_documento', $empresa?->tipo_documento ?? 'RUC') === 'RUC')>RUC</option>
                                    <option value="DNI" @selected(old('tipo_documento', $empresa?->tipo_documento) === 'DNI')>DNI</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label for="numero_documento" class="{{ $labelClass }}">Número</label>
                                <input id="numero_documento" name="numero_documento" type="text" inputmode="numeric" required
                                    x-bind:maxlength="tipoDocumento === 'RUC' ? 11 : 8"
                                    x-bind:placeholder="tipoDocumento === 'RUC' ? '20XXXXXXXXX' : '8 dígitos'"
                                    value="{{ old('numero_documento', $empresa?->numero_documento) }}"
                                    @class([$inputClass, $errorClass => $errors->has('numero_documento')])>
                                <x-input-error :messages="$errors->get('numero_documento')" class="mt-1" />
                            </div>
                        </div>

                        <div>
                            <label for="razon_social" class="{{ $labelClass }}">
                                <span x-text="tipoDocumento === 'RUC' ? 'Razón social' : 'Nombre completo'">Razón social</span>
                            </label>
                            <input id="razon_social" name="razon_social" type="text" maxlength="150" required
                                value="{{ old('razon_social', $empresa?->razon_social) }}"
                                @class([$inputClass, $errorClass => $errors->has('razon_social')])>
                            <x-input-error :messages="$errors->get('razon_social')" class="mt-1" />
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="direccion" class="{{ $labelClass }}">Dirección</label>
                                <input id="direccion" name="direccion" type="text" maxlength="255" required
                                    value="{{ old('direccion', $empresa?->direccion) }}"
                                    @class([$inputClass, $errorClass => $errors->has('direccion')])>
                                <x-input-error :messages="$errors->get('direccion')" class="mt-1" />
                            </div>
                            <div>
                                <label for="correo_facturacion" class="{{ $labelClass }}">Correo</label>
                                <input id="correo_facturacion" name="correo" type="email" maxlength="100" required
                                    value="{{ old('correo', $empresa?->correo) }}"
                                    @class([$inputClass, $errorClass => $errors->has('correo')])>
                                <x-input-error :messages="$errors->get('correo')" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    <div class="border-b border-stone-200 px-6 py-4">
                        <h3 class="text-base font-semibold text-stone-900">Método de pago</h3>
                        <nav class="mt-3 flex flex-wrap gap-1.5" role="tablist" aria-label="Método de pago">
                            @foreach (['yape' => 'Yape', 'plin' => 'Plin', 'tarjeta' => 'Tarjeta de prueba'] as $valor => $etiqueta)
                                <button
                                    type="button"
                                    role="tab"
                                    x-on:click="metodo = @js($valor)"
                                    x-bind:aria-selected="metodo === @js($valor)"
                                    x-bind:class="metodo === @js($valor)
                                        ? 'bg-amber-900 text-white shadow-sm'
                                        : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900'"
                                    class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                                >
                                    {{ $etiqueta }}
                                </button>
                            @endforeach
                        </nav>
                    </div>

                    <div class="p-6">
                        @foreach ($billeteras as $clave => $billetera)
                            <div
                                x-show="metodo === @js($clave)"
                                @style(['display: none' => $metodoInicial !== $clave])
                                role="tabpanel"
                                class="grid grid-cols-1 gap-6 sm:grid-cols-5"
                            >
                                <div class="flex flex-col items-center rounded-xl border border-stone-200 bg-[#FAF7F2] p-4 text-center sm:col-span-2">
                                    <img src="data:image/svg+xml;base64,{{ $qrBase64 }}" width="160" height="160" alt="Código QR de {{ $billetera['nombre'] }} (ficticio)" class="rounded-lg bg-white p-2">
                                    <p class="mt-3 text-sm font-semibold {{ $billetera['color'] }}">{{ $billetera['nombre'] }}</p>
                                    <p class="text-xs text-stone-500">Escanea o yapea al {{ $billetera['numero'] }}</p>
                                    <p class="mt-1 text-[11px] font-medium uppercase tracking-wider text-stone-400">QR ficticio</p>
                                </div>

                                <div class="space-y-4 sm:col-span-3">
                                    <p class="text-sm text-stone-600">
                                        Simula el pago de <span class="font-semibold text-stone-900">{{ $plan->precioFormateado() }}</span> y registra el celular y el código de operación.
                                    </p>

                                    <div>
                                        <label for="celular-{{ $clave }}" class="{{ $labelClass }}">Celular {{ $billetera['nombre'] }}</label>
                                        <input
                                            id="celular-{{ $clave }}"
                                            name="celular"
                                            type="tel"
                                            inputmode="numeric"
                                            maxlength="11"
                                            placeholder="9XXXXXXXX"
                                            value="{{ $metodoInicial === $clave ? old('celular') : '' }}"
                                            x-bind:disabled="metodo !== @js($clave)"
                                            @class([$inputClass, $errorClass => $metodoInicial === $clave && $errors->has('celular')])
                                        >
                                        @if ($metodoInicial === $clave)
                                            <x-input-error :messages="$errors->get('celular')" class="mt-1" />
                                        @endif
                                    </div>

                                    <div>
                                        <label for="codigo-{{ $clave }}" class="{{ $labelClass }}">Código de operación</label>
                                        <div class="flex gap-2">
                                            <input
                                                id="codigo-{{ $clave }}"
                                                name="codigo_operacion"
                                                type="text"
                                                inputmode="numeric"
                                                maxlength="8"
                                                placeholder="6 a 8 dígitos"
                                                value="{{ $metodoInicial === $clave ? old('codigo_operacion') : '' }}"
                                                x-bind:disabled="metodo !== @js($clave)"
                                                @class([$inputClass, $errorClass => $metodoInicial === $clave && $errors->has('codigo_operacion')])
                                            >
                                            <x-button type="button" variant="secondary" size="sm" class="shrink-0" x-on:click="codigoDemo()">
                                                Generar código de prueba
                                            </x-button>
                                        </div>
                                        @if ($metodoInicial === $clave)
                                            <x-input-error :messages="$errors->get('codigo_operacion')" class="mt-1" />
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        <div x-show="metodo === 'tarjeta'" @style(['display: none' => $metodoInicial !== 'tarjeta']) role="tabpanel" class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-stone-200 bg-[#FAF7F2] px-4 py-3 text-xs text-stone-600">
                                <span>Tarjeta de prueba: <span class="font-mono font-semibold text-stone-900">4242 4242 4242 4242</span> · cualquier fecha futura · CVV 123</span>
                                <x-button type="button" variant="secondary" size="sm" x-on:click="tarjetaDemo()">Usar tarjeta de prueba</x-button>
                            </div>

                            <div>
                                <label for="numero_tarjeta" class="{{ $labelClass }}">Número de tarjeta</label>
                                <input id="numero_tarjeta" name="numero_tarjeta" type="text" inputmode="numeric" maxlength="19" placeholder="0000 0000 0000 0000" autocomplete="off"
                                    x-ref="numeroTarjeta" x-bind:disabled="metodo !== 'tarjeta'"
                                    @class([$inputClass, $errorClass => $errors->has('numero_tarjeta')])>
                                <x-input-error :messages="$errors->get('numero_tarjeta')" class="mt-1" />
                            </div>

                            <div>
                                <label for="nombre_titular" class="{{ $labelClass }}">Nombre del titular</label>
                                <input id="nombre_titular" name="nombre_titular" type="text" maxlength="80" placeholder="Como figura en la tarjeta" autocomplete="off"
                                    value="{{ old('nombre_titular') }}" x-ref="nombreTitular" x-bind:disabled="metodo !== 'tarjeta'"
                                    @class([$inputClass, $errorClass => $errors->has('nombre_titular')])>
                                <x-input-error :messages="$errors->get('nombre_titular')" class="mt-1" />
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label for="vencimiento" class="{{ $labelClass }}">Vencimiento</label>
                                    <input id="vencimiento" name="vencimiento" type="text" maxlength="5" placeholder="MM/AA" autocomplete="off"
                                        value="{{ old('vencimiento') }}" x-ref="vencimiento" x-bind:disabled="metodo !== 'tarjeta'"
                                        @class([$inputClass, $errorClass => $errors->has('vencimiento')])>
                                    <x-input-error :messages="$errors->get('vencimiento')" class="mt-1" />
                                </div>
                                <div>
                                    <label for="cvv" class="{{ $labelClass }}">CVV</label>
                                    <input id="cvv" name="cvv" type="password" inputmode="numeric" maxlength="3" placeholder="123" autocomplete="off"
                                        x-ref="cvv" x-bind:disabled="metodo !== 'tarjeta'"
                                        @class([$inputClass, $errorClass => $errors->has('cvv')])>
                                    <x-input-error :messages="$errors->get('cvv')" class="mt-1" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-stone-200 bg-[#FAF7F2] px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs text-stone-500">
                            Al confirmar, {{ $plan->nombre_plan }} {{ $esRenovacion ? 'se renueva' : 'se activa' }} para toda la organización{{ $venceAt ? ' hasta el '.$venceAt->format('d/m/Y') : '' }}.
                        </p>

                        <div class="flex justify-end gap-3">
                            <x-button variant="secondary" :href="route('planes.index')">Cancelar</x-button>
                            <x-button type="submit" variant="success" x-bind:disabled="enviando">
                                <svg x-show="enviando" style="display: none;" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                                <span x-text="enviando ? 'Procesando pago…' : 'Confirmar pago de {{ $plan->precioFormateado() }}'">Confirmar pago de {{ $plan->precioFormateado() }}</span>
                            </x-button>
                        </div>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-admin-layout>
