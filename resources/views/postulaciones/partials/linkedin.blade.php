@if ($linkedin->isEmpty())
    <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#FAF7F2] text-amber-900">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" />
            </svg>
        </span>
        <h3 class="mt-4 text-base font-semibold text-stone-900">Aún no hay perfiles de LinkedIn</h3>
        <p class="mt-1 max-w-md text-sm text-stone-500">
            Escanea candidatos según las habilidades técnicas del requerimiento y súmalos al pipeline.
        </p>
    </div>
@else
    @include('postulaciones.partials.tabla-candidatos', ['candidatos' => $linkedin, 'origen' => 'linkedin'])
@endif
