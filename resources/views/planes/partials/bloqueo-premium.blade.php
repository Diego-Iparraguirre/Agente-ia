{{--
    Locked state for AI agent features without the Superior plan.
    Params: $funcion (string, feature name), $descripcion (?string), $compacto (bool, inline variant).
--}}
@php
    $funcion = $funcion ?? 'Esta función';
    $descripcion = $descripcion ?? 'Usa agentes de IA y está disponible en el plan Superior.';
    $compacto = $compacto ?? false;
    $puedeGestionarPlan = auth()->user()?->puedeGestionarPlan() === true;
    $candado = 'M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z';
@endphp

@if ($compacto)
    <div class="flex flex-wrap items-center justify-end gap-2" data-bloqueo-premium>
        <span class="inline-flex items-center gap-1.5 text-xs text-stone-600">
            <svg class="h-3.5 w-3.5 text-amber-900" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $candado }}" />
            </svg>
            <x-badge variant="pending">Superior</x-badge>
        </span>

        @if ($puedeGestionarPlan)
            <x-button variant="primary" size="sm" :href="route('planes.index')">Mejorar plan</x-button>
        @else
            <x-button variant="secondary" size="sm" disabled title="Solicita la mejora al plan Superior al administrador">
                {{ $funcion }}
            </x-button>
        @endif
    </div>
@else
    <div class="flex flex-col items-center justify-center px-6 py-10 text-center" data-bloqueo-premium>
        <span class="flex h-12 w-12 items-center justify-center rounded-full border border-amber-300 bg-amber-100 text-amber-900">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $candado }}" />
            </svg>
        </span>

        <div class="mt-4 flex items-center gap-2">
            <h3 class="text-base font-semibold text-stone-900">{{ $funcion }}</h3>
            <x-badge variant="pending">Superior</x-badge>
        </div>

        <p class="mt-1 max-w-sm text-sm text-stone-500">{{ $descripcion }}</p>

        @if ($puedeGestionarPlan)
            <x-button variant="primary" size="sm" class="mt-5" :href="route('planes.index')">Ver planes</x-button>
        @else
            <p class="mt-4 text-xs font-medium text-stone-600">Solicita la mejora al plan Superior al administrador.</p>
        @endif
    </div>
@endif
