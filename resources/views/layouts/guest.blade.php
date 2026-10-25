@props(['cardWidth' => 'max-w-md'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-stone-900 antialiased">
        <div class="min-h-screen flex flex-col justify-center items-center bg-[#fcfbf9] px-4 py-10 sm:px-6">
            <div class="w-full {{ $cardWidth }}">
                <div class="flex justify-center mb-6">
                    <a href="{{ url('/') }}" class="inline-flex items-center justify-center">
                        <img
                            src="{{ asset('images/logo.png') }}"
                            alt="{{ config('app.name', 'Gestión de Personal') }}"
                            class="h-16 w-auto object-contain"
                        >
                    </a>
                </div>

                <div class="w-full bg-white border border-stone-200 rounded-2xl shadow-sm px-6 py-8 sm:px-8">
                    {{ $slot }}
                </div>

                <p class="mt-6 text-center text-xs text-stone-400">
                    &copy; {{ date('Y') }} {{ config('app.name', 'Gestión de Personal') }}
                </p>
            </div>
        </div>
    </body>
</html>
