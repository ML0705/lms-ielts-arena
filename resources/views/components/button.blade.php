@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $variants = [
        'primary'         => 'bg-gradient-to-b from-[#D2153A] to-[#C8102E] hover:from-[#C8102E] hover:to-[#A00D25] text-white border-transparent shadow-red-200 focus:ring-[#C8102E]',
        'secondary'       => 'bg-slate-100 hover:bg-slate-200 text-slate-800 border-slate-300 focus:ring-slate-400',
        'dark'            => 'bg-slate-800 hover:bg-slate-900 text-white border-transparent focus:ring-slate-700',
        'success'         => 'bg-emerald-600 hover:bg-emerald-700 text-white border-transparent focus:ring-emerald-500',
        'warning'         => 'bg-amber-500 hover:bg-amber-600 text-white border-transparent focus:ring-amber-400',
        'danger'          => 'bg-red-600 hover:bg-red-700 text-white border-transparent focus:ring-red-500',
        'outline'         => 'bg-white hover:bg-slate-50 text-slate-700 border-slate-300 focus:ring-slate-400',
        'outline-primary' => 'bg-white hover:bg-red-50 text-[#C8102E] border-[#C8102E] focus:ring-[#C8102E]',
        'outline-warning' => 'bg-white hover:bg-amber-50 text-amber-700 border-amber-400 focus:ring-amber-400',
        'outline-success' => 'bg-white hover:bg-emerald-50 text-emerald-700 border-emerald-400 focus:ring-emerald-400',
        'outline-danger'  => 'bg-white hover:bg-red-50 text-red-600 border-red-300 focus:ring-red-400',
        'link'            => 'bg-transparent hover:underline text-[#C8102E] border-transparent shadow-none focus:ring-[#C8102E]',
    ];

    $sizes = [
        'xs' => 'px-2.5 py-1 text-xs',
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-4 py-2 text-sm',
        'lg' => 'px-5 py-2.5 text-base',
    ];

    $baseClass = 'inline-flex items-center justify-center gap-1.5 font-semibold rounded-lg border shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed whitespace-nowrap';
    $classes = $baseClass . ' ' . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
