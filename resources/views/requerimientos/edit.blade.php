<x-admin-layout :title="'Editar · '.$requerimiento->titulo">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('requerimientos.index') }}" class="text-stone-500 transition hover:text-stone-900">
                Requerimientos
            </a>
            <span class="text-stone-300">/</span>
            <a href="{{ route('requerimientos.show', $requerimiento) }}" class="text-stone-500 transition hover:text-stone-900">
                {{ $requerimiento->titulo }}
            </a>
            <span class="text-stone-300">/</span>
            <span class="font-medium text-stone-900">Editar</span>
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-badge variant="pending">Borrador</x-badge>
    </x-slot>

    <div class="space-y-6">
        <header>
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Procesos de selección</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Editar requerimiento</h1>
            <p class="mt-2 max-w-2xl text-base text-stone-500">
                Ajusta los datos generales o continúa la conversación con el asistente para afinar el perfil.
            </p>
        </header>

        @include('requerimientos.partials.form', [
            'action' => route('requerimientos.update', $requerimiento),
            'method' => 'PUT',
            'submitLabel' => 'Guardar cambios',
        ])
    </div>
</x-admin-layout>
