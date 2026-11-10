{{--
    Options menu of Configuración. Param: $activa (clave of the active option).
    Options that the user cannot use are not listed.
--}}
@php
    $opciones = [
        [
            'clave' => 'empresa',
            'titulo' => 'Datos de la empresa',
            'descripcion' => 'Receptor de facturas y boletas',
            'href' => route('configuracion.index'),
            'visible' => true,
            'icono' => 'M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z',
        ],
        [
            'clave' => 'usuarios',
            'titulo' => 'Usuarios y permisos',
            'descripcion' => 'Roles y acceso de las cuentas',
            'href' => route('configuracion.usuarios.index'),
            'visible' => auth()->user()?->puedeGestionarUsuarios() === true,
            'icono' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
        ],
        [
            'clave' => 'catalogos',
            'titulo' => 'Catálogos',
            'descripcion' => 'Departamentos, modalidades y roles',
            'href' => route('configuracion.catalogos.index'),
            'visible' => auth()->user()?->puedeAdministrarSistema() === true,
            'icono' => 'M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm-.375 5.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z',
        ],
        [
            'clave' => 'integraciones',
            'titulo' => 'Integraciones de IA',
            'descripcion' => 'Webhooks de n8n y tiempos de espera',
            'href' => route('configuracion.integraciones.index'),
            'visible' => auth()->user()?->puedeAdministrarSistema() === true,
            'icono' => 'M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244',
        ],
        [
            'clave' => 'seguridad',
            'titulo' => 'Seguridad y sesiones',
            'descripcion' => 'Sesiones activas y su duración',
            'href' => route('configuracion.seguridad.index'),
            'visible' => auth()->user()?->puedeAdministrarSistema() === true,
            'icono' => 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z',
        ],
        [
            'clave' => 'retencion',
            'titulo' => 'Retención de datos',
            'descripcion' => 'Depurar candidatos no contratados',
            'href' => route('configuracion.retencion.index'),
            'visible' => auth()->user()?->puedeAdministrarSistema() === true,
            'icono' => 'M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m6 4.125l2.25 2.25m0 0l2.25 2.25M12 13.875l2.25-2.25M12 13.875l-2.25 2.25M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z',
        ],
        [
            'clave' => 'auditoria',
            'titulo' => 'Auditoría',
            'descripcion' => 'Quién hizo qué y cuándo',
            'href' => route('configuracion.auditoria.index'),
            'visible' => auth()->user()?->puedeAdministrarSistema() === true,
            'icono' => 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z',
        ],
        [
            'clave' => 'contacto',
            'titulo' => 'Solicitudes de contacto',
            'descripcion' => 'Interesados desde la página principal',
            'href' => route('configuracion.contacto.index'),
            'visible' => auth()->user()?->puedeAdministrarSistema() === true,
            'icono' => 'M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75',
            'pendientes' => auth()->user()?->puedeAdministrarSistema() === true ? \App\Models\SolicitudContacto::query()->pendientes()->count() : 0,
        ],
    ];
@endphp

<nav class="rounded-xl border border-stone-200 bg-[#FAF7F2] p-2" aria-label="Opciones de configuración" data-menu-configuracion>
    <p class="px-3 pb-2 pt-1 text-[11px] font-semibold uppercase tracking-wider text-stone-500">Opciones</p>
    <ul class="space-y-1">
        @foreach ($opciones as $opcion)
            @continue (! $opcion['visible'])
            @php
                $esActiva = $activa === $opcion['clave'];
            @endphp
            <li>
                <a
                    href="{{ $opcion['href'] }}"
                    @if ($esActiva) aria-current="page" @endif
                    @class([
                        'flex items-start gap-3 rounded-lg px-3 py-2.5 transition-colors',
                        'bg-[#E8DFC8] text-stone-900' => $esActiva,
                        'text-stone-700 hover:bg-[#EFE9E1] hover:text-stone-900' => ! $esActiva,
                    ])
                >
                    <svg @class(['mt-0.5 h-5 w-5 shrink-0', 'text-amber-900' => $esActiva, 'text-stone-500' => ! $esActiva]) fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $opcion['icono'] }}" />
                    </svg>
                    <span class="min-w-0">
                        <span @class(['flex items-center gap-2 text-sm', 'font-semibold' => $esActiva, 'font-medium' => ! $esActiva])>
                            {{ $opcion['titulo'] }}
                            @if (($opcion['pendientes'] ?? 0) > 0)
                                <x-badge variant="pending">{{ $opcion['pendientes'] }}</x-badge>
                            @endif
                        </span>
                        <span class="block text-xs text-stone-500">{{ $opcion['descripcion'] }}</span>
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
