@props([
    'cardWidth' => 'max-w-md',
    // Split screen (brand panel + form) for authentication; centered card for long pages (privacy policy).
    'dividida' => true,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white font-sans text-stone-900 antialiased">
        @if ($dividida)
            <div class="flex min-h-screen">
                {{-- Brand panel (desktop only) --}}
                <aside class="relative hidden w-[44%] max-w-xl flex-col justify-between overflow-hidden bg-amber-900 p-10 text-white lg:flex" data-panel-marca>
                    <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-white/5"></div>
                    <div class="pointer-events-none absolute -bottom-32 -left-20 h-80 w-80 rounded-full bg-black/10"></div>

                    <x-marca claro tamano="lg" :href="url('/')" class="relative" />

                    <div class="relative">
                        <h2 class="text-3xl font-semibold leading-tight tracking-tight">
                            Gestiona tus procesos de selección de principio a fin.
                        </h2>
                        <p class="mt-3 max-w-md text-sm text-amber-100/90">
                            Desde el requerimiento firmado hasta el acta de contratación, con agentes de IA que te ayudan a encontrar al candidato ideal.
                        </p>

                        <ul class="mt-8 space-y-4 text-sm">
                            @foreach ([
                                'Requerimientos con firma digital SHA-256 y verificación pública por QR.',
                                'Candidatos internos, por CV y desde LinkedIn en un solo pipeline.',
                                'Actas de contratación y comprobantes electrónicos al instante.',
                            ] as $beneficio)
                                <li class="flex items-start gap-3">
                                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/15">
                                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    </span>
                                    <span class="text-amber-50">{{ $beneficio }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <p class="relative text-xs text-amber-100/70">
                        &copy; {{ date('Y') }} {{ config('app.name') }} ·
                        <a href="{{ route('politicas.privacidad') }}" class="underline underline-offset-2 hover:text-white">Política de privacidad</a>
                    </p>
                </aside>

                {{-- Form --}}
                <main class="flex flex-1 flex-col px-4 py-8 sm:px-8">
                    <div class="flex items-center justify-between">
                        <x-marca tamano="sm" :href="url('/')" class="lg:invisible" />
                        <a href="{{ url('/') }}" class="inline-flex items-center gap-1.5 text-sm text-stone-500 transition hover:text-stone-900">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                            </svg>
                            Volver al inicio
                        </a>
                    </div>

                    <div class="flex flex-1 items-center justify-center py-10">
                        <div class="w-full {{ $cardWidth }}">
                            {{ $slot }}
                        </div>
                    </div>

                    <p class="text-center text-xs text-stone-400 lg:hidden">
                        &copy; {{ date('Y') }} {{ config('app.name') }}
                    </p>
                </main>
            </div>
        @else
            <div class="flex min-h-screen flex-col items-center bg-[#FAF7F2] px-4 py-10 sm:px-6">
                <div class="w-full {{ $cardWidth }}">
                    <div class="mb-6 flex justify-center">
                        <x-marca :href="url('/')" />
                    </div>

                    <div class="w-full rounded-2xl border border-stone-200 bg-white px-6 py-8 shadow-sm sm:px-8">
                        {{ $slot }}
                    </div>

                    <p class="mt-6 text-center text-xs text-stone-400">
                        &copy; {{ date('Y') }} {{ config('app.name') }}
                    </p>
                </div>
            </div>
        @endif
    </body>
</html>
