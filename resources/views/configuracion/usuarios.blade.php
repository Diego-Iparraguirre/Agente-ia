@php
    $actual = auth()->user();
    $filtroInput = 'block w-full rounded-lg border-stone-300 bg-white py-2 pl-3 pr-9 text-sm text-stone-900 shadow-sm focus:border-amber-900 focus:ring-amber-900';
    $filtroLabel = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700';
@endphp

<x-admin-layout title="Usuarios y permisos">
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ route('configuracion.index') }}" class="text-stone-500 transition hover:text-stone-900">Configuración</a>
            <span class="text-stone-300">/</span>
            <span class="font-medium text-stone-900">Usuarios y permisos</span>
        </div>
    </x-slot>

    <div class="space-y-6">
        <header>
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Organización</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight text-stone-900">Configuración</h1>
            <p class="mt-2 max-w-2xl text-base text-stone-500">
                Administra los datos de la organización y el acceso de sus usuarios.
            </p>
        </header>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <aside class="lg:col-span-3">
                @include('configuracion.partials.menu', ['activa' => 'usuarios'])
            </aside>

            <div class="min-w-0 space-y-6 lg:col-span-9">
                <form
                    method="GET"
                    action="{{ route('configuracion.usuarios.index') }}"
                    class="space-y-4 rounded-xl border border-stone-200 bg-white p-4 shadow-sm"
                    role="search"
                    x-data="filtrosDinamicos"
                    x-on:submit.prevent="actualizar()"
                    x-on:change="actualizar()"
                >
                    <div class="flex flex-col gap-4 md:flex-row md:items-end">
                        <x-busqueda class="flex-1" :value="$busqueda" placeholder="Nombre o correo" />

                        <div class="md:w-44">
                            <label for="rol" class="{{ $filtroLabel }}">Rol</label>
                            <select id="rol" name="rol" class="{{ $filtroInput }}">
                                <option value="">Todos los roles</option>
                                @foreach (\App\Models\User::ROLES as $valor => $etiqueta)
                                    <option value="{{ $valor }}" @selected($rolSeleccionado === $valor)>{{ $etiqueta }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:w-44">
                            <label for="estado" class="{{ $filtroLabel }}">Acceso</label>
                            <select id="estado" name="estado" class="{{ $filtroInput }}">
                                <option value="">Todos</option>
                                <option value="activo" @selected($estado === 'activo')>Habilitados</option>
                                <option value="inactivo" @selected($estado === 'inactivo')>Deshabilitados</option>
                            </select>
                        </div>

                        <noscript>
                            <x-button type="submit" variant="secondary" size="sm">Filtrar</x-button>
                        </noscript>
                    </div>

                    <div class="flex items-center justify-between gap-3 border-t border-stone-100 pt-4 text-xs text-stone-500" data-dinamico="resumen">
                        <span>{{ $usuarios->total() }} {{ $usuarios->total() === 1 ? 'usuario' : 'usuarios' }}</span>
                        @if ($hayFiltros)
                            <x-button variant="secondary" size="sm" :href="route('configuracion.usuarios.index')">Limpiar filtros</x-button>
                        @endif
                    </div>
                </form>

                <div data-dinamico="resultados" class="space-y-4">
                    @if ($usuarios->isEmpty())
                        <x-card>
                            <p class="py-6 text-center text-sm text-stone-500">No hay usuarios que coincidan con los filtros.</p>
                        </x-card>
                    @else
                        <x-table :headers="['Usuario', 'Rol', 'Acceso', 'Registro', 'Último acceso', 'Acciones']">
                            @foreach ($usuarios as $usuario)
                                @php
                                    $esYo = $usuario->is($actual);
                                    $nombre = $usuario->nombreVisible();
                                    $ultimoAcceso = $usuario->ultimo_acceso ? \Illuminate\Support\Carbon::createFromTimestamp($usuario->ultimo_acceso) : null;
                                @endphp

                                <tr @class(['opacity-70' => ! $usuario->estaActivo()]) data-usuario="{{ $usuario->id }}">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-semibold text-amber-900">
                                                {{ $nombre === 'Desconocido' ? '?' : mb_strtoupper(collect(explode(' ', $nombre))->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('')) }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate font-medium text-stone-900">
                                                    {{ $nombre }}
                                                    @if ($esYo)
                                                        <span class="ml-1 text-xs font-normal text-stone-500">(tú)</span>
                                                    @endif
                                                </p>
                                                <p class="truncate text-xs text-stone-500">{{ $usuario->email }}</p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-6 py-4">
                                        <x-badge :variant="$usuario->esAdmin() ? 'info' : 'pending'">{{ $usuario->rolEtiqueta() }}</x-badge>
                                    </td>

                                    <td class="px-6 py-4">
                                        <x-badge :variant="$usuario->estaActivo() ? 'success' : 'danger'">{{ $usuario->estaActivo() ? 'Habilitado' : 'Deshabilitado' }}</x-badge>
                                        <p class="mt-1 text-[11px] text-stone-500">{{ $usuario->email_verified_at ? 'Correo verificado' : 'Correo sin verificar' }}</p>
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4 text-stone-900">{{ $usuario->created_at?->format('d/m/Y') ?? '—' }}</td>

                                    <td class="whitespace-nowrap px-6 py-4 text-stone-900">
                                        {{ $ultimoAcceso ? $ultimoAcceso->format('d/m/Y H:i') : 'Sin sesiones' }}
                                    </td>

                                    <td class="whitespace-nowrap px-6 py-4">
                                        @if ($esYo)
                                            <span class="text-xs text-stone-500">Tu propia cuenta</span>
                                        @else
                                            <div class="flex flex-nowrap items-center gap-2">
                                                <x-confirm-modal
                                                    title="Cambiar rol"
                                                    :description="'Selecciona el rol de '.$nombre.'. Los permisos cambian en su siguiente acción.'"
                                                    confirm-label="Guardar rol"
                                                    variant="primary"
                                                    trigger-variant="secondary"
                                                    :action="route('configuracion.usuarios.rol', $usuario)"
                                                    method="PATCH"
                                                    trigger-size="sm"
                                                >
                                                    <x-slot name="body">
                                                        <div>
                                                            <label for="rol-{{ $usuario->id }}" class="{{ $filtroLabel }}">Rol</label>
                                                            <select id="rol-{{ $usuario->id }}" name="rol" class="{{ $filtroInput }}">
                                                                @foreach (\App\Models\User::ROLES as $valor => $etiqueta)
                                                                    <option value="{{ $valor }}" @selected($usuario->rol === $valor)>{{ $etiqueta }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </x-slot>

                                                    Cambiar rol
                                                </x-confirm-modal>

                                                <x-confirm-modal
                                                    :title="$usuario->estaActivo() ? 'Deshabilitar acceso' : 'Habilitar acceso'"
                                                    :description="$usuario->estaActivo()
                                                        ? $nombre.' no podrá iniciar sesión y sus sesiones abiertas se cerrarán. El registro se conserva.'
                                                        : $nombre.' podrá volver a iniciar sesión con su contraseña actual.'"
                                                    :confirm-label="$usuario->estaActivo() ? 'Deshabilitar' : 'Habilitar'"
                                                    :variant="$usuario->estaActivo() ? 'danger' : 'success'"
                                                    :action="route('configuracion.usuarios.estado', $usuario)"
                                                    method="PATCH"
                                                    trigger-size="sm"
                                                >
                                                    {{ $usuario->estaActivo() ? 'Deshabilitar' : 'Habilitar' }}
                                                </x-confirm-modal>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </x-table>

                        @if ($usuarios->hasPages())
                            <div>{{ $usuarios->links() }}</div>
                        @endif
                    @endif
                </div>

                <x-card title="Permisos por rol" description="Lo que puede hacer cada rol en el sistema. Para cambiar los permisos de un usuario, cambia su rol.">
                    <div class="-mx-6 -mb-6 overflow-x-auto">
                        <table class="w-full border-collapse text-left text-sm" data-matriz-permisos>
                            <thead class="border-y border-stone-200 bg-[#F9F7F4]">
                                <tr>
                                    <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-stone-700">Permiso</th>
                                    @foreach (\App\Models\User::ROLES as $etiqueta)
                                        <th class="px-6 py-3 text-center text-xs font-semibold uppercase tracking-wider text-stone-700">{{ $etiqueta }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($matriz as $permiso => $roles)
                                    <tr class="border-b border-stone-100 last:border-b-0">
                                        <td class="px-6 py-3 text-stone-900">{{ $permiso }}</td>
                                        @foreach ($roles as $permitido)
                                            <td class="px-6 py-3 text-center">
                                                @if ($permitido)
                                                    <svg class="mx-auto h-4 w-4 text-emerald-700" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-label="Permitido">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                    </svg>
                                                @else
                                                    <span class="text-stone-300" aria-label="No permitido">—</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>
        </div>
    </div>
</x-admin-layout>
