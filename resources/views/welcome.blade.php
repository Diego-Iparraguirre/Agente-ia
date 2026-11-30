@php
    $funciones = [
        [
            'titulo' => 'Requerimientos con firma digital',
            'texto' => 'Crea solicitudes de personal, apruébalas con tu contraseña y obtén un PDF con sello SHA-256 que no se puede alterar.',
            'icono' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
        ],
        [
            'titulo' => 'Pipeline de candidatos',
            'texto' => 'Reúne en un solo lugar a candidatos internos, currículums y perfiles de LinkedIn, con su nivel de coincidencia.',
            'icono' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
        ],
        [
            'titulo' => 'Agentes de IA',
            'texto' => 'Un asistente define el perfil del puesto, extrae los datos de los CV y busca perfiles compatibles en LinkedIn.',
            'icono' => 'M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z',
        ],
        [
            'titulo' => 'Actas con código QR',
            'texto' => 'Al cubrir las vacantes, emite el acta de contratación firmada; cualquiera puede verificarla escaneando su QR.',
            'icono' => 'M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z M6.75 6.75h.75v.75h-.75v-.75zM6.75 16.5h.75v.75h-.75v-.75zM16.5 6.75h.75v.75h-.75v-.75zM13.5 13.5h.75v.75h-.75v-.75zM13.5 19.5h.75v.75h-.75v-.75zM19.5 13.5h.75v.75h-.75v-.75zM19.5 19.5h.75v.75h-.75v-.75zM16.5 16.5h.75v.75h-.75v-.75z',
        ],
        [
            'titulo' => 'Planes y comprobantes',
            'texto' => 'Activa el plan Básico o Superior para toda tu organización y descarga tu factura o boleta electrónica con el IGV desglosado.',
            'icono' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z',
        ],
        [
            'titulo' => 'Seguridad y auditoría',
            'texto' => 'Roles y permisos, control de sesiones y un registro de cada acción importante: quién hizo qué y cuándo.',
            'icono' => 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z',
        ],
    ];
    $check = 'M4.5 12.75l6 6 9-13.5';
    $errorVerificacion = $errors->verificacion->first('codigo');
    $errorArchivo = $errors->verificacionArchivo->first('archivo');
    $erroresContacto = $errors->contacto;
    $inputClass = 'block w-full rounded-lg border-stone-300 bg-white py-2.5 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900';
    $inputError = 'border-red-400 focus:border-red-500 focus:ring-red-200';
    $labelClass = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700';
    $incluyeBase = ['Requerimientos con firma digital y PDF', 'Pipeline de candidatos internos', 'Contrataciones y actas con QR', 'Dashboard, roles y auditoría'];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Gestión de requerimientos de personal y reclutamiento con firma digital y agentes de IA.">

        <title>{{ config('app.name') }} · Gestión de personal</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white font-sans text-stone-900 antialiased" x-data="{ planElegido: @js((string) old('fk_plan', '')) }">
        <x-notification />

        {{-- Top bar --}}
        <header class="sticky top-0 z-30 border-b border-stone-200/80 bg-white/90 backdrop-blur" x-data="{ menu: false }">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <x-marca :href="url('/')" />

                <nav class="hidden items-center gap-6 text-sm font-medium text-stone-600 md:flex" aria-label="Secciones">
                    <a href="#funciones" class="transition hover:text-stone-900">Funciones</a>
                    <a href="#planes" class="transition hover:text-stone-900">Planes</a>
                    <a href="#verificar" class="transition hover:text-stone-900">Verificar documento</a>
                    <a href="#contacto" class="transition hover:text-stone-900">Contáctanos</a>
                </nav>

                <div class="flex items-center gap-3" data-acciones-acceso>
                    @auth
                        <x-button variant="primary" size="sm" :href="route('dashboard')">Ir al panel</x-button>
                    @else
                        @if ($demoHabilitada)
                            <form method="POST" action="{{ route('demo.ingresar') }}">
                                @csrf
                                <x-button type="submit" variant="primary" size="sm">Probar aplicación</x-button>
                            </form>
                        @else
                            <x-button variant="primary" size="sm" href="#contacto">Contáctanos</x-button>
                        @endif
                    @endauth
                </div>
            </div>
        </header>

        <main>
            {{-- Hero --}}
            <section class="relative overflow-hidden border-b border-stone-200 bg-[#FAF7F2]">
                <div class="pointer-events-none absolute -right-32 -top-32 h-96 w-96 rounded-full bg-amber-900/5"></div>
                <div class="mx-auto grid max-w-6xl grid-cols-1 items-center gap-12 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:py-24">
                    <div>
                        <p class="inline-flex items-center gap-2 rounded-full border border-amber-300 bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">
                            Reclutamiento con IA y firma digital
                        </p>
                        <h1 class="mt-5 text-4xl font-semibold leading-tight tracking-tight text-stone-900 sm:text-5xl">
                            Del requerimiento a la contratación, en un solo lugar.
                        </h1>
                        <p class="mt-5 max-w-xl text-lg text-stone-600">
                            Solicita personal, aprueba con firma digital, encuentra candidatos con ayuda de agentes de IA y emite el acta de contratación verificable.
                        </p>

                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            @auth
                                <x-button variant="primary" :href="route('dashboard')" class="px-6 py-3">Ir al panel</x-button>
                            @else
                                @if ($demoHabilitada)
                                    <form method="POST" action="{{ route('demo.ingresar') }}" data-probar-demo>
                                        @csrf
                                        <x-button type="submit" variant="primary" class="px-6 py-3">Probar aplicación</x-button>
                                    </form>
                                @endif
                                <x-button :variant="$demoHabilitada ? 'secondary' : 'primary'" href="#contacto" class="px-6 py-3">Contáctanos</x-button>
                            @endauth
                        </div>
                        @if ($demoHabilitada)
                            @guest
                                <p class="mt-3 text-xs text-stone-500">La demo usa datos de ejemplo y un número limitado de usos de los agentes de IA. No necesitas registrarte.</p>
                            @endguest
                        @endif
                    </div>

                    {{-- Illustrative preview of a requirement in the pipeline --}}
                    <div class="relative" aria-hidden="true">
                        <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-xl shadow-stone-900/5">
                            <div class="flex items-start justify-between gap-3 border-b border-stone-100 pb-4">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-amber-900">Tecnología · Remoto</p>
                                    <p class="mt-1 text-lg font-semibold text-stone-900">Desarrollador Backend</p>
                                </div>
                                <x-badge variant="success">Firmado</x-badge>
                            </div>

                            <ul class="mt-4 space-y-3">
                                @foreach ([['Ana Torres', 'Interno', 92, 'success'], ['Luis Ramos', 'CV', 75, 'success'], ['Carla Vega', 'LinkedIn', 58, 'info']] as [$nombre, $origen, $porcentaje, $variante])
                                    <li class="flex items-center justify-between gap-3 rounded-lg border border-stone-100 px-3 py-2.5">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-amber-100 text-xs font-semibold text-amber-900">{{ mb_substr($nombre, 0, 1) }}</span>
                                            <div>
                                                <p class="text-sm font-medium text-stone-900">{{ $nombre }}</p>
                                                <p class="text-xs text-stone-500">{{ $origen }}</p>
                                            </div>
                                        </div>
                                        <x-badge :variant="$variante">{{ $porcentaje }}%</x-badge>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="mt-4 flex items-center justify-between rounded-lg bg-[#FAF7F2] px-3 py-2.5 text-xs">
                                <span class="font-medium text-stone-700">1 de 2 vacantes cubiertas</span>
                                <span class="text-stone-500">Acta lista al completar</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Features --}}
            <section id="funciones" class="scroll-mt-20 border-b border-stone-200 bg-white">
                <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-20">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Funciones principales</p>
                        <h2 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Todo el proceso de selección, ordenado y verificable</h2>
                    </div>

                    <div class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($funciones as $funcion)
                            <article class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm transition hover:border-amber-300 hover:shadow-md">
                                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-100 text-amber-900">
                                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $funcion['icono'] }}" />
                                    </svg>
                                </span>
                                <h3 class="mt-4 text-base font-semibold text-stone-900">{{ $funcion['titulo'] }}</h3>
                                <p class="mt-2 text-sm leading-relaxed text-stone-600">{{ $funcion['texto'] }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Public verification --}}
            <section id="verificar" class="scroll-mt-20 border-b border-stone-200 bg-[#FAF7F2]">
                <div class="mx-auto grid max-w-6xl grid-cols-1 items-center gap-10 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:py-20">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Verificar un documento</p>
                        <h2 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">¿Recibiste un requerimiento, un acta o un comprobante?</h2>
                        <p class="mt-3 text-stone-600">
                            Cada documento emitido tiene un código único de 64 caracteres impreso junto a su QR. Pégalo aquí para comprobar que es auténtico, o sube el PDF para confirmar que el archivo no fue modificado. No necesitas una cuenta.
                        </p>
                    </div>

                    <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm">
                        <form method="GET" action="{{ route('inicio.verificar') }}" data-verificar-documento>
                            <label for="codigo" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">Código del documento</label>
                            <input
                                id="codigo"
                                name="codigo"
                                type="text"
                                required
                                maxlength="64"
                                autocomplete="off"
                                spellcheck="false"
                                value="{{ old('codigo') }}"
                                placeholder="Ej. 3f9a…c21b"
                                @class([
                                    'block w-full rounded-lg border-stone-300 bg-white py-2.5 px-3 font-mono text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900',
                                    'border-red-400 focus:border-red-500 focus:ring-red-200' => $errorVerificacion,
                                ])
                            >
                            @if ($errorVerificacion)
                                <p class="mt-2 text-xs text-red-600" role="alert">{{ $errorVerificacion }}</p>
                            @endif
                            <x-button type="submit" variant="primary" class="mt-4 w-full justify-center">Verificar documento</x-button>
                            <p class="mt-3 text-center text-xs text-stone-500">También puedes escanear el código QR del documento con tu celular.</p>
                        </form>

                        <div class="my-5 flex items-center gap-3 text-xs font-medium uppercase tracking-wider text-stone-400" aria-hidden="true">
                            <span class="h-px flex-1 bg-stone-200"></span>
                            o sube el PDF
                            <span class="h-px flex-1 bg-stone-200"></span>
                        </div>

                        <form method="POST" action="{{ route('inicio.verificarArchivo') }}" enctype="multipart/form-data" data-verificar-archivo>
                            @csrf
                            <label for="archivo" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">Archivo PDF</label>
                            <input
                                id="archivo"
                                name="archivo"
                                type="file"
                                required
                                accept="application/pdf,.pdf"
                                @class([
                                    'block w-full rounded-lg border border-stone-300 bg-white text-sm text-stone-700 shadow-sm file:mr-3 file:border-0 file:bg-stone-100 file:px-3 file:py-2.5 file:text-sm file:font-medium file:text-stone-800 hover:file:bg-stone-200',
                                    'border-red-400' => $errorArchivo,
                                ])
                            >
                            @if ($errorArchivo)
                                <p class="mt-2 text-xs text-red-600" role="alert">{{ $errorArchivo }}</p>
                            @endif
                            <x-button type="submit" variant="secondary" class="mt-4 w-full justify-center">Verificar archivo</x-button>
                            <p class="mt-3 text-center text-xs text-stone-500">Se compara su huella SHA-256 con la del original. El archivo no se guarda.</p>
                        </form>
                    </div>
                </div>
            </section>

            {{-- Plans --}}
            <section id="planes" class="scroll-mt-20 border-b border-stone-200 bg-white">
                <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:py-20">
                    <div class="mx-auto max-w-2xl text-center">
                        <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Planes y precios</p>
                        <h2 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Elige el plan que se ajusta a tu empresa</h2>
                        <p class="mt-3 text-stone-600">Implementamos el sistema para tu organización y el plan se aplica a todos sus usuarios. Precios en soles, IGV incluido.</p>
                    </div>

                    <div class="mx-auto mt-10 grid max-w-4xl grid-cols-1 gap-6 md:grid-cols-2">
                        @foreach ($niveles as $nivel => ['mensual' => $mensual, 'anual' => $anual])
                            @php
                                $destacado = $mensual->esSuperior();
                                $ahorro = $anual?->ahorroFrente($mensual);
                            @endphp
                            <article @class([
                                'flex flex-col rounded-2xl border bg-white p-6 shadow-sm',
                                'border-amber-900 ring-1 ring-amber-900' => $destacado,
                                'border-stone-200' => ! $destacado,
                            ]) data-plan="{{ $nivel }}">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <h3 class="text-lg font-semibold text-stone-900">Plan {{ $nivel }}</h3>
                                        <p class="mt-1 text-sm text-stone-500">
                                            {{ $destacado ? 'Todo el sistema más los agentes de IA.' : 'Todo el flujo de reclutamiento, sin agentes de IA.' }}
                                        </p>
                                    </div>
                                    @if ($destacado)
                                        <x-badge variant="pending">Recomendado</x-badge>
                                    @endif
                                </div>

                                <p class="mt-5 flex items-baseline gap-1.5">
                                    <span class="text-3xl font-semibold tracking-tight text-stone-900">{{ $mensual->precioFormateado() }}</span>
                                    <span class="text-sm text-stone-500">{{ $mensual->periodoEtiqueta() }}</span>
                                </p>
                                @if ($anual)
                                    <p class="mt-1 text-xs text-stone-500">
                                        o {{ $anual->precioFormateado() }} {{ $anual->periodoEtiqueta() }}
                                        @if ($ahorro)
                                            · <span class="font-semibold text-emerald-700">ahorra {{ $ahorro }}%</span>
                                        @endif
                                    </p>
                                @endif

                                <ul class="mt-6 flex-1 space-y-2.5 text-sm">
                                    @foreach ($incluyeBase as $incluye)
                                        <li class="flex items-start gap-2.5 text-stone-700">
                                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $check }}" /></svg>
                                            {{ $incluye }}
                                        </li>
                                    @endforeach
                                    <li @class(['flex items-start gap-2.5', 'text-stone-700' => $destacado, 'text-stone-400 line-through' => ! $destacado])>
                                        <svg @class(['mt-0.5 h-4 w-4 shrink-0', 'text-emerald-700' => $destacado, 'text-stone-300' => ! $destacado]) fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $check }}" /></svg>
                                        Agentes de IA (asistente, CV y LinkedIn)
                                    </li>
                                </ul>

                                <x-button
                                    :variant="$destacado ? 'primary' : 'secondary'"
                                    href="#contacto"
                                    x-on:click="planElegido = '{{ $mensual->id }}'"
                                    class="mt-6 w-full justify-center"
                                >
                                    Solicitar plan {{ $nivel }}
                                </x-button>
                            </article>
                        @endforeach
                    </div>

                    @if ($demoHabilitada)
                        @guest
                            <p class="mt-8 text-center text-sm text-stone-600">
                                ¿Quieres verlo antes de decidir?
                                <button type="submit" form="form-demo-planes" class="font-semibold text-amber-900 underline underline-offset-2 hover:text-amber-950">Prueba la aplicación</button>
                                con datos de ejemplo.
                            </p>
                            <form id="form-demo-planes" method="POST" action="{{ route('demo.ingresar') }}" class="hidden">@csrf</form>
                        @endguest
                    @endif
                </div>
            </section>

            {{-- Contact --}}
            <section id="contacto" class="scroll-mt-20 bg-[#FAF7F2]">
                <div class="mx-auto grid max-w-6xl grid-cols-1 gap-10 px-4 py-16 sm:px-6 lg:grid-cols-5 lg:py-20">
                    <div class="lg:col-span-2">
                        <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Contáctanos</p>
                        <h2 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Llevemos {{ config('app.name') }} a tu empresa</h2>
                        <p class="mt-3 text-stone-600">
                            Cuéntanos sobre tu organización. Te ayudamos a elegir el plan, implementamos el sistema con tu base de datos (o con la nuestra si no tienes una) y creamos las cuentas de tu equipo.
                        </p>
                        <ul class="mt-6 space-y-3 text-sm text-stone-700">
                            @foreach (['Te respondemos en menos de 24 horas hábiles.', 'Implementación y capacitación para tu equipo.', 'Pagos con Yape, Plin o tarjeta y comprobante electrónico.'] as $punto)
                                <li class="flex items-start gap-2.5">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $check }}" /></svg>
                                    {{ $punto }}
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <form method="POST" action="{{ route('contacto.store') }}" class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm lg:col-span-3" data-formulario-contacto novalidate>
                        @csrf

                        {{-- Honeypot: hidden from people, bots fill it. --}}
                        <div class="hidden" aria-hidden="true">
                            <label for="sitio_web">Sitio web</label>
                            <input id="sitio_web" name="sitio_web" type="text" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            @foreach ([
                                ['nombres', 'Tu nombre', 'text', 'name', 'Ej. Ana Pérez'],
                                ['empresa', 'Empresa', 'text', 'organization', 'Ej. Comercial Andina S.A.C.'],
                                ['correo', 'Correo', 'email', 'email', 'nombre@empresa.pe'],
                                ['celular', 'Celular (opcional)', 'tel', 'tel', '987654321'],
                            ] as [$campo, $etiqueta, $tipo, $autocompletar, $ejemplo])
                                <div>
                                    <label for="contacto_{{ $campo }}" class="{{ $labelClass }}">{{ $etiqueta }}</label>
                                    <input
                                        id="contacto_{{ $campo }}"
                                        name="{{ $campo }}"
                                        type="{{ $tipo }}"
                                        autocomplete="{{ $autocompletar }}"
                                        value="{{ old($campo) }}"
                                        placeholder="{{ $ejemplo }}"
                                        @if ($campo !== 'celular') required @endif
                                        @class([$inputClass, $inputError => $erroresContacto->has($campo)])
                                    >
                                    @if ($erroresContacto->has($campo))
                                        <p class="mt-1 text-xs text-red-600" role="alert">{{ $erroresContacto->first($campo) }}</p>
                                    @endif
                                </div>
                            @endforeach

                            <div class="sm:col-span-2">
                                <label for="contacto_fk_plan" class="{{ $labelClass }}">Plan de interés</label>
                                <select id="contacto_fk_plan" name="fk_plan" x-model="planElegido" @class([$inputClass.' pr-9', $inputError => $erroresContacto->has('fk_plan')])>
                                    <option value="">Aún no lo sé</option>
                                    @foreach ($planes as $plan)
                                        <option value="{{ $plan->id }}" @selected((string) old('fk_plan') === (string) $plan->id)>
                                            {{ $plan->nombre_plan }} · {{ $plan->precioFormateado() }} {{ $plan->periodoEtiqueta() }}
                                        </option>
                                    @endforeach
                                </select>
                                @if ($erroresContacto->has('fk_plan'))
                                    <p class="mt-1 text-xs text-red-600" role="alert">{{ $erroresContacto->first('fk_plan') }}</p>
                                @endif
                            </div>

                            <div class="sm:col-span-2">
                                <label for="contacto_mensaje" class="{{ $labelClass }}">¿Qué necesitas?</label>
                                <textarea
                                    id="contacto_mensaje"
                                    name="mensaje"
                                    rows="4"
                                    required
                                    maxlength="2000"
                                    placeholder="Ej. Somos 40 colaboradores y queremos ordenar nuestros procesos de selección."
                                    @class([$inputClass, $inputError => $erroresContacto->has('mensaje')])
                                >{{ old('mensaje') }}</textarea>
                                @if ($erroresContacto->has('mensaje'))
                                    <p class="mt-1 text-xs text-red-600" role="alert">{{ $erroresContacto->first('mensaje') }}</p>
                                @endif
                            </div>

                            <div class="sm:col-span-2">
                                <label class="flex items-start gap-2.5 text-sm text-stone-600">
                                    <input type="checkbox" name="politica_privacidad" value="1" @checked(old('politica_privacidad')) class="mt-0.5 rounded border-stone-300 text-amber-900 focus:ring-amber-900">
                                    <span>Acepto la <a href="{{ route('politicas.privacidad') }}" class="font-medium text-stone-900 underline underline-offset-2 hover:text-amber-900">Política de Privacidad</a> y el tratamiento de mis datos para ser contactado.</span>
                                </label>
                                @if ($erroresContacto->has('politica_privacidad'))
                                    <p class="mt-1 text-xs text-red-600" role="alert">{{ $erroresContacto->first('politica_privacidad') }}</p>
                                @endif
                            </div>
                        </div>

                        <x-button type="submit" variant="primary" class="mt-6 w-full justify-center">Enviar solicitud</x-button>
                    </form>
                </div>
            </section>
        </main>

        <footer class="border-t border-stone-200 bg-[#F5F0EA]">
            <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-4 py-8 text-sm text-stone-600 sm:flex-row sm:px-6">
                <x-marca tamano="sm" />
                <div class="flex flex-wrap items-center gap-4">
                    <a href="{{ route('politicas.privacidad') }}" class="hover:text-stone-900">Política de privacidad</a>
                    <span class="text-stone-400">&copy; {{ date('Y') }} {{ config('app.name') }}</span>
                </div>
            </div>
        </footer>
    </body>
</html>
