@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true,
    'accent' => false,
])

<div {{ $attributes->merge([
    'class' => 'bg-white rounded-2xl border border-slate-200 shadow-sm shadow-red-100/50 overflow-hidden' . ($accent ? ' border-l-4 border-l-[#C8102E]' : ''),
]) }}>
    @if ($title || isset($actions))
        <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                @if ($title)
                    <h2 class="text-base font-bold text-slate-800">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="text-xs text-slate-500 mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    <div class="{{ $padding ? 'p-6' : '' }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100">
            {{ $footer }}
        </div>
    @endisset
</div>
