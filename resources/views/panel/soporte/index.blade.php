<x-panel-layout title="Buzón de soporte">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-stone-500">
            Tickets enviados por las empresas que usan el sistema. Atendelos y márcalos como resueltos.
        </p>

        <div class="inline-flex shrink-0 rounded-lg border border-stone-200 bg-white p-1 text-sm font-medium" role="group" aria-label="Estado de los tickets">
            <a
                href="{{ route('panel.soporte.index') }}"
                @class(['rounded-md px-3 py-1.5 transition', 'bg-stone-900 text-white' => $filtro === 'pendientes', 'text-stone-600 hover:text-stone-900' => $filtro !== 'pendientes'])
            >
                Pendientes ({{ $pendientes }})
            </a>
            <a
                href="{{ route('panel.soporte.index', ['estado' => 'atendidas']) }}"
                @class(['rounded-md px-3 py-1.5 transition', 'bg-stone-900 text-white' => $filtro === 'atendidas', 'text-stone-600 hover:text-stone-900' => $filtro !== 'atendidas'])
            >
                Atendidos
            </a>
        </div>
    </div>

    @if ($solicitudes->isEmpty())
        <x-card>
            <p class="py-6 text-center text-sm text-stone-500">
                {{ $filtro === 'pendientes' ? 'No hay tickets pendientes.' : 'Aún no hay tickets atendidos.' }}
            </p>
        </x-card>
    @else
        <x-table :headers="['Fecha', 'Empresa / Usuario', 'Tipo', 'Asunto', '']">
            @foreach ($solicitudes as $solicitud)
                <tr>
                    <td class="whitespace-nowrap px-6 py-4 align-top text-stone-900">
                        {{ $solicitud->created_at?->format('d/m/Y') }}
                        <span class="block text-xs text-stone-500">{{ $solicitud->created_at?->format('H:i') }}</span>
                    </td>
                    <td class="px-6 py-4 align-top">
                        <p class="font-medium text-stone-900">{{ $solicitud->user?->name }}</p>
                        <p class="text-xs text-stone-500">{{ $solicitud->user?->email }}</p>
                    </td>
                    <td class="whitespace-nowrap px-6 py-4 align-top">
                        <x-badge variant="pending">{{ $solicitud->tipoEtiqueta() }}</x-badge>
                    </td>
                    <td class="max-w-xs px-6 py-4 align-top">
                        <p class="truncate text-sm font-medium text-stone-900">{{ $solicitud->asunto }}</p>
                        <p class="mt-0.5 line-clamp-2 text-xs text-stone-500">{{ $solicitud->mensaje }}</p>
                    </td>
                    <td class="whitespace-nowrap px-6 py-4 text-right align-top">
                        @if ($solicitud->estaAtendido())
                            <span class="text-xs text-stone-500">Atendido el {{ $solicitud->atendido_at?->format('d/m/Y') }}</span>
                        @else
                            <form method="POST" action="{{ route('panel.soporte.atendido', $solicitud) }}">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" variant="secondary" size="sm">Marcar atendido</x-button>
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
</x-panel-layout>
