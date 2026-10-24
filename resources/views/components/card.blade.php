@props(['title' => null, 'description' => null, 'padded' => true])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-stone-200 bg-white shadow-sm']) }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-200 px-6 py-4">
            <div class="min-w-0">
                @if ($title)
                    <h3 class="text-base font-semibold text-[#1C1917]">{{ $title }}</h3>
                @endif

                @if ($description)
                    <p class="mt-0.5 text-sm text-[#78716C]">{{ $description }}</p>
                @endif
            </div>

            @isset($actions)
                <div class="flex shrink-0 items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div @class(['p-6' => $padded])>
        {{ $slot }}
    </div>
</div>
