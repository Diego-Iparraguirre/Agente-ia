@php
    $requerimiento = $acta?->requerimiento;
    // The act shows who was hired when it was issued (its stored copy), not the current state.
    $contratados = collect($acta?->contratados ?? $requerimiento?->postulaciones
        ?->filter(fn ($postulacion) => $postulacion->estado === 'contratado')
        ->sortBy('id')
        ->map(fn ($postulacion) => [
            'nombre' => $postulacion->postulante()?->nombre_completo ?? 'Candidato sin nombre',
            'correo' => $postulacion->postulante()?->correo,
            'origen' => $postulacion->origen?->nombre_origen,
        ])
        ->values()
        ->all() ?? []);
    $codigo = $requerimiento
        ? 'ACT-'.str_pad((string) $requerimiento->id, 5, '0', STR_PAD_LEFT)
        : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>Verificación de acta · {{ config('app.name') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#FAF7F2] font-sans text-stone-900 antialiased">
        <header class="border-b border-stone-200 bg-white">
            <div class="mx-auto flex max-w-4xl items-center justify-between gap-4 px-4 py-5 sm:px-6">
                <x-marca href="{{ url('/') }}" subtitulo="Gestión de personal" />

                <span class="rounded-full border border-stone-300 bg-[#FAF7F2] px-3 py-1 text-xs font-medium text-stone-600">
                    Verificación pública
                </span>
            </div>
        </header>

        <main class="mx-auto w-full max-w-4xl px-4 py-8 sm:px-6 sm:py-12">
            <x-aviso-archivo-verificado />

            @if ($acta && $requerimiento)
                <section class="rounded-xl border border-emerald-300 bg-emerald-50 p-6 shadow-sm">
                    <div class="flex items-start gap-4">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>

                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-800">Resultado de la consulta</p>
                            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-emerald-950">Acta Oficial Verificada</h1>
                            <p class="mt-2 max-w-2xl text-sm text-emerald-900">
                                El hash consultado coincide con un acta de contratación registrada en la base de datos oficial.
                                Los datos mostrados a continuación son los que fueron certificados digitalmente.
                            </p>
                        </div>
                    </div>
                </section>

                <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <section class="rounded-xl border border-stone-200 bg-white shadow-sm lg:col-span-2">
                        <div class="border-b border-stone-200 px-6 py-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Datos del requerimiento</p>
                            <h2 class="mt-1 text-lg font-semibold text-stone-900">{{ $requerimiento->titulo }}</h2>
                        </div>

                        <dl class="grid grid-cols-1 gap-x-6 gap-y-5 px-6 py-5 sm:grid-cols-2">
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Código</dt>
                                <dd class="mt-1 font-mono text-sm font-semibold text-stone-900">{{ $codigo }}</dd>
                            </div>

                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Estado</dt>
                                <dd class="mt-1"><x-badge variant="info">Completo</x-badge></dd>
                            </div>

                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Vacantes</dt>
                                <dd class="mt-1 text-sm text-stone-900">{{ $requerimiento->cantidad_vacantes }}</dd>
                            </div>

                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Fecha límite</dt>
                                <dd class="mt-1 text-sm text-stone-900">{{ $requerimiento->fecha_limite?->format('d/m/Y') ?? 'No definida' }}</dd>
                            </div>

                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Departamento</dt>
                                <dd class="mt-1 text-sm text-stone-900">{{ $requerimiento->departamento?->nombre_departamento ?? '—' }}</dd>
                            </div>

                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Modalidad</dt>
                                <dd class="mt-1 text-sm text-stone-900">{{ $requerimiento->modalidad?->nombre_modalidad ?? '—' }}</dd>
                            </div>
                        </dl>

                        <div class="border-t border-stone-200 px-6 py-5">
                            <h3 class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Candidatos contratados</h3>

                            <div class="mt-3 divide-y divide-stone-100">
                                @forelse ($contratados as $contratado)
                                    <div class="flex items-center justify-between gap-4 py-3">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-medium text-stone-900">{{ $contratado['nombre'] ?? 'Candidato sin nombre' }}</p>
                                            <p class="mt-0.5 text-xs text-stone-500">
                                                {{ ($contratado['correo'] ?? null) ?: 'Sin correo registrado' }}
                                            </p>
                                        </div>
                                        <x-badge variant="success">{{ ($contratado['origen'] ?? null) ?: 'Candidato' }}</x-badge>
                                    </div>
                                @empty
                                    <p class="py-3 text-sm text-stone-500">Sin candidatos contratados registrados.</p>
                                @endforelse
                            </div>
                        </div>
                    </section>

                    <aside class="space-y-6">
                        <section class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
                            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Certificación digital</p>

                            <dl class="mt-4 space-y-4">
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Firmante</dt>
                                    <dd class="mt-1 text-sm font-medium text-stone-900">{{ $acta->user?->name ?? 'No disponible' }}</dd>
                                    <dd class="text-xs text-stone-500">{{ $acta->user?->email ?? '—' }}</dd>
                                </div>

                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Fecha y hora</dt>
                                    <dd class="mt-1 text-sm text-stone-900">{{ $acta->created_at?->format('Y-m-d H:i:s') ?? '—' }}</dd>
                                </div>

                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">IP de origen</dt>
                                    <dd class="mt-1 font-mono text-sm text-stone-900">{{ $acta->ip_origen ?? 'No registrada' }}</dd>
                                </div>
                            </dl>
                        </section>

                        <section class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
                            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Integridad</p>

                            <div class="mt-4">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Hash de datos</p>
                                <p class="mt-2 break-all rounded-lg border border-stone-200 bg-[#FAF7F2] px-3 py-2 font-mono text-[11px] leading-relaxed text-stone-900">
                                    {{ $acta->hash }}
                                </p>
                            </div>

                            <div class="mt-4">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Hash del archivo PDF</p>
                                <p class="mt-2 break-all rounded-lg border border-stone-200 bg-[#FAF7F2] px-3 py-2 font-mono text-[11px] leading-relaxed text-stone-900">
                                    {{ $acta->hash_archivo ?? 'No registrado' }}
                                </p>
                            </div>
                        </section>
                    </aside>
                </div>
            @else
                <section class="rounded-xl border border-red-300 bg-red-50 p-6 shadow-sm">
                    <div class="flex items-start gap-4">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>

                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wider text-red-800">Resultado de la consulta</p>
                            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-red-950">Acta no auténtica o no registrada</h1>
                            <p class="mt-2 max-w-2xl text-sm text-red-900">
                                El hash consultado no corresponde a ningún acta de contratación registrada en la base de datos oficial.
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 rounded-lg border border-red-200 bg-white/70 p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-red-800">Hash consultado</p>
                        <p class="mt-2 break-all font-mono text-xs leading-relaxed text-stone-900">{{ $hashConsultado }}</p>
                    </div>
                </section>

                <div class="mt-6">
                    <x-button variant="secondary" :href="url('/')">Volver al inicio</x-button>
                </div>
            @endif
        </main>

        <footer class="border-t border-stone-200 bg-white">
            <div class="mx-auto flex max-w-4xl flex-col gap-2 px-4 py-6 text-xs text-stone-500 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p>{{ config('app.name') }} · Gestión de personal</p>
                <p>Verificación de actas con firma digital SHA-256</p>
            </div>
        </footer>
    </body>
</html>
