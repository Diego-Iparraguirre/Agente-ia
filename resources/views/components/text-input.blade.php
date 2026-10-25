@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'w-full rounded-lg border-stone-300 text-stone-900 shadow-sm focus:border-amber-900 focus:ring-amber-900 text-sm py-2 px-3']) }}>
