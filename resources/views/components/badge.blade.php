@props(['variant' => 'pending'])

@php
    $variants = [
        'pending' => 'border border-amber-300 bg-amber-100 text-amber-900',
        'success' => 'border border-emerald-300 bg-emerald-100 text-emerald-900',
        'info' => 'border border-blue-300 bg-blue-100 text-blue-900',
        'danger' => 'border border-stone-300 bg-stone-100 text-stone-700',
    ];
@endphp

<span {{ $attributes->merge([
    'class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium '
        . ($variants[$variant] ?? $variants['pending']),
]) }}>
    {{ $slot }}
</span>
