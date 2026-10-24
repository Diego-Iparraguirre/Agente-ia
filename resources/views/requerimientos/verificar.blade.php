@php
    $requerimiento = $firma?->requerimiento;
    $persona = $requerimiento?->empleado?->persona;
    $firmante = $firma?->user;
    $detalles = $requerimiento?->detalles ?? [];
    $tecnicas = $detalles['habilidades_tecnicas'] ?? [];
    $blandas = $detalles['habilidades_blandas'] ?? [];
    $reclutador = trim(($persona?->nombres ?? '').' '.($persona?->apellidos ?? ''));
    $codigo = $requerimiento
        ? 'REQ-'.str_pad((string) $requerimiento->id, 5, '0', STR_PAD_LEFT)
        : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>Verificación de documento · {{ config('app.name', 'Agente') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#FAF7F2] font-sans text-stone-900 antialiased">
        <header class="border-b border-stone-200 bg-white">
            <div class="mx-auto flex max-w-4xl items-center justify-between gap-4 px-4 py-5 sm:px-6">
                <a href="{{ url('/') }}" class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-900 text-base font-semibold text-white">
                        A
                    </span>
                    <span>
                        <span class="block text-base font-semibold text-stone-900">Agente</span>
                        <span class="block text-[11px] font-semibold uppercase tracking-widest text-stone-500">
                            Gestión de personal
                        </span>
                    </span>
                </a>

                <span class="rounded-full border border-stone-300 bg-[#FAF7F2] px-3 py-1 text-xs font-medium text-stone-600">
                    Verificación pública
                </span>
            </div>
        </header>

        <main class="mx-auto w-full max-w-4xl px-4 py-8 sm:px-6 sm:py-12">
            @if ($firma && $requerimiento)
                <section class="rounded-xl border border-emerald-300 bg-emerald-50 p-6 shadow-sm">
                    <div class="flex items-start gap-4">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>

                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-800">
                                Resultado de la consulta
                            </p>
                            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-emerald-950">
                                Documento Oficial Verificado
                            </h1>
                            <p class="mt-2 max-w-2xl text-sm text-emerald-900">
                                El hash consultado coincide con una firma registrada en la base de datos oficial.
                                Los datos mostrados a continuación son los que fueron aprobados y firmados digitalmente.
                            </p>
                        </div>
                    </div>
                </section>

                <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <section class="rounded-xl border border-stone-200 bg-white shadow-sm lg:col-span-2">
                        <div class="border-b border-stone-200 px-6 py-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">
                                Datos inmutables del requerimiento
                            </p>
                            <h2 class="mt-1 text-lg font-semibold text-stone-900">
                                {{ $requerimiento->titulo }}
                            </h2>
                        </div>

                        <dl class="grid grid-cols-1 gap-x-6 gap-y-5 px-6 py-5 sm:grid-cols-2">
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Código</dt>
                                <dd class="mt-1 font-mono text-sm font-semibold text-stone-900">{{ $codigo }}</dd>
                            </div>

                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Estado</dt>
                                <dd class="mt-1">
                                    <x-badge variant="success">Firmado</x-badge>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Vacantes</dt>
                                <dd class="mt-1 text-sm text-stone-900">{{ $requerimiento->cantidad_vacantes }}</dd>
                            </div>

                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Fecha límite</dt>
                                <dd class="mt-1 text-sm text-stone-900">
                                    {{ $requerimiento->fecha_limite?->format('d/m/Y') ?? 'No definida' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Departamento</dt>
                                <dd class="mt-1 text-sm text-stone-900">
                                    {{ $requerimiento->departamento?->nombre_departamento ?? '—' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Modalidad</dt>
                                <dd class="mt-1 text-sm text-stone-900">
                                    {{ $requerimiento->modalidad?->nombre_modalidad ?? '—' }}
                                </dd>
                            </div>

                            <div class="sm:col-span-2">
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Reclutador responsable</dt>
                                <dd class="mt-1 text-sm text-stone-900">
                                    {{ $reclutador !== '' ? $reclutador : '—' }}
                                    @if ($requerimiento->empleado?->rol)
                                        <span class="text-stone-500">· {{ $requerimiento->empleado->rol->nombre_rol }}</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>

                        <div class="border-t border-stone-200 px-6 py-5">
                            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                                <div>
                                    <h3 class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                        Habilidades técnicas
                                    </h3>

                                    @if (count($tecnicas))
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            @foreach ($tecnicas as $habilidad)
                                                <span class="rounded-full border border-amber-300 bg-amber-100 px-3 py-1 text-xs font-medium text-amber-900">
                                                    {{ $habilidad }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="mt-2 text-sm text-stone-500">No especificadas.</p>
                                    @endif
                                </div>

                                <div>
                                    <h3 class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                        Habilidades blandas
                                    </h3>

                                    @if (count($blandas))
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            @foreach ($blandas as $habilidad)
                                                <span class="rounded-full border border-emerald-300 bg-emerald-100 px-3 py-1 text-xs font-medium text-emerald-900">
                                                    {{ $habilidad }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="mt-2 text-sm text-stone-500">No especificadas.</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </section>

                    <aside class="space-y-6">
                        <section class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
                            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">
                                Certificación digital
                            </p>

                            <dl class="mt-4 space-y-4">
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Firmante</dt>
                                    <dd class="mt-1 text-sm font-medium text-stone-900">{{ $firmante?->name ?? 'No disponible' }}</dd>
                                    <dd class="text-xs text-stone-500">{{ $firmante?->email ?? '—' }}</dd>
                                </div>

                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Rol</dt>
                                    <dd class="mt-1 text-sm text-stone-900">
                                        {{ $requerimiento->empleado?->rol?->nombre_rol ?? '—' }}
                                    </dd>
                                </div>

                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Fecha y hora</dt>
                                    <dd class="mt-1 text-sm text-stone-900">
                                        {{ $firma->fec_firma?->format('Y-m-d H:i:s') ?? '—' }}
                                    </dd>
                                </div>

                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">IP de origen</dt>
                                    <dd class="mt-1 font-mono text-sm text-stone-900">{{ $firma->ip_origen ?? 'No registrada' }}</dd>
                                </div>
                            </dl>
                        </section>

                        <section class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
                            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">
                                Integridad
                            </p>

                            <div class="mt-4">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                    Hash de datos
                                </p>
                                <p class="mt-2 break-all rounded-lg border border-stone-200 bg-[#FAF7F2] px-3 py-2 font-mono text-[11px] leading-relaxed text-stone-900">
                                    {{ $firma->hash }}
                                </p>
                            </div>

                            <div class="mt-4">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                                    Hash del archivo PDF
                                </p>
                                <p class="mt-2 break-all rounded-lg border border-stone-200 bg-[#FAF7F2] px-3 py-2 font-mono text-[11px] leading-relaxed text-stone-900">
                                    {{ $firma->hash_archivo ?? 'No registrado' }}
                                </p>
                            </div>

                            <p class="mt-4 text-xs leading-relaxed text-stone-500">
                                El hash de datos certifica los datos aprobados. El hash del archivo PDF permite auditar
                                la integridad física del documento emitido.
                            </p>
                        </section>
                    </aside>
                </div>

                <section class="mt-6 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#FAF7F2] text-amber-900">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-sm font-medium text-stone-900">Verificación realizada correctamente</p>
                            <p class="mt-1 text-xs leading-relaxed text-stone-500">
                                Este resultado fue obtenido consultando el hash <span class="font-mono">{{ $hashConsultado }}</span>
                                en la base de datos oficial. Si el documento impreso presenta datos distintos a los mostrados aquí,
                                debe considerarse una copia adulterada.
                            </p>
                        </div>
                    </div>
                </section>
            @else
                <section class="rounded-xl border border-red-300 bg-red-50 p-6 shadow-sm">
                    <div class="flex items-start gap-4">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>

                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wider text-red-800">
                                Resultado de la consulta
                            </p>
                            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-red-950">
                                Documento no auténtico o no registrado
                            </h1>
                            <p class="mt-2 max-w-2xl text-sm text-red-900">
                                El hash consultado no corresponde a ningún documento firmado en la base de datos oficial.
                                Verifica que hayas escaneado el código QR completo o que la URL esté correctamente copiada.
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 rounded-lg border border-red-200 bg-white/70 p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-red-800">
                            Hash consultado
                        </p>
                        <p class="mt-2 break-all font-mono text-xs leading-relaxed text-stone-900">
                            {{ $hashConsultado }}
                        </p>
                    </div>
                </section>

                <div class="mt-6">
                    <x-button variant="secondary" :href="url('/')">
                        Volver al inicio
                    </x-button>
                </div>
            @endif
        </main>

        <footer class="border-t border-stone-200 bg-white">
            <div class="mx-auto flex max-w-4xl flex-col gap-2 px-4 py-6 text-xs text-stone-500 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p>Agente · Gestión de personal</p>
                <p>Verificación de documentos con firma digital SHA-256</p>
            </div>
        </footer>
    </body>
</html>
