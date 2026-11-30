@php
    $navigation = [
        'Principal' => [
            [
                'label' => 'Dashboard',
                'href' => route('dashboard'),
                'active' => request()->is('dashboard'),
                'icon' => 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25',
            ],
            [
                'label' => 'Requerimientos',
                'href' => url('/requerimientos'),
                'active' => request()->is('requerimientos*'),
                'icon' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
            ],
            [
                'label' => 'Postulaciones',
                'href' => url('/postulaciones'),
                'active' => request()->is('postulaciones*'),
                'icon' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
            ],
            [
                'label' => 'Contrataciones',
                'href' => url('/contrataciones'),
                'active' => request()->is('contrataciones*'),
                'icon' => 'M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z',
                'visible' => auth()->user()?->puedeGestionarPostulaciones() === true,
            ],
            [
                'label' => 'Soporte',
                'href' => route('soporte.create'),
                'active' => request()->is('soporte*'),
                'icon' => 'M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z',
            ],
        ],
        'Administración' => [
            [
                'label' => 'Empleados',
                'href' => url('/empleados'),
                'active' => request()->is('empleados*'),
                'icon' => 'M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 00-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0112 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 01-.673-.38m0 0A2.18 2.18 0 013 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 013.413-.387m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.894m7.5 0a48.667 48.667 0 00-7.5 0M12 12.75h.008v.008H12v-.008z',
            ],
            [
                'label' => 'Planes y pagos',
                'href' => url('/planes'),
                'active' => request()->is('planes*') || request()->is('pagos*'),
                'icon' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z',
            ],
            [
                'label' => 'Configuración',
                'href' => url('/configuracion'),
                'active' => request()->is('configuracion*'),
                'icon' => 'M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
            ],
        ],
    ];

    $user = auth()->user();
    $initials = $user
        ? collect(explode(' ', $user->name))->filter()->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode('')
        : 'AG';
@endphp

<aside
    class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-stone-200 bg-[#F5F0EA] transition-transform duration-200 ease-in-out lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
>
    <!-- Logo -->
    <div class="flex h-16 shrink-0 items-center justify-between border-b border-stone-200/80 px-5">
        <x-marca tamano="sm" :href="route('dashboard')" />

        <button
            type="button"
            @click="sidebarOpen = false"
            class="rounded-lg p-1.5 text-stone-500 transition hover:bg-[#EFE9E1] hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-900 lg:hidden"
        >
            <span class="sr-only">Cerrar menú</span>
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <!-- Navegación -->
    <nav class="flex-1 space-y-7 overflow-y-auto px-3 py-6">
        @foreach ($navigation as $group => $items)
            <div>
                <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-[#78716C]">
                    {{ $group }}
                </p>

                <ul class="space-y-1">
                    @foreach (array_filter($items, fn ($item) => $item['visible'] ?? true) as $item)
                        <li>
                            <a
                                href="{{ $item['href'] }}"
                                @if ($item['active']) aria-current="page" @endif
                                @class([
                                    'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                                    'bg-[#E8DFC8] font-semibold text-stone-900' => $item['active'],
                                    'text-stone-700 hover:bg-[#EFE9E1] hover:text-stone-900' => ! $item['active'],
                                ])
                            >
                                <svg
                                    @class([
                                        'h-5 w-5 shrink-0 transition-colors',
                                        'text-stone-900' => $item['active'],
                                        'text-stone-500 group-hover:text-stone-900' => ! $item['active'],
                                    ])
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke-width="1.6"
                                    stroke="currentColor"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                </svg>

                                <span class="truncate">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <!-- Usuario -->
    <div class="shrink-0 border-t border-stone-200 p-4">
        @auth
            @php
                $servicioPlan = app(\App\Services\Plan\PlanOrganizacion::class);
                $planOrganizacion = $servicioPlan->planActual();
                $suscripcionOrganizacion = $planOrganizacion?->esRecurrente() ? $servicioPlan->suscripcionVigente() : null;
            @endphp

            <a
                href="{{ route('planes.index') }}"
                class="mb-3 flex items-center justify-between gap-2 rounded-lg border border-stone-200 bg-white px-3 py-2 text-xs transition-colors hover:bg-[#EFE9E1]"
                title="Plan de la organización"
            >
                <span class="flex flex-col">
                    <span class="text-stone-500">Plan</span>
                    @if ($suscripcionOrganizacion?->estaPorVencer())
                        <span class="font-medium text-amber-900">
                            Vence en {{ $suscripcionOrganizacion->diasRestantes() }} {{ $suscripcionOrganizacion->diasRestantes() === 1 ? 'día' : 'días' }}
                        </span>
                    @endif
                </span>
                <x-badge :variant="$planOrganizacion === null ? 'danger' : ($planOrganizacion->permiteAgentes() ? 'success' : 'pending')">{{ $planOrganizacion?->nombre_plan ?? 'Sin plan' }}</x-badge>
            </a>

            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-semibold text-amber-900">
                    {{ strtoupper($initials) }}
                </span>

                <a href="{{ route('profile.edit') }}" class="min-w-0 flex-1 rounded-md transition hover:opacity-80" title="Mi perfil">
                    <p class="truncate text-sm font-medium text-[#1C1917]">{{ $user->name }}</p>
                    <p class="truncate text-xs text-[#78716C]">{{ $user->email }}</p>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        title="Cerrar sesión"
                        class="rounded-lg p-1.5 text-stone-500 transition hover:bg-[#EFE9E1] hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-900"
                    >
                        <span class="sr-only">Cerrar sesión</span>
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                        </svg>
                    </button>
                </form>
            </div>
        @else
            <a
                href="{{ route('login') }}"
                class="flex items-center gap-3 rounded-lg bg-white px-3 py-2 text-sm font-medium text-[#1C1917] shadow-sm ring-1 ring-inset ring-stone-200 transition hover:bg-white/80"
            >
                <svg class="h-5 w-5 text-amber-900" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                </svg>
                Iniciar sesión
            </a>
        @endauth
    </div>
</aside>
