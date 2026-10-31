@props([
    'name' => 'q',
    'value' => '',
    'label' => 'Buscar',
    'placeholder' => 'Buscar…',
])

{{-- Search box for `filtrosDinamicos` forms: filters while typing (debounced), no button needed. --}}
<div {{ $attributes->merge(['class' => 'min-w-0']) }}>
    <label for="{{ $name }}" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-stone-700">{{ $label }}</label>
    <div class="relative">
        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
        </svg>
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="search"
            value="{{ $value }}"
            placeholder="{{ $placeholder }}"
            autocomplete="off"
            x-on:input.debounce.350ms="actualizar()"
            x-on:change.stop
            class="block w-full rounded-lg border-stone-300 bg-white py-2 pl-9 pr-9 text-sm text-stone-900 placeholder:text-stone-400 shadow-sm focus:border-amber-900 focus:ring-amber-900"
        >
        <svg x-show="cargando" style="display: none;" class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin text-amber-900" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
        </svg>
    </div>
</div>
