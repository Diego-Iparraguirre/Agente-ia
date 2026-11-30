@php
    $contactosPendientes = \App\Models\SolicitudContacto::query()->pendientes()->count();
    $soportesPendientes = \App\Models\SolicitudSoporte::query()->pendientes()->count();

    $navigation = [
        'Herramientas' => [
            [
                'label' => 'Formularios de contacto',
                'href' => route('panel.contacto.index'),
                'active' => request()->is('panel/contacto*') || request()->is('panel/dashboard'),
                'icon' => 'M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75',
                'badge' => $contactosPendientes,
            ],
            [
                'label' => 'Buzón de soporte',
                'href' => route('panel.soporte.index'),
                'active' => request()->is('panel/soporte*'),
                'icon' => 'M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z',
                'badge' => $soportesPendientes,
            ],
            [
                'label' => 'Visitas al sitio',
                'href' => route('panel.visitas.index'),
                'active' => request()->is('panel/visitas*'),
                'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
            ],
        ],
    ];

    $user = auth()->user();
    $initials = $user
        ? collect(explode(' ', $user->name))->filter()->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode('')
        : 'DT';
@endphp

<aside
    class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-stone-900 transition-transform duration-200 ease-in-out lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
>
    <!-- Logo -->
    <div class="flex h-16 shrink-0 items-center justify-between border-b border-stone-700/80 px-5">
        <x-marca tamano="sm" :claro="true" subtitulo="Panel interno" />

        <button
            type="button"
            @click="sidebarOpen = false"
            class="rounded-lg p-1.5 text-stone-400 transition hover:bg-stone-700 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white lg:hidden"
        >
            <span class="sr-only">Cerrar menú</span>
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 space-y-7 overflow-y-auto px-3 py-6">
        @foreach ($navigation as $group => $items)
            <div>
                <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                    {{ $group }}
                </p>

                <ul class="space-y-1">
                    @foreach ($items as $item)
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                @if ($item['active']) aria-current="page" @endif
                                @class([
                                    'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                    'bg-stone-700 font-semibold text-white' => $item['active'],
                                    'text-stone-300 hover:bg-stone-700/60 hover:text-white' => ! $item['active'],
                                ])
                            >
                                <svg
                                    @class([
                                        'h-5 w-5 shrink-0 transition-colors',
                                        'text-white' => $item['active'],
                                        'text-stone-400 group-hover:text-white' => ! $item['active'],
                                    ])
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke-width="1.6"
                                    stroke="currentColor"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                </svg>

                                <span class="min-w-0 flex-1 truncate">{{ $item['label'] }}</span>

                                @if (($item['badge'] ?? 0) > 0)
                                    <span class="shrink-0 rounded-full bg-amber-500 px-2 py-0.5 text-xs font-semibold text-white">{{ $item['badge'] }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <!-- User footer -->
    <div class="shrink-0 border-t border-stone-700 p-4">
        @auth
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-stone-700 text-xs font-semibold text-white">
                    {{ strtoupper($initials) }}
                </span>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-white">{{ $user->name }}</p>
                    <p class="truncate text-xs text-stone-400">{{ $user->email }}</p>
                </div>

                <form method="POST" action="{{ route('panel.logout') }}">
                    @csrf
                    <button
                        type="submit"
                        title="Cerrar sesión"
                        class="rounded-lg p-1.5 text-stone-400 transition hover:bg-stone-700 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        <span class="sr-only">Cerrar sesión</span>
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                        </svg>
                    </button>
                </form>
            </div>
        @endauth
    </div>
</aside>
