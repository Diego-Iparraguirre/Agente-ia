<x-panel-layout title="Resumen">
    <div class="mb-6">
        <h2 class="text-lg font-semibold text-stone-900">Panel interno</h2>
        <p class="mt-1 text-sm text-stone-500">Vista general de las solicitudes recibidas.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <!-- Formularios de contacto -->
        <a
            href="{{ route('panel.contacto.index') }}"
            class="flex items-center gap-4 rounded-xl border border-stone-200 bg-white p-5 transition hover:border-stone-300 hover:bg-stone-50"
        >
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-amber-100">
                <svg class="h-6 w-6 text-amber-900" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                </svg>
            </span>
            <div class="min-w-0">
                <p class="text-sm font-medium text-stone-900">Formularios de contacto</p>
                @if ($contactosPendientes > 0)
                    <p class="text-sm text-amber-700">{{ $contactosPendientes }} pendiente(s)</p>
                @else
                    <p class="text-sm text-stone-500">Sin pendientes</p>
                @endif
            </div>
            <svg class="ml-auto h-5 w-5 shrink-0 text-stone-400" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
            </svg>
        </a>

        <!-- Buzón de soporte -->
        <a
            href="{{ route('panel.soporte.index') }}"
            class="flex items-center gap-4 rounded-xl border border-stone-200 bg-white p-5 transition hover:border-stone-300 hover:bg-stone-50"
        >
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-blue-100">
                <svg class="h-6 w-6 text-blue-700" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                </svg>
            </span>
            <div class="min-w-0">
                <p class="text-sm font-medium text-stone-900">Buzón de soporte</p>
                @if ($soportesPendientes > 0)
                    <p class="text-sm text-blue-700">{{ $soportesPendientes }} pendiente(s)</p>
                @else
                    <p class="text-sm text-stone-500">Sin pendientes</p>
                @endif
            </div>
            <svg class="ml-auto h-5 w-5 shrink-0 text-stone-400" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
            </svg>
        </a>
    </div>
</x-panel-layout>
