<x-panel-layout title="Visitas al sitio">
    <div class="mb-6">
        <h2 class="text-lg font-semibold text-stone-900">Visitas al sitio</h2>
        <p class="mt-1 text-sm text-stone-500">Visitantes de la página principal (no autenticados).</p>
    </div>

    <!-- Stat cards -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="rounded-xl border border-stone-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Total histórico</p>
            <p class="mt-2 text-3xl font-bold text-stone-900">{{ number_format($totalVisitas) }}</p>
            <p class="mt-1 text-xs text-stone-400">visitas registradas</p>
        </div>

        <div class="rounded-xl border border-stone-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Hoy</p>
            <p class="mt-2 text-3xl font-bold text-stone-900">{{ number_format($visitasHoy) }}</p>
            <p class="mt-1 text-xs text-stone-400">
                {{ $visitantesUnicosHoy }} {{ $visitantesUnicosHoy === 1 ? 'visitante único' : 'visitantes únicos' }}
            </p>
        </div>

        <div class="rounded-xl border border-stone-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Últimos 7 días</p>
            <p class="mt-2 text-3xl font-bold text-stone-900">{{ number_format($visitasSemana) }}</p>
            <p class="mt-1 text-xs text-stone-400">visitas</p>
        </div>

        <div class="rounded-xl border border-stone-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Últimos 30 días</p>
            <p class="mt-2 text-3xl font-bold text-stone-900">{{ number_format($visitasMes) }}</p>
            <p class="mt-1 text-xs text-stone-400">visitas</p>
        </div>

        <div class="rounded-xl border border-stone-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Únicos (30 días)</p>
            <p class="mt-2 text-3xl font-bold text-blue-600">{{ number_format($visitantesUnicosMes) }}</p>
            <p class="mt-1 text-xs text-stone-400">IPs distintas</p>
        </div>
    </div>

    <!-- 30-day chart -->
    <div class="mt-6 rounded-xl border border-stone-200 bg-white p-5">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-stone-700">Últimos 30 días</h3>
            <div class="flex items-center gap-4 text-xs text-stone-500">
                <span class="flex items-center gap-1.5">
                    <span class="inline-block h-3 w-3 rounded-sm bg-stone-300"></span>
                    Total visitas
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="inline-block h-3 w-3 rounded-sm bg-blue-400"></span>
                    Visitantes únicos
                </span>
            </div>
        </div>

        @php
            $maxValor = max(1, $diasConDatos->max('total'));
        @endphp

        <div class="relative flex h-36 items-end gap-px overflow-hidden">
            @foreach ($diasConDatos as $dia)
                @php
                    $pctTotal = $maxValor > 0 ? round($dia['total'] / $maxValor * 100) : 0;
                    $pctUnicos = $maxValor > 0 ? round($dia['unicos'] / $maxValor * 100) : 0;
                    $etiqueta = \Carbon\Carbon::parse($dia['fecha'])->format('d/m');
                @endphp
                <div
                    class="group relative flex flex-1 flex-col-reverse"
                    style="height: 100%"
                    title="{{ $etiqueta }}: {{ $dia['total'] }} visitas, {{ $dia['unicos'] }} únicos"
                >
                    <!-- Total bar -->
                    <div
                        class="w-full rounded-t-sm bg-stone-200 transition-colors group-hover:bg-stone-300"
                        style="height: {{ $pctTotal }}%"
                    ></div>
                    <!-- Unique visitors overlay -->
                    <div
                        class="absolute bottom-0 left-0 right-0 rounded-t-sm bg-blue-400 opacity-75 transition-opacity group-hover:opacity-90"
                        style="height: {{ $pctUnicos }}%"
                    ></div>
                </div>
            @endforeach
        </div>

        <!-- X-axis labels (every 5 days) -->
        <div class="relative mt-1 flex">
            @foreach ($diasConDatos as $index => $dia)
                @if ($index % 5 === 0 || $index === 29)
                    <div
                        class="absolute text-[10px] text-stone-400"
                        style="left: calc({{ ($index / 29) * 100 }}% - 12px)"
                    >
                        {{ \Carbon\Carbon::parse($dia['fecha'])->format('d/m') }}
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</x-panel-layout>
