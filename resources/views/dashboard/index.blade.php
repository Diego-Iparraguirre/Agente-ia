@php
    $usuario = auth()->user();
    $hora = (int) now()->format('G');
    $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
    $nombreCorto = explode(' ', trim($usuario->nombreVisible()))[0];

    $diferencia = $indicadores['contrataciones'] - $indicadores['contrataciones_anterior'];
    $vacantesCubiertas = $indicadores['vacantes_totales'] - $indicadores['vacantes_por_cubrir'];

    $estilosAviso = [
        'error' => ['caja' => 'border-red-200 bg-red-50 text-red-800', 'icono' => 'text-red-600', 'path' => 'M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z'],
        'warning' => ['caja' => 'border-amber-200 bg-amber-50 text-amber-900', 'icono' => 'text-amber-700', 'path' => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z'],
        'info' => ['caja' => 'border-blue-200 bg-blue-50 text-blue-900', 'icono' => 'text-blue-700', 'path' => 'M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z'],
    ];

    $maxOrigen = max(1, collect($origenes)->max('postulantes'));
    $totalEmbudo = $embudo[0]['total'];
@endphp

<x-admin-layout title="Dashboard">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <span class="font-medium text-stone-900">Dashboard</span>
        </div>
    </x-slot>

    <div class="space-y-6">
        {{-- Greeting + period --}}
        <header class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">{{ now()->translatedFormat('l j \d\e F \d\e Y') }}</p>
                <h1 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">{{ $saludo }}, {{ $nombreCorto }}</h1>
                <p class="mt-2 text-base text-stone-500">Así va el reclutamiento de tu organización.</p>
            </div>

            <form
                method="GET"
                action="{{ route('dashboard') }}"
                x-data="filtrosDinamicos"
                x-on:change="actualizar()"
                x-on:submit.prevent="actualizar()"
                aria-label="Periodo de las métricas"
            >
                <fieldset class="inline-flex rounded-lg border border-stone-300 bg-[#EFE9E1] p-1" data-selector-periodo>
                    <legend class="sr-only">Periodo</legend>
                    @foreach ($periodos as $valor => $etiqueta)
                        <label class="cursor-pointer rounded-md px-3 py-1.5 text-sm font-medium text-stone-700 transition hover:text-stone-900 has-[:checked]:bg-amber-900 has-[:checked]:text-white has-[:checked]:shadow-sm has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-amber-900">
                            <input type="radio" name="periodo" value="{{ $valor }}" class="sr-only" @checked($periodo === (string) $valor)>
                            {{ $etiqueta }}
                        </label>
                    @endforeach
                </fieldset>
                <noscript><x-button type="submit" variant="secondary" size="sm">Aplicar</x-button></noscript>
            </form>
        </header>

        {{-- Setup checklist --}}
        @if ($pasosPendientes > 0)
            <section class="rounded-2xl border border-amber-200 bg-[#FAF7F2] p-6" data-primeros-pasos>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-stone-900">Primeros pasos</h2>
                        <p class="mt-0.5 text-sm text-stone-600">Completa la configuración para empezar a reclutar.</p>
                    </div>
                    <p class="text-sm font-medium text-stone-700">{{ count($pasos) - $pasosPendientes }} de {{ count($pasos) }} completados</p>
                </div>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-stone-200" role="progressbar" aria-valuemin="0" aria-valuemax="{{ count($pasos) }}" aria-valuenow="{{ count($pasos) - $pasosPendientes }}">
                    <div class="h-full rounded-full bg-amber-900" style="width: {{ (int) round((count($pasos) - $pasosPendientes) / count($pasos) * 100) }}%"></div>
                </div>

                <ol class="mt-5 grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach ($pasos as $indice => $paso)
                        <li @class(['flex items-start gap-3 rounded-xl border bg-white p-4', 'border-stone-200' => ! $paso['hecho'], 'border-emerald-200' => $paso['hecho']])>
                            @if ($paso['hecho'])
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white" aria-label="Completado">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                </span>
                            @else
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 border-stone-300 text-xs font-semibold text-stone-600">{{ $indice + 1 }}</span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p @class(['text-sm font-medium', 'text-stone-900' => ! $paso['hecho'], 'text-stone-500 line-through' => $paso['hecho']])>{{ $paso['titulo'] }}</p>
                                <p class="mt-0.5 text-xs text-stone-500">{{ $paso['descripcion'] }}</p>
                            </div>
                            @if (! $paso['hecho'] && $paso['enlace'])
                                <x-button variant="secondary" size="sm" :href="$paso['enlace']" class="shrink-0">{{ $paso['accion'] }}</x-button>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        {{-- Key indicators --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Indicadores clave" data-dinamico="indicadores">
            @foreach ([
                ['etiqueta' => 'Requerimientos abiertos', 'valor' => $indicadores['abiertos'], 'detalle' => 'Firmados y en proceso de selección', 'href' => route('postulaciones.index'), 'icono' => 'M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 00-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0112 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 01-.673-.38m0 0A2.18 2.18 0 013 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 013.413-.387m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.894m7.5 0a48.667 48.667 0 00-7.5 0'],
                ['etiqueta' => 'Pendientes de firma', 'valor' => $indicadores['pendientes'], 'detalle' => 'Esperan aprobación del administrador', 'href' => route('requerimientos.index', ['estado' => 'pendiente']), 'icono' => 'M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125'],
                ['etiqueta' => 'Vacantes por cubrir', 'valor' => $indicadores['vacantes_por_cubrir'], 'detalle' => $indicadores['vacantes_totales'] > 0 ? $vacantesCubiertas.' de '.$indicadores['vacantes_totales'].' ya cubiertas' : 'Sin requerimientos abiertos', 'href' => route('postulaciones.index'), 'icono' => 'M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM3 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 019.374 21c-2.331 0-4.512-.645-6.374-1.766z'],
            ] as $tarjeta)
                <a href="{{ $tarjeta['href'] }}" class="group rounded-2xl border border-stone-200 bg-white p-5 shadow-sm transition hover:border-amber-300 hover:shadow-md">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-sm font-medium text-stone-600">{{ $tarjeta['etiqueta'] }}</p>
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-100 text-amber-900">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $tarjeta['icono'] }}" /></svg>
                        </span>
                    </div>
                    <p class="mt-3 text-4xl font-semibold tracking-tight text-stone-900">{{ $tarjeta['valor'] }}</p>
                    <p class="mt-1 text-xs text-stone-500">{{ $tarjeta['detalle'] }}</p>
                </a>
            @endforeach

            <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-stone-600">Contrataciones</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-100 text-amber-900">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </span>
                </div>
                <p class="mt-3 text-4xl font-semibold tracking-tight text-stone-900">{{ $indicadores['contrataciones'] }}</p>
                <p class="mt-1 flex items-center gap-1 text-xs" data-variacion-contrataciones>
                    @if ($diferencia > 0)
                        <svg class="h-3.5 w-3.5 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" /></svg>
                        <span class="font-medium text-emerald-800">+{{ $diferencia }}</span>
                    @elseif ($diferencia < 0)
                        <svg class="h-3.5 w-3.5 text-red-600" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5L12 21m0 0l-7.5-7.5M12 21V3" /></svg>
                        <span class="font-medium text-red-700">{{ $diferencia }}</span>
                    @else
                        <span class="font-medium text-stone-600">Sin cambios</span>
                    @endif
                    <span class="text-stone-500">frente al periodo anterior ({{ $indicadores['contrataciones_anterior'] }})</span>
                </p>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            {{-- Warnings --}}
            <section class="xl:col-span-5">
                <x-card title="Requiere tu atención" class="h-full">
                    @if ($avisos === [])
                        <div class="flex items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" data-sin-avisos>
                            <svg class="h-5 w-5 shrink-0 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            Todo al día: no hay pendientes urgentes.
                        </div>
                    @else
                        <ul class="space-y-2.5" data-avisos>
                            @foreach ($avisos as $aviso)
                                @php
                                    $estilo = $estilosAviso[$aviso['tipo']];
                                @endphp
                                <li class="flex items-center gap-3 rounded-lg border px-3 py-2.5 text-sm {{ $estilo['caja'] }}">
                                    <svg class="h-5 w-5 shrink-0 {{ $estilo['icono'] }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $estilo['path'] }}" /></svg>
                                    <span class="flex-1">{{ $aviso['mensaje'] }}</span>
                                    <a href="{{ $aviso['enlace'] }}" class="shrink-0 text-xs font-semibold underline underline-offset-2 hover:no-underline">{{ $aviso['accion'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </section>

            {{-- Upcoming deadlines --}}
            <section class="xl:col-span-7">
                <x-card title="Próximos a vencer" description="Requerimientos firmados ordenados por fecha límite." class="h-full">
                    @if ($proximos->isEmpty())
                        <p class="py-6 text-center text-sm text-stone-500">No hay requerimientos abiertos con fecha límite.</p>
                    @else
                        <ul class="-my-2 divide-y divide-stone-100" data-proximos>
                            @foreach ($proximos as $requerimiento)
                                @php
                                    $dias = (int) today()->diffInDays($requerimiento->fecha_limite, false);
                                    $cubiertas = min($requerimiento->postulaciones_contratadas_count, $requerimiento->cantidad_vacantes);
                                    $avance = $requerimiento->cantidad_vacantes > 0 ? (int) round($cubiertas / $requerimiento->cantidad_vacantes * 100) : 0;
                                @endphp
                                <li class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:gap-4">
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('postulaciones.show', $requerimiento) }}" class="block truncate text-sm font-medium text-stone-900 hover:text-amber-900">{{ $requerimiento->titulo }}</a>
                                        <p class="text-xs text-stone-500">{{ $requerimiento->departamento?->nombre_departamento ?? 'Sin departamento' }} · vence el {{ $requerimiento->fecha_limite->format('d/m/Y') }}</p>
                                    </div>
                                    <div class="w-full sm:w-40" title="{{ $cubiertas }} de {{ $requerimiento->cantidad_vacantes }} vacantes cubiertas">
                                        <div class="flex justify-between text-[11px] text-stone-600">
                                            <span>{{ $cubiertas }} de {{ $requerimiento->cantidad_vacantes }} vacantes</span>
                                            <span>{{ $avance }}%</span>
                                        </div>
                                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-stone-100">
                                            <div class="h-full rounded-full bg-amber-900" style="width: {{ $avance }}%"></div>
                                        </div>
                                    </div>
                                    <span class="shrink-0 sm:w-28 sm:text-right">
                                        @if ($dias < 0)
                                            <x-badge variant="danger">Venció hace {{ abs($dias) }} {{ abs($dias) === 1 ? 'día' : 'días' }}</x-badge>
                                        @elseif ($dias === 0)
                                            <x-badge variant="pending">Vence hoy</x-badge>
                                        @elseif ($dias <= 7)
                                            <x-badge variant="pending">En {{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}</x-badge>
                                        @else
                                            <x-badge variant="info">En {{ $dias }} días</x-badge>
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </section>
        </div>

        {{-- Analytics for the selected period --}}
        <section class="grid grid-cols-1 gap-6 xl:grid-cols-12" aria-label="Análisis del reclutamiento" data-dinamico="analitica">
            <div class="xl:col-span-5">
                <x-card title="Embudo del reclutamiento" :description="'Postulaciones recibidas · '.mb_strtolower($periodos[$periodo]).'.'" class="h-full">
                    @if ($totalEmbudo === 0)
                        <p class="py-6 text-center text-sm text-stone-500">Sin postulaciones en este periodo.</p>
                    @else
                        <ul class="space-y-4" data-embudo>
                            @foreach ($embudo as $etapa)
                                <li title="{{ $etapa['etapa'] }}: {{ $etapa['total'] }} ({{ $etapa['porcentaje'] }}% de los postulantes)">
                                    <div class="flex items-baseline justify-between text-sm">
                                        <span class="font-medium text-stone-700">{{ $etapa['etapa'] }}</span>
                                        <span class="text-stone-900"><span class="font-semibold">{{ $etapa['total'] }}</span> <span class="text-xs text-stone-500">· {{ $etapa['porcentaje'] }}%</span></span>
                                    </div>
                                    <div class="mt-1.5 h-3 overflow-hidden rounded bg-stone-100">
                                        <div class="h-full rounded bg-amber-900" style="width: {{ max($etapa['total'] > 0 ? 2 : 0, $etapa['porcentaje']) }}%"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <p class="mt-4 text-xs text-stone-500">De cada 100 postulantes, {{ $embudo[2]['porcentaje'] }} terminan contratados.</p>
                    @endif
                </x-card>
            </div>

            <div class="xl:col-span-4">
                <x-card title="Efectividad por origen" description="Postulantes y contratados según su fuente." class="h-full">
                    @if (collect($origenes)->sum('postulantes') === 0)
                        <p class="py-6 text-center text-sm text-stone-500">Sin postulaciones en este periodo.</p>
                    @else
                        <div class="mb-4 flex items-center gap-4 text-xs text-stone-600" aria-hidden="true">
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-amber-200"></span>Postulantes</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-amber-900"></span>Contratados</span>
                        </div>
                        <ul class="space-y-4" data-origenes>
                            @foreach ($origenes as $fila)
                                <li title="{{ $fila['origen'] }}: {{ $fila['postulantes'] }} postulantes, {{ $fila['contratados'] }} contratados ({{ $fila['efectividad'] }}%)">
                                    <div class="flex items-baseline justify-between text-sm">
                                        <span class="font-medium text-stone-700">{{ $fila['origen'] }}</span>
                                        <span class="text-xs text-stone-600">{{ $fila['postulantes'] }} · <span class="font-semibold text-stone-900">{{ $fila['contratados'] }} contratados</span> ({{ $fila['efectividad'] }}%)</span>
                                    </div>
                                    <div class="relative mt-1.5 h-3 overflow-hidden rounded bg-stone-100">
                                        <div class="absolute inset-y-0 left-0 rounded bg-amber-200" style="width: {{ round($fila['postulantes'] / $maxOrigen * 100) }}%"></div>
                                        <div class="absolute inset-y-0 left-0 rounded border-r-2 border-white bg-amber-900" style="width: {{ round($fila['contratados'] / $maxOrigen * 100) }}%"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </div>

            <div class="xl:col-span-3">
                <x-card title="Tiempo de contratación" description="Desde la firma hasta cubrir las vacantes." class="h-full">
                    @if ($tiempo['promedio'] === null)
                        <p class="py-6 text-center text-sm text-stone-500">Ningún requerimiento se completó en este periodo.</p>
                    @else
                        <div data-tiempo-contratacion>
                            <p class="text-5xl font-semibold tracking-tight text-stone-900">{{ $tiempo['promedio'] }}</p>
                            <p class="mt-1 text-sm text-stone-600">{{ $tiempo['promedio'] === 1 ? 'día' : 'días' }} en promedio</p>
                            <dl class="mt-5 grid grid-cols-3 gap-2 border-t border-stone-100 pt-4 text-center text-xs">
                                <div><dt class="text-stone-500">Más rápido</dt><dd class="mt-0.5 font-semibold text-stone-900">{{ $tiempo['minimo'] }} d</dd></div>
                                <div><dt class="text-stone-500">Más lento</dt><dd class="mt-0.5 font-semibold text-stone-900">{{ $tiempo['maximo'] }} d</dd></div>
                                <div><dt class="text-stone-500">Cerrados</dt><dd class="mt-0.5 font-semibold text-stone-900">{{ $tiempo['cerrados'] }}</dd></div>
                            </dl>
                        </div>
                    @endif
                </x-card>
            </div>
        </section>

        {{-- Recent activity (admins) --}}
        @if ($actividad !== null)
            <x-card title="Actividad reciente" description="Últimas acciones registradas en la auditoría.">
                <x-slot name="actions">
                    <x-button variant="secondary" size="sm" :href="route('configuracion.auditoria.index')">Ver todo</x-button>
                </x-slot>

                @if ($actividad->isEmpty())
                    <p class="py-4 text-center text-sm text-stone-500">Aún no hay actividad registrada.</p>
                @else
                    <ul class="-my-2 divide-y divide-stone-100" data-actividad>
                        @foreach ($actividad as $registro)
                            <li class="flex items-start gap-3 py-3 text-sm">
                                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-semibold text-amber-900">
                                    {{ $registro->user ? mb_strtoupper(mb_substr($registro->user->nombreVisible(), 0, 1)) : '·' }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-stone-900"><span class="font-medium">{{ $registro->user?->nombreVisible() ?? 'Sistema' }}</span> · {{ $registro->descripcion }}</p>
                                    <p class="text-xs text-stone-500">{{ $registro->categoriaEtiqueta() }} · {{ $registro->created_at?->diffForHumans() }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        @endif
    </div>
</x-admin-layout>
