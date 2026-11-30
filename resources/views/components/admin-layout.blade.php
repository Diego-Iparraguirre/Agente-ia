@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title.' · '.config('app.name') : config('app.name') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white font-sans text-stone-900 antialiased">
        <x-notification />

        <div x-data="{ sidebarOpen: false }" class="min-h-screen">
            <x-admin-sidebar />

            <!-- Overlay del sidebar en móvil -->
            <div
                x-show="sidebarOpen"
                x-transition.opacity
                @click="sidebarOpen = false"
                class="fixed inset-0 z-30 bg-stone-900/40 lg:hidden"
                style="display: none;"
            ></div>

            <div class="flex min-h-screen min-w-0 flex-col lg:pl-64">
                <!-- Barra superior -->
                <header class="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-4 border-b border-stone-200 bg-white px-4 sm:px-6 lg:px-8">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="inline-flex items-center justify-center rounded-lg p-2 text-stone-500 transition hover:bg-[#EFE9E1] hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-900 lg:hidden"
                    >
                        <span class="sr-only">Abrir menú</span>
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                        </svg>
                    </button>

                    <div class="min-w-0 flex-1">
                        @isset($header)
                            {{ $header }}
                        @else
                            <p class="truncate text-sm font-medium text-[#1C1917]">{{ $title }}</p>
                        @endisset
                    </div>

                    @isset($actions)
                        <div class="flex items-center gap-2">
                            {{ $actions }}
                        </div>
                    @endisset
                </header>

                @if (auth()->user()?->esDemo())
                    @php
                        $cuentaDemo = app(\App\Services\Demo\CuentaDemo::class);
                        $usosDemo = $cuentaDemo->resumenUsos(request());
                        $minutosDemo = $cuentaDemo->minutosRestantes(request());
                    @endphp
                    <div class="flex flex-col gap-2 border-b border-amber-200 bg-amber-50 px-4 py-2.5 text-xs text-amber-900 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8" role="status" data-banner-demo>
                        <p>
                            <span class="font-semibold">Estás en modo demo · quedan {{ $minutosDemo }} min.</span>
                            Contraseña para firmar: <span class="font-mono font-semibold">{{ config('demo.password') }}</span>
                            · Usos de IA restantes hoy:
                            @foreach (\App\Services\Demo\CuentaDemo::AGENTES as $agente => $etiqueta)
                                {{ $etiqueta }} <span class="font-semibold">{{ $usosDemo[$agente] }}</span>@if (! $loop->last), @endif
                            @endforeach
                        </p>
                        <a href="{{ url('/').'#contacto' }}" class="shrink-0 font-semibold underline underline-offset-2 hover:text-amber-950">Contáctanos para contratar</a>
                    </div>
                @endif

                <!-- Área de contenido -->
                <main class="flex-1 bg-white">
                    <div class="w-full px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>
