@php
    $nombreCompleto = trim(($empleado->persona?->nombres ?? '').' '.($empleado->persona?->apellidos ?? ''));
    $nombreCompleto = $nombreCompleto !== '' ? $nombreCompleto : 'Empleado';
@endphp

<x-admin-layout :title="'Editar · '.$nombreCompleto">
    <x-slot name="header">
        <div class="flex min-w-0 items-center gap-2 text-sm">
            <a href="{{ route('empleados.index') }}" class="shrink-0 text-stone-500 transition hover:text-stone-900">
                Empleados
            </a>
            <span class="text-stone-300">/</span>
            <a href="{{ route('empleados.show', $empleado) }}" class="truncate text-stone-500 transition hover:text-stone-900">
                {{ $nombreCompleto }}
            </a>
            <span class="text-stone-300">/</span>
            <span class="shrink-0 font-medium text-stone-900">Editar</span>
        </div>
    </x-slot>

    <x-slot name="actions">
        @if ($empleado->activo)
            <x-badge variant="success">Activo</x-badge>
        @else
            <x-badge variant="danger">Inactivo</x-badge>
        @endif
    </x-slot>

    <div class="-m-8 min-h-[calc(100vh-4rem)] bg-white p-8">
        <div class="mx-auto max-w-4xl space-y-6">
            <header>
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Administración de personal</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Editar empleado</h1>
                <p class="mt-2 max-w-2xl text-base text-stone-500">
                    Actualiza los datos personales, el rol y las competencias de {{ $nombreCompleto }}.
                </p>
            </header>

            @include('empleados.partials.form', [
                'action' => route('empleados.update', $empleado),
                'method' => 'PUT',
                'submitLabel' => 'Guardar cambios',
            ])
        </div>
    </div>
</x-admin-layout>
