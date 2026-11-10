<x-configuracion-layout activa="contacto" titulo="Solicitudes de contacto">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-stone-500">
            Empresas interesadas que escribieron desde la página principal. Responde por correo o celular y márcalas como atendidas.
        </p>

        <div class="inline-flex shrink-0 rounded-lg border border-stone-200 bg-white p-1 text-sm font-medium" role="group" aria-label="Estado de las solicitudes">
            <a
                href="{{ route('configuracion.contacto.index') }}"
                @class(['rounded-md px-3 py-1.5 transition', 'bg-amber-900 text-white' => $filtro === 'pendientes', 'text-stone-600 hover:text-stone-900' => $filtro !== 'pendientes'])
            >
                Pendientes ({{ $pendientes }})
            </a>
            <a
                href="{{ route('configuracion.contacto.index', ['estado' => 'atendidas']) }}"
                @class(['rounded-md px-3 py-1.5 transition', 'bg-amber-900 text-white' => $filtro === 'atendidas', 'text-stone-600 hover:text-stone-900' => $filtro !== 'atendidas'])
            >
                Atendidas
            </a>
        </div>
    </div>

    @if ($solicitudes->isEmpty())
        <x-card>
            <p class="py-6 text-center text-sm text-stone-500">
                {{ $filtro === 'pendientes' ? 'No hay solicitudes pendientes.' : 'Aún no hay solicitudes atendidas.' }}
            </p>
        </x-card>
    @else
        <x-table :headers="['Fecha', 'Contacto', 'Plan de interés', 'Mensaje', '']">
            @foreach ($solicitudes as $solicitud)
                <tr data-solicitud-contacto="{{ $solicitud->id }}">
                    <td class="whitespace-nowrap px-6 py-4 align-top text-stone-900">
                        {{ $solicitud->created_at?->format('d/m/Y') }}
                        <span class="block text-xs text-stone-500">{{ $solicitud->created_at?->format('H:i') }}</span>
                    </td>
                    <td class="px-6 py-4 align-top">
                        <p class="font-medium text-stone-900">{{ $solicitud->empresa }}</p>
                        <p class="text-stone-700">{{ $solicitud->nombres }}</p>
                        <a href="mailto:{{ $solicitud->correo }}" class="block text-xs text-amber-900 hover:underline">{{ $solicitud->correo }}</a>
                        @if ($solicitud->celular)
                            <span class="block text-xs text-stone-500">{{ $solicitud->celular }}</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-6 py-4 align-top">
                        @if ($solicitud->plan)
                            <x-badge :variant="$solicitud->plan->esSuperior() ? 'success' : 'pending'">{{ $solicitud->plan->nombre_plan }}</x-badge>
                        @else
                            <span class="text-xs text-stone-500">Sin definir</span>
                        @endif
                    </td>
                    <td class="max-w-md px-6 py-4 align-top text-stone-700">
                        <p class="whitespace-pre-line break-words">{{ $solicitud->mensaje }}</p>
                    </td>
                    <td class="whitespace-nowrap px-6 py-4 text-right align-top">
                        @if ($solicitud->atendido)
                            <span class="text-xs text-stone-500">Atendida el {{ $solicitud->atendido_at?->format('d/m/Y') }}</span>
                        @else
                            <form method="POST" action="{{ route('configuracion.contacto.atendido', $solicitud) }}">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" variant="secondary" size="sm">Marcar atendida</x-button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>

        @if ($solicitudes->hasPages())
            <div>{{ $solicitudes->links() }}</div>
        @endif
    @endif
</x-configuracion-layout>
