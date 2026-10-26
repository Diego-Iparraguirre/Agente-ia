<x-admin-layout title="Dashboard">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <span class="text-stone-500">Panel general</span>
            <span class="text-stone-300">/</span>
            <span class="font-medium text-stone-900">Dashboard</span>
        </div>
    </x-slot>

    <div class="-m-8 min-h-[calc(100vh-4rem)] bg-[#fcfbf9] p-8">
        <header>
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Resumen</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Dashboard</h1>
            <p class="mt-2 max-w-2xl text-base text-stone-500">Panel general en construcción</p>
        </header>

        <x-card class="mt-6 rounded-2xl p-6">
            <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#FAF7F2] text-amber-900">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                    </svg>
                </span>

                <h2 class="mt-4 text-lg font-semibold text-stone-900">Sin información por ahora</h2>
                <p class="mt-1 max-w-md text-sm text-stone-500">
                    Los indicadores y accesos rápidos del panel se habilitarán en una próxima actualización.
                </p>
            </div>
        </x-card>
    </div>
</x-admin-layout>
