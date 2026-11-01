@php
    $inputClass = 'block w-full rounded-lg border-stone-300 bg-white py-2 px-3 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900';
    $labelClass = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700';
    $errorCatalogo = $errors->catalogo->first('nombre');
@endphp

<x-configuracion-layout activa="catalogos" titulo="Catálogos">
    <nav class="flex flex-wrap items-center gap-2 rounded-xl border border-stone-200 bg-white p-4 shadow-sm" aria-label="Catálogos">
        @foreach ($definiciones as $clave => $def)
            <a
                href="{{ route('configuracion.catalogos.index', $clave) }}"
                @class([
                    'inline-flex items-center rounded-full px-3.5 py-1.5 text-sm font-medium transition-colors',
                    'bg-amber-900 text-white shadow-sm' => $tipo === $clave,
                    'border border-stone-300 bg-[#EFE9E1] text-stone-900 hover:bg-[#E5DDCF]' => $tipo !== $clave,
                ])
            >
                {{ $def['plural'] }}
            </a>
        @endforeach
    </nav>

    <x-card :title="$definicion['plural']" :description="$definicion['descripcion']">
        <form method="POST" action="{{ route('configuracion.catalogos.store', $tipo) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            @csrf
            <div class="flex-1">
                <label for="nombre-nuevo" class="{{ $labelClass }}">Nuevo {{ $definicion['singular'] }}</label>
                <input
                    id="nombre-nuevo"
                    name="nombre"
                    type="text"
                    maxlength="50"
                    required
                    placeholder="Nombre"
                    value="{{ old('nombre') }}"
                    @class([$inputClass, 'border-red-400 focus:border-red-500 focus:ring-red-200' => $errorCatalogo])
                >
            </div>
            <x-button type="submit" variant="primary" class="shrink-0">Agregar</x-button>
        </form>

        @if ($errorCatalogo)
            <p class="mt-2 text-xs text-red-600" role="alert">{{ $errorCatalogo }}</p>
        @endif
    </x-card>

    @if ($items->isEmpty())
        <x-card>
            <p class="py-6 text-center text-sm text-stone-500">Aún no hay registros en este catálogo.</p>
        </x-card>
    @else
        <x-table :headers="['Nombre', 'Uso', 'Acciones']">
            @foreach ($items as $item)
                @php
                    $nombre = $item->getAttribute($definicion['campo']);
                    $protegido = $catalogos->motivoProtegido($tipo, $item);
                @endphp
                <tr data-catalogo-item="{{ $item->getKey() }}">
                    <td class="px-6 py-4 text-stone-900">
                        {{ $nombre }}
                        @if ($protegido)
                            <span class="ml-2 inline-flex" title="{{ $protegido }}"><x-badge variant="info">Del sistema</x-badge></span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-stone-600">
                        {{ $item->usos > 0 ? 'En uso por '.$item->usos.' '.$definicion['uso'] : 'Sin uso' }}
                    </td>
                    <td class="whitespace-nowrap px-6 py-4">
                        <div class="flex flex-nowrap items-center gap-2">
                            @if ($protegido)
                                <x-button variant="secondary" size="sm" disabled :title="$protegido">Renombrar</x-button>
                            @else
                                <x-confirm-modal
                                    :title="'Renombrar '.$definicion['singular']"
                                    :description="'Escribe el nuevo nombre de «'.$nombre.'». Se actualizará en todos los registros que lo usan.'"
                                    confirm-label="Guardar"
                                    variant="primary"
                                    trigger-variant="secondary"
                                    :action="route('configuracion.catalogos.update', [$tipo, $item->getKey()])"
                                    method="PATCH"
                                    trigger-size="sm"
                                >
                                    <x-slot name="body">
                                        <div>
                                            <label for="nombre-{{ $item->getKey() }}" class="{{ $labelClass }}">Nombre</label>
                                            <input id="nombre-{{ $item->getKey() }}" name="nombre" type="text" maxlength="50" required value="{{ $nombre }}" x-ref="passwordInput" class="{{ $inputClass }}">
                                        </div>
                                    </x-slot>

                                    Renombrar
                                </x-confirm-modal>
                            @endif

                            @if ($protegido || $item->usos > 0)
                                <x-button variant="secondary" size="sm" disabled :title="$protegido ?? 'En uso: no se puede eliminar'">Eliminar</x-button>
                            @else
                                <x-confirm-modal
                                    :title="'Eliminar '.$definicion['singular']"
                                    :description="'¿Eliminar «'.$nombre.'»? No está en uso, así que no afecta a ningún registro.'"
                                    confirm-label="Eliminar"
                                    variant="danger"
                                    :action="route('configuracion.catalogos.destroy', [$tipo, $item->getKey()])"
                                    method="DELETE"
                                    trigger-size="sm"
                                >
                                    Eliminar
                                </x-confirm-modal>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif
</x-configuracion-layout>
