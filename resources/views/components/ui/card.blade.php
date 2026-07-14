@props(['header' => null, 'footer' => null])

<div {{ $attributes->merge(['class' => 'w-full bg-slate-100/40 rounded-2xl p-1 border border-slate-200']) }}>
    {{-- Header -------------------------------------------------------------}}
    @if ($header)
        <div class="flex items-center justify-between px-4 py-3">
            {{ $header }}
        </div>
    @endif

    {{-- Body ---------------------------------------------------------------}}
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div {{ $attributes->class('p-4')->only('class') }}>
            {{ $slot }}
        </div>

        {{-- Footer -------------------------------------------------------------}}
        @if ($footer)
            <div class="border-t border-gray-200 px-4 py-3 text-sm text-gray-500">
                {{ $footer }}
            </div>
        @endif
    </div>
</div>
