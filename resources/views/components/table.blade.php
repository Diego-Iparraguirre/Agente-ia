@props(['headers' => [], 'flush' => false])

{{-- flush: table embedded in a card or panel, without its own rounded border and shadow. --}}
<div {{ $attributes->merge(['class' => $flush ? 'overflow-hidden bg-white' : 'overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm']) }}>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-left text-sm text-stone-900">
            @if (count($headers))
                <thead class="border-b border-stone-200 bg-[#F9F7F4]">
                    <tr>
                        @foreach ($headers as $header)
                            <th
                                scope="col"
                                class="whitespace-nowrap border-b border-stone-200 px-6 py-3.5 text-xs font-semibold uppercase tracking-wider text-stone-700"
                            >
                                {{ $header }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
            @endif

            <tbody class="[&>tr]:border-b [&>tr]:border-stone-100 [&>tr]:transition-colors [&>tr:hover]:bg-stone-50/60 [&>tr:last-child]:border-b-0 [&_td]:align-middle">
                {{ $slot }}
            </tbody>
        </table>
    </div>
</div>
