@php
    $filtroLabel = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700';
    $filtroInput = 'block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 shadow-sm focus:border-amber-900 focus:ring-amber-900';
    $variantes = [
        'acceso' => 'danger',
        'requerimiento' => 'success',
        'postulacion' => 'info',
        'plan' => 'pending',
        'usuario' => 'pending',
        'configuracion' => 'danger',
        'datos' => 'danger',
    ];
@endphp

<x-configuracion-layout activa="auditoria" titulo="Auditoría">
    <form
        method="GET"
        action="{{ route('configuracion.auditoria.index') }}"
        class="space-y-4 rounded-xl border border-stone-200 bg-white p-4 shadow-sm"
        role="search"
        x-data="filtrosDinamicos"
        x-on:submit.prevent="actualizar()"
        x-on:change="actualizar()"
    >
        <div class="flex flex-col gap-4 xl:flex-row xl:items-end">
            <x-busqueda class="flex-1" :value="$busqueda" placeholder="Descripción, usuario o correo" />

            <div class="xl:w-48">
                <label for="categoria" class="{{ $filtroLabel }}">Categoría</label>
                <select id="categoria" name="categoria" class="{{ $filtroInput }} pr-9">
                    <option value="">Todas</option>
                    @foreach (\App\Models\Auditoria::CATEGORIAS as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected($categoria === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3 xl:w-72">
                <div>
                    <label for="desde" class="{{ $filtroLabel }}">Desde</label>
                    <input id="desde" name="desde" type="date" value="{{ $desde }}" class="{{ $filtroInput }}">
                </div>
                <div>
                    <label for="hasta" class="{{ $filtroLabel }}">Hasta</label>
                    <input id="hasta" name="hasta" type="date" value="{{ $hasta }}" class="{{ $filtroInput }}">
                </div>
            </div>

            <noscript>
                <x-button type="submit" variant="secondary" size="sm">Filtrar</x-button>
            </noscript>
        </div>

        <div class="flex items-center justify-between gap-3 border-t border-stone-100 pt-4 text-xs text-stone-500" data-dinamico="resumen">
            <span>{{ $registros->total() }} {{ $registros->total() === 1 ? 'registro' : 'registros' }} · el registro no se puede editar ni borrar</span>
            @if ($hayFiltros)
                <x-button variant="secondary" size="sm" :href="route('configuracion.auditoria.index')">Limpiar filtros</x-button>
            @endif
        </div>
    </form>

    <div data-dinamico="resultados" class="space-y-4">
        @if ($registros->isEmpty())
            <x-card>
                <p class="py-6 text-center text-sm text-stone-500">
                    {{ $hayFiltros ? 'No hay registros para los filtros seleccionados.' : 'Aún no hay actividad registrada.' }}
                </p>
            </x-card>
        @else
            <x-table :headers="['Fecha', 'Usuario', 'Categoría', 'Acción', 'IP']">
                @foreach ($registros as $registro)
                    <tr data-auditoria="{{ $registro->accion }}">
                        <td class="whitespace-nowrap px-6 py-4 text-stone-900">
                            {{ $registro->created_at?->format('d/m/Y') }}
                            <span class="block text-xs text-stone-500">{{ $registro->created_at?->format('H:i:s') }}</span>
                        </td>
                        <td class="px-6 py-4">
                            @if ($registro->user)
                                <p class="text-stone-900">{{ $registro->user->nombreVisible() }}</p>
                                <p class="text-xs text-stone-500">{{ $registro->user->email }}</p>
                            @else
                                <p class="text-stone-500">Sistema / sin sesión</p>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <x-badge :variant="$variantes[$registro->categoria()] ?? 'pending'">{{ $registro->categoriaEtiqueta() }}</x-badge>
                        </td>
                        <td class="px-6 py-4 text-stone-900">{{ $registro->descripcion }}</td>
                        <td class="whitespace-nowrap px-6 py-4 font-mono text-xs text-stone-600">{{ $registro->ip ?? '—' }}</td>
                    </tr>
                @endforeach
            </x-table>

            @if ($registros->hasPages())
                <div>{{ $registros->links() }}</div>
            @endif
        @endif
    </div>
</x-configuracion-layout>
