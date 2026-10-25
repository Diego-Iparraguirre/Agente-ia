@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-xs font-semibold uppercase tracking-wider text-stone-700 mb-1']) }}>
    {{ $value ?? $slot }}
</label>
