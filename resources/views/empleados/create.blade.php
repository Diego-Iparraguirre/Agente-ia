<x-admin-layout title="Nuevo empleado">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('empleados.index') }}" class="text-stone-500 transition hover:text-stone-900">
                Empleados
            </a>
            <span class="text-stone-300">/</span>
            <span class="font-medium text-stone-900">Nuevo</span>
        </div>
    </x-slot>

    <div class="-m-8 min-h-[calc(100vh-4rem)] bg-white p-8">
        <div class="mx-auto max-w-4xl space-y-6">
            <header>
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Administración de personal</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Nuevo empleado</h1>
                <p class="mt-2 max-w-2xl text-base text-stone-500">
                    Registra los datos personales, el rol corporativo y las competencias del colaborador.
                </p>
            </header>

            @include('empleados.partials.form', [
                'action' => route('empleados.store'),
                'method' => 'POST',
                'submitLabel' => 'Guardar empleado',
            ])
        </div>
    </div>
</x-admin-layout>
