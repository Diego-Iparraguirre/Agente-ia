@php
    $inputClass = 'block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900';
    $labelClass = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700';
    $errorClass = 'border-red-400 focus:border-red-500 focus:ring-red-200';
    $origenes = [
        'configuracion' => ['variante' => 'success', 'etiqueta' => 'Configurado aquí'],
        'env' => ['variante' => 'info', 'etiqueta' => 'Desde .env'],
        'ninguno' => ['variante' => 'danger', 'etiqueta' => 'Sin configurar'],
    ];
@endphp

<x-configuracion-layout activa="integraciones" titulo="Integraciones de IA">
    <div class="rounded-lg border border-stone-200 bg-[#FAF7F2] px-4 py-3 text-sm text-stone-700">
        Los agentes de IA funcionan con workflows de <span class="font-semibold">n8n</span>. Lo que guardes aquí reemplaza al archivo
        <code class="font-mono text-xs">.env</code>; deja un campo vacío para volver a usar el valor del <code class="font-mono text-xs">.env</code>.
        "Probar conexión" solo verifica que el servidor n8n responda: <span class="font-semibold">no ejecuta el workflow</span> ni consume créditos.
    </div>

    <form method="POST" action="{{ route('configuracion.integraciones.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        @foreach ($integraciones as $integracion)
            @php
                $origen = $origenes[$integracion['origen']];
                $valorCampo = old($integracion['campo'], $integracion['valor']);
                $urlEfectiva = $integracion['valor'] ?: $integracion['original'];
            @endphp

            <x-card :title="$integracion['titulo']" :description="$integracion['descripcion']">
                <x-slot name="actions">
                    <x-badge :variant="$origen['variante']">{{ $origen['etiqueta'] }}</x-badge>
                </x-slot>

                <div
                    class="space-y-3"
                    x-data="{
                        url: @js((string) $valorCampo),
                        original: @js((string) $integracion['original']),
                        probando: false,
                        resultado: null,
                        async probar() {
                            this.probando = true;
                            this.resultado = null;

                            try {
                                const respuesta = await fetch(@js(route('configuracion.integraciones.probar')), {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-Requested-With': 'XMLHttpRequest',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '',
                                    },
                                    body: JSON.stringify({ url: this.url.trim() || this.original }),
                                });
                                const datos = await respuesta.json();

                                this.resultado = respuesta.ok
                                    ? datos
                                    : { ok: false, mensaje: datos.errors?.url?.[0] ?? datos.message ?? 'No se pudo probar la conexión.' };
                            } catch (error) {
                                this.resultado = { ok: false, mensaje: 'No se pudo contactar al servidor de la aplicación.' };
                            } finally {
                                this.probando = false;
                            }
                        },
                    }"
                >
                    <div>
                        <label for="{{ $integracion['campo'] }}" class="{{ $labelClass }}">URL del webhook</label>
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <input
                                id="{{ $integracion['campo'] }}"
                                name="{{ $integracion['campo'] }}"
                                type="url"
                                maxlength="255"
                                x-model="url"
                                value="{{ $valorCampo }}"
                                placeholder="{{ $integracion['original'] ?: 'http://localhost:5678/webhook/…' }}"
                                @class([$inputClass, $errorClass => $errors->has($integracion['campo'])])
                            >
                            <x-button type="button" variant="secondary" class="shrink-0" x-on:click="probar()" x-bind:disabled="probando || (! url.trim() && ! original)">
                                <span x-text="probando ? 'Probando…' : 'Probar conexión'">Probar conexión</span>
                            </x-button>
                        </div>
                        <x-input-error :messages="$errors->get($integracion['campo'])" class="mt-1" />
                        <p class="mt-1 text-xs text-stone-500">
                            Variable <code class="font-mono">{{ $integracion['env'] }}</code>:
                            {{ $integracion['original'] ?: 'sin valor en .env' }}
                        </p>
                    </div>

                    <p
                        x-show="resultado"
                        x-text="resultado?.mensaje"
                        x-bind:class="resultado?.ok ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-red-200 bg-red-50 text-red-700'"
                        class="rounded-lg border px-3 py-2 text-xs"
                        style="display: none;"
                        role="status"
                        data-resultado-prueba
                    ></p>
                </div>
            </x-card>
        @endforeach

        <x-card title="Tiempo de espera del escaneo de LinkedIn" description="Segundos que el sistema espera la respuesta del agente (búsqueda con Tavily y modelo de IA).">
            <div class="max-w-xs">
                <label for="timeout" class="{{ $labelClass }}">Segundos (10 a 300)</label>
                <input
                    id="timeout"
                    name="timeout"
                    type="number"
                    min="10"
                    max="300"
                    value="{{ old('timeout', $timeout) }}"
                    placeholder="{{ $timeoutOriginal }}"
                    @class([$inputClass, $errorClass => $errors->has('timeout')])
                >
                <x-input-error :messages="$errors->get('timeout')" class="mt-1" />
                <p class="mt-1 text-xs text-stone-500">Valor actual: {{ $timeoutEfectivo }} s · .env: {{ $timeoutOriginal }} s.</p>
            </div>
        </x-card>

        <div class="flex justify-end">
            <x-button type="submit" variant="primary">Guardar integraciones</x-button>
        </div>
    </form>
</x-configuracion-layout>
