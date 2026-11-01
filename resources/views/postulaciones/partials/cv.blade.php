@if ($cvs->isEmpty())
    <div class="flex flex-col items-center justify-center px-6 py-12 text-center">
        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#FAF7F2] text-amber-900">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
            </svg>
        </span>
        <h3 class="mt-4 text-base font-semibold text-stone-900">Aún no hay currículums cargados</h3>
        <p class="mt-1 max-w-md text-sm text-stone-500">
            Sube el CV de un candidato para extraer sus datos y habilidades con el asistente de n8n.
        </p>
    </div>
@else
    @include('postulaciones.partials.tabla-candidatos', ['candidatos' => $cvs, 'origen' => 'cv'])
@endif
