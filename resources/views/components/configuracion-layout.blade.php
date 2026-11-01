@props([
    'activa',
    'titulo',
])

{{-- Shared shell of every Configuración option: breadcrumb, header and options menu. --}}
<x-admin-layout :title="$titulo === 'Configuración' ? 'Configuración' : $titulo.' · Configuración'">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('configuracion.index') }}" class="text-stone-500 transition hover:text-stone-900">Configuración</a>
            <span class="text-stone-300">/</span>
            <span class="font-medium text-stone-900">{{ $titulo }}</span>
        </div>
    </x-slot>

    <div class="space-y-6">
        <header>
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Organización</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Configuración</h1>
            <p class="mt-2 max-w-2xl text-base text-stone-500">
                Administra los datos de la organización, el acceso de sus usuarios y el funcionamiento del sistema.
            </p>
        </header>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <aside class="lg:col-span-3">
                @include('configuracion.partials.menu', ['activa' => $activa])
            </aside>

            <div class="min-w-0 space-y-6 lg:col-span-9">
                {{ $slot }}
            </div>
        </div>
    </div>
</x-admin-layout>
