<x-admin-layout title="Nuevo requerimiento">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('requerimientos.index') }}" class="text-stone-500 transition hover:text-stone-900">
                Requerimientos
            </a>
            <span class="text-stone-300">/</span>
            <span class="font-medium text-stone-900">Nuevo</span>
        </div>
    </x-slot>

    <div class="space-y-6">
        <header>
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Procesos de selección</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Nuevo requerimiento</h1>
            <p class="mt-2 max-w-2xl text-base text-stone-500">
                Completa los datos del puesto y conversa con el asistente para definir las competencias requeridas.
            </p>
        </header>

        @include('requerimientos.partials.form', [
            'action' => route('requerimientos.store'),
            'method' => 'POST',
            'submitLabel' => 'Guardar requerimiento',
        ])
    </div>
</x-admin-layout>
