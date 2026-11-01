@if (count($internos) === 0)
    <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#FAF7F2] text-amber-900">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0z" />
            </svg>
        </span>
        <h3 class="mt-4 text-base font-semibold text-stone-900">Sin colaboradores internos activos</h3>
        <p class="mt-1 max-w-md text-sm text-stone-500">
            Registra empleados activos con habilidades técnicas para encontrar coincidencias con este requerimiento.
        </p>
        <x-button variant="secondary" class="mt-5" :href="route('empleados.create')">Registrar empleado</x-button>
    </div>
@else
    @include('postulaciones.partials.tabla-candidatos', ['candidatos' => $internos, 'origen' => 'internos'])
@endif
