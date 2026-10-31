@php
    $notificaciones = [];

    $agregar = function (string $tipo, mixed $mensajes) use (&$notificaciones): void {
        foreach ((array) $mensajes as $mensaje) {
            if (is_string($mensaje) && trim($mensaje) !== '') {
                $notificaciones[] = [
                    'tipo' => $tipo,
                    'mensaje' => $mensaje,
                ];
            }
        }
    };

    $agregar('success', session('success'));
    $agregar('success', session('status'));
    $agregar('error', session('error'));
    $agregar('warning', session('warning'));

    $estilos = [
        'success' => [
            'contenedor' => 'border-emerald-300 bg-emerald-50 text-emerald-900',
            'icono' => 'text-emerald-700',
            'cerrar' => 'text-emerald-700 hover:bg-emerald-100 focus-visible:ring-emerald-500',
            'rol' => 'status',
            'path' => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        'error' => [
            'contenedor' => 'border-red-300 bg-red-50 text-red-900',
            'icono' => 'text-red-600',
            'cerrar' => 'text-red-700 hover:bg-red-100 focus-visible:ring-red-500',
            'rol' => 'alert',
            'path' => 'M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        'warning' => [
            'contenedor' => 'border-amber-300 bg-amber-50 text-amber-900',
            'icono' => 'text-amber-700',
            'cerrar' => 'text-amber-700 hover:bg-amber-100 focus-visible:ring-amber-500',
            'rol' => 'alert',
            'path' => 'M12 9v3.75m0 3h.008v.008H12v-.008zM21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
    ];
@endphp

{{--
    Server notifications come from the session flash. Client notifications can be
    triggered from JavaScript with:
    window.dispatchEvent(new CustomEvent('notificar', { detail: { tipo: 'success', mensaje: '...' } }))
--}}
<div
    x-data="{
        estilos: @js($estilos),
        items: [],
        agregar(detalle) {
            const tipo = this.estilos[detalle?.tipo] ? detalle.tipo : 'success';
            const mensaje = String(detalle?.mensaje ?? '').trim();

            if (mensaje === '') {
                return;
            }

            const id = Date.now() + Math.random();
            this.items.push({ id, tipo, mensaje, visible: true });
            setTimeout(() => this.quitar(id), 6000);
        },
        quitar(id) {
            const item = this.items.find((i) => i.id === id);

            if (item) {
                item.visible = false;
                setTimeout(() => this.items = this.items.filter((i) => i.id !== id), 250);
            }
        },
    }"
    x-on:notificar.window="agregar($event.detail)"
    class="pointer-events-none fixed inset-x-0 top-6 z-50 flex justify-end px-4 sm:px-6"
>
        <div class="pointer-events-auto w-full max-w-sm space-y-3">
            @foreach ($notificaciones as $notificacion)
                @php
                    $estilo = $estilos[$notificacion['tipo']];
                @endphp

                <div
                    x-data="{ visible: true }"
                    x-init="setTimeout(() => visible = false, 4000)"
                    x-show="visible"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="flex items-start gap-3 rounded-xl border px-4 py-3 text-sm shadow-sm {{ $estilo['contenedor'] }}"
                    role="{{ $estilo['rol'] }}"
                >
                    <svg class="mt-0.5 h-4 w-4 shrink-0 {{ $estilo['icono'] }}" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $estilo['path'] }}" />
                    </svg>

                    <p class="flex-1">{{ $notificacion['mensaje'] }}</p>

                    <button
                        type="button"
                        x-on:click="visible = false"
                        class="rounded-md p-0.5 transition focus:outline-none focus-visible:ring-2 {{ $estilo['cerrar'] }}"
                    >
                        <span class="sr-only">Cerrar mensaje</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            @endforeach

            <template x-for="item in items" :key="item.id">
                <div
                    x-show="item.visible"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="flex items-start gap-3 rounded-xl border px-4 py-3 text-sm shadow-sm"
                    :class="estilos[item.tipo].contenedor"
                    :role="estilos[item.tipo].rol"
                >
                    <svg class="mt-0.5 h-4 w-4 shrink-0" :class="estilos[item.tipo].icono" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" :d="estilos[item.tipo].path" />
                    </svg>

                    <p class="flex-1" x-text="item.mensaje"></p>

                    <button
                        type="button"
                        x-on:click="quitar(item.id)"
                        class="rounded-md p-0.5 transition focus:outline-none focus-visible:ring-2"
                        :class="estilos[item.tipo].cerrar"
                    >
                        <span class="sr-only">Cerrar mensaje</span>
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </template>
        </div>
</div>
