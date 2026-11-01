@props([
    'subtitulo' => 'Gestión de personal',
    'tamano' => 'md',
    'claro' => false,
    'href' => null,
])

{{-- Brand mark: square with the initial + application name (config app.name). --}}
@php
    $nombre = config('app.name', 'Dinamite Team');
    $inicial = mb_strtoupper(mb_substr($nombre, 0, 1));
    $cuadro = ['sm' => 'h-9 w-9 text-sm', 'md' => 'h-10 w-10 text-base', 'lg' => 'h-12 w-12 text-lg'][$tamano] ?? 'h-10 w-10 text-base';
    $texto = ['sm' => 'text-sm', 'md' => 'text-base', 'lg' => 'text-lg'][$tamano] ?? 'text-base';
    $etiqueta = $href ? 'a' : 'span';
@endphp

<{{ $etiqueta }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    <span @class([
        'flex shrink-0 items-center justify-center rounded-lg font-semibold',
        $cuadro,
        'bg-amber-900 text-white' => ! $claro,
        'bg-white text-amber-900' => $claro,
    ])>{{ $inicial }}</span>
    <span class="leading-tight">
        <span @class(['block font-semibold', $texto, 'text-stone-900' => ! $claro, 'text-white' => $claro])>{{ $nombre }}</span>
        @if ($subtitulo)
            <span @class(['block text-xs', 'text-stone-500' => ! $claro, 'text-amber-100/80' => $claro])>{{ $subtitulo }}</span>
        @endif
    </span>
</{{ $etiqueta }}>
