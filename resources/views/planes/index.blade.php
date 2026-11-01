@php
    $funcionesBase = [
        'Requerimientos con firma digital SHA-256 y PDF institucional',
        'Gestión de empleados y perfiles de competencias',
        'Pipeline de postulaciones con candidatos internos',
        'Contratación con control de vacantes y acta con QR',
    ];

    $funcionesAgentes = [
        'Asistente de perfil con IA en requerimientos',
        'Subida de CV con extracción automática por IA',
        'Escaneo de candidatos en LinkedIn con IA',
    ];

    $puedeGestionarPlan = auth()->user()->puedeGestionarPlan();
    $check = 'M4.5 12.75l6 6 9-13.5';
    $candado = 'M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z';
@endphp

<x-admin-layout title="Planes y pagos">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <span class="text-stone-500">Sistema</span>
            <span class="text-stone-300">/</span>
            <span class="font-medium text-stone-900">Planes y pagos</span>
        </div>
    </x-slot>

    <div class="space-y-6">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Suscripción de la organización</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Planes y pagos</h1>
                <p class="mt-2 max-w-2xl text-base text-stone-500">
                    El plan se aplica a toda la organización: al activar Premium, todos los usuarios acceden a los agentes de IA.
                </p>
            </div>

            <div class="rounded-xl border border-stone-200 bg-[#FAF7F2] px-4 py-3 text-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Plan actual</p>
                <div class="mt-1 flex items-center gap-2">
                    <span class="text-base font-semibold text-stone-900">{{ $planActual->nombre_plan }}</span>
                    <x-badge :variant="$planActual->permiteAgentes() ? 'success' : 'danger'">
                        {{ $planActual->permiteAgentes() ? 'Agentes activos' : 'Sin agentes' }}
                    </x-badge>
                </div>
                @if ($suscripcion && ! $planActual->esGratuito())
                    <p class="mt-1 text-xs text-stone-500">
                        Activo desde {{ $suscripcion->created_at?->format('d/m/Y') }}
                        @if ($suscripcion->user) · por {{ $suscripcion->user->name }} @endif
                    </p>
                    @if ($suscripcion->vence_at)
                        <p @class(['mt-0.5 text-xs font-medium', 'text-amber-900' => $suscripcion->estaPorVencer(), 'text-stone-700' => ! $suscripcion->estaPorVencer()])>
                            Vence el {{ $suscripcion->vence_at->format('d/m/Y') }} · {{ $suscripcion->diasRestantes() }} {{ $suscripcion->diasRestantes() === 1 ? 'día' : 'días' }}
                        </p>
                    @endif
                @endif
            </div>
        </header>

        @if ($suscripcion?->estaPorVencer())
            <div class="flex flex-col gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 sm:flex-row sm:items-center sm:justify-between" role="status" data-aviso-vencimiento>
                <p>
                    <span class="font-semibold">Tu plan {{ $planActual->nombre_plan }} vence en {{ $suscripcion->diasRestantes() }} {{ $suscripcion->diasRestantes() === 1 ? 'día' : 'días' }}.</span>
                    Al vencer, la organización volverá al plan gratuito y los agentes de IA se deshabilitarán para todos.
                </p>
                @if ($puedeGestionarPlan)
                    <x-button variant="primary" size="sm" :href="route('planes.pago', $planActual)" class="shrink-0">Renovar ahora</x-button>
                @endif
            </div>
        @elseif ($suscripcionVencida)
            <div class="flex flex-col gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 sm:flex-row sm:items-center sm:justify-between" role="status" data-aviso-vencido>
                <p>
                    <span class="font-semibold">Tu plan {{ $suscripcionVencida->plan?->nombre_plan }} venció el {{ $suscripcionVencida->vence_at->format('d/m/Y') }}.</span>
                    La organización está en el plan gratuito y los agentes de IA están deshabilitados.
                </p>
                @if ($puedeGestionarPlan && $suscripcionVencida->plan)
                    <x-button variant="primary" size="sm" :href="route('planes.pago', $suscripcionVencida->plan)" class="shrink-0">Renovar plan</x-button>
                @endif
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($planes as $plan)
                @php
                    $esActual = $planActual->is($plan) || ($planActual->esGratuito() && $plan->esGratuito());
                    $ahorro = $planMensual ? $plan->ahorroFrente($planMensual) : null;
                @endphp

                <section
                    @class([
                        'flex flex-col overflow-hidden rounded-2xl border bg-white shadow-sm',
                        'border-amber-900 ring-1 ring-amber-900' => $esActual,
                        'border-stone-200' => ! $esActual,
                    ])
                    data-plan="{{ $plan->nombre_plan }}"
                >
                    <div @class(['border-t-4 p-6', 'border-amber-900' => $plan->permiteAgentes(), 'border-stone-300' => ! $plan->permiteAgentes()])>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-semibold text-stone-900">{{ $plan->nombre_plan }}</h2>
                                <p class="mt-1 text-sm text-stone-500">
                                    {{ $plan->permiteAgentes() ? 'Todas las funciones, incluidos los agentes de IA.' : 'Funciones esenciales de gestión, sin agentes de IA.' }}
                                </p>
                            </div>

                            <div class="flex shrink-0 flex-col items-end gap-1.5">
                                @if ($esActual)
                                    <x-badge variant="success">Plan actual</x-badge>
                                @endif
                                @if ($ahorro)
                                    <x-badge variant="pending">Ahorra {{ $ahorro }}%</x-badge>
                                @endif
                            </div>
                        </div>

                        <p class="mt-5 flex items-baseline gap-1.5">
                            <span class="text-3xl font-semibold tracking-tight text-stone-900">{{ $plan->precioFormateado() }}</span>
                            <span class="text-sm text-stone-500">{{ $plan->periodoEtiqueta() }}</span>
                        </p>
                        @if ($ahorro && $plan->duracion_dias >= 365)
                            <p class="mt-1 text-xs text-stone-500">
                                Equivale a S/ {{ number_format((float) $plan->precio / 12, 2) }} al mes · 365 días de acceso
                            </p>
                        @elseif ($plan->esRecurrente())
                            <p class="mt-1 text-xs text-stone-500">{{ $plan->duracion_dias }} días de acceso desde el pago</p>
                        @else
                            <p class="mt-1 text-xs text-stone-500">Sin vencimiento</p>
                        @endif
                    </div>

                    <ul class="flex-1 space-y-2.5 border-t border-stone-100 px-6 py-5 text-sm">
                        @foreach ($funcionesBase as $funcion)
                            <li class="flex items-start gap-2.5 text-stone-900">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $check }}" />
                                </svg>
                                {{ $funcion }}
                            </li>
                        @endforeach

                        @foreach ($funcionesAgentes as $funcion)
                            <li @class(['flex items-start gap-2.5', 'text-stone-900' => $plan->permiteAgentes(), 'text-stone-400' => ! $plan->permiteAgentes()])>
                                @if ($plan->permiteAgentes())
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $check }}" />
                                    </svg>
                                @else
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-stone-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $candado }}" />
                                    </svg>
                                @endif
                                {{ $funcion }}
                            </li>
                        @endforeach
                    </ul>

                    <div class="border-t border-stone-100 bg-[#FAF7F2] px-6 py-4">
                        @if ($esActual)
                            @if (! $plan->esGratuito() && $puedeGestionarPlan)
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($plan->esRecurrente())
                                        <x-button variant="primary" size="sm" :href="route('planes.pago', $plan)">Renovar</x-button>
                                    @endif
                                    <x-confirm-modal
                                        title="Volver al plan gratuito"
                                        description="La organización pasará al plan gratuito y los agentes de IA (asistente de perfil, extracción de CV y escaneo de LinkedIn) quedarán deshabilitados para todos los usuarios. El historial de pagos se conserva."
                                        confirm-label="Volver al plan gratuito"
                                        variant="danger"
                                        trigger-variant="secondary"
                                        :action="route('planes.gratuito')"
                                        trigger-size="sm"
                                    >
                                        Volver al plan gratuito
                                    </x-confirm-modal>
                                </div>
                            @else
                                <p class="text-xs font-medium text-stone-600">Este es el plan activo de la organización.</p>
                            @endif
                        @elseif ($plan->esGratuito())
                            <p class="text-xs text-stone-500">Disponible al volver desde un plan de pago.</p>
                        @elseif ($puedeGestionarPlan)
                            <x-button :variant="$planActual->esPremium() ? 'secondary' : 'primary'" :href="route('planes.pago', $plan)" class="w-full">
                                {{ $planActual->esPremium() ? 'Cambiar a' : 'Mejorar a' }} {{ $plan->nombre_plan }}
                            </x-button>
                        @else
                            <p class="text-xs font-medium text-stone-600">
                                Solicita el plan {{ $plan->nombre_plan }} al administrador de la organización.
                            </p>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>

        @if ($pagos !== null)
            <section class="space-y-3">
                <div>
                    <h2 class="text-base font-semibold text-stone-900">Historial de pagos</h2>
                    <p class="mt-0.5 text-xs text-stone-500">Pagos simulados registrados por la organización. No se procesa dinero real.</p>
                </div>

                @if ($pagos->isEmpty())
                    <x-card>
                        <p class="py-4 text-center text-sm text-stone-500">Aún no se registraron pagos.</p>
                    </x-card>
                @else
                    <x-table :headers="['Fecha', 'Plan', 'Periodo', 'Método', 'Referencia', 'Transacción', 'Monto', 'Estado', 'Comprobante']">
                        @foreach ($pagos as $pago)
                            <tr>
                                <td class="whitespace-nowrap px-6 py-4 text-stone-900">
                                    {{ $pago->created_at?->format('d/m/Y H:i') }}
                                    @if ($pago->suscripcion?->user)
                                        <span class="block text-xs text-stone-500">{{ $pago->suscripcion->user->name }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-stone-900">{{ $pago->suscripcion?->plan?->nombre_plan ?? '—' }}</td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs text-stone-500">
                                    @if ($pago->suscripcion?->vence_at)
                                        Hasta {{ $pago->suscripcion->vence_at->format('d/m/Y') }}
                                    @else
                                        Sin vencimiento
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-stone-900">{{ $pago->metodoEtiqueta() }}</td>
                                <td class="px-6 py-4 text-stone-500">{{ $pago->referencia ?? '—' }}</td>
                                <td class="px-6 py-4 font-mono text-xs text-stone-700">{{ $pago->transaccion_id }}</td>
                                <td class="whitespace-nowrap px-6 py-4 font-medium text-stone-900">S/ {{ number_format((float) $pago->monto, 2) }}</td>
                                <td class="px-6 py-4">
                                    <x-badge :variant="$pago->estado ? 'success' : 'danger'">{{ $pago->estado ? 'Aprobado' : 'Rechazado' }}</x-badge>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    @if ($pago->comprobante)
                                        <p class="font-mono text-xs text-stone-700">{{ $pago->comprobante->numero() }}</p>
                                        <p class="text-[11px] text-stone-500">{{ $pago->comprobante->esFactura() ? 'Factura' : 'Boleta' }}</p>
                                        <x-button variant="secondary" size="sm" class="mt-1.5" :href="route('planes.comprobante', $pago)">Descargar</x-button>
                                    @elseif ($pago->estado)
                                        <x-button variant="secondary" size="sm" :href="route('planes.comprobante', $pago)">Emitir y descargar</x-button>
                                    @else
                                        <span class="text-xs text-stone-500">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </x-table>

                    @if ($pagos->hasPages())
                        <div>{{ $pagos->links() }}</div>
                    @endif
                @endif
            </section>
        @endif
    </div>
</x-admin-layout>
