{{--
    [M4 - Người 4] Một ô trong "Chi tiết kết quả học tập" của trang Kết quả tổng kết.
    Tham số: $label, $value, $tone ('base' | 'pass' | 'danger' | 'muted'), $icon ('chart' | 'trophy' | 'calendar' | 'clipboard'),
             $deco ('ball' | 'mitten' | 'cane'), $decoColor (màu quả châu), $chip (?string), $note (?string)
--}}
@php
    $tones = [
        'base'   => ['box' => 'bg-[#FFFCF7] border-[#F1E6D6]', 'value' => 'text-slate-800'],
        'pass'   => ['box' => 'bg-[#FFF6F4] border-[#F9C9C9]', 'value' => 'text-[#C8102E]'],
        'danger' => ['box' => 'bg-red-50 border-red-400', 'value' => 'text-red-700'],
        'muted'  => ['box' => 'bg-[#FFFCF7] border-[#F1E6D6]', 'value' => 'text-stone-400'],
    ];
    $t = $tones[$tone ?? 'base'] ?? $tones['base'];
@endphp

<div class="summary-tile relative min-h-[76px] rounded-2xl border py-4 pr-3.5 pl-[54px] transition {{ $t['box'] }}">
    <div class="summary-sway absolute left-2 top-0 w-10 h-[60px]" aria-hidden="true">
        <svg width="40" height="59" viewBox="0 0 56 82">
            @if ($deco === 'mitten')
                <path d="M28 0v14" stroke="#94A3B8" stroke-width="1.5"/>
                <path d="M16 26 C16 14 38 14 38 26 L40 38 C46 34 53 40 49 48 L43 58 C40 66 33 68 27 68 C19 68 14 62 14 56 Z" fill="#C8102E"/>
                <path d="M18 24 C22 18 32 18 34 22" stroke="#fff" stroke-opacity=".4" stroke-width="3" fill="none" stroke-linecap="round"/>
                <rect x="11" y="62" width="32" height="13" rx="6.5" fill="#fff" stroke="#FECACA"/>
            @elseif ($deco === 'cane')
                <path d="M28 0v10" stroke="#94A3B8" stroke-width="1.5"/>
                <path d="M22 76 V30 a10 10 0 0 1 20 0 v6" stroke="#fff" stroke-width="10" fill="none" stroke-linecap="round"/>
                <path d="M22 76 V30 a10 10 0 0 1 20 0 v6" stroke="#C8102E" stroke-width="10" fill="none" stroke-dasharray="6 6"/>
                <path d="M14 46 l8 4 8 -4 v8 l-8 -4 -8 4z" fill="#165B33"/>
                <circle cx="22" cy="50" r="3" fill="#D4AF37"/>
            @else
                <path d="M28 0v14" stroke="#94A3B8" stroke-width="1.5"/>
                <path d="M24 13 a4 4 0 0 1 8 0" stroke="#D4AF37" stroke-width="2" fill="none"/>
                <rect x="20" y="13" width="16" height="9" rx="3" fill="#D4AF37"/>
                <circle cx="28" cy="47" r="24" fill="{{ $decoColor ?? '#D4AF37' }}"/>
                <path d="M7 38 Q28 30 49 38" stroke="#fff" stroke-opacity=".5" stroke-width="3" fill="none"/>
                <circle cx="16" cy="38" r="4" fill="#fff" opacity=".5"/>
            @endif
        </svg>
    </div>

    <div class="flex items-center gap-1.5 text-[11px] font-bold uppercase text-slate-500 whitespace-nowrap">
        <span class="shrink-0 w-[22px] h-[22px] rounded-[7px] bg-white border border-inherit flex items-center justify-center" aria-hidden="true">
            <svg width="14" height="14" viewBox="0 0 24 24">
                @if ($icon === 'trophy')
                    <path d="M6 3h12v6a6 6 0 0 1-12 0z" fill="#F6C343"/>
                    <path d="M6 5H3.5a3 3 0 0 0 3 5M18 5h2.5a3 3 0 0 1-3 5" stroke="#E0A800" stroke-width="1.6" fill="none"/>
                    <rect x="10.5" y="14" width="3" height="4" fill="#E0A800"/>
                    <rect x="7" y="18" width="10" height="3.5" rx="1.5" fill="#B45309"/>
                @elseif ($icon === 'calendar')
                    <rect x="3" y="5" width="18" height="16" rx="4" fill="#fff" stroke="#FCA5A5" stroke-width="1.5"/>
                    <path d="M3 9a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v1H3z" fill="#F87171"/>
                    <rect x="7" y="2.5" width="2" height="4" rx="1" fill="#B91C1C"/>
                    <rect x="15" y="2.5" width="2" height="4" rx="1" fill="#B91C1C"/>
                    <path d="M12 12v6M9.4 13.5l5.2 3M9.4 16.5l5.2-3" stroke="#F87171" stroke-width="1.5" stroke-linecap="round"/>
                @elseif ($icon === 'clipboard')
                    <rect x="4" y="4" width="15" height="18" rx="3" fill="#E7F3EC" stroke="#165B33" stroke-width="1.2"/>
                    <rect x="8" y="2.5" width="7" height="4" rx="1.5" fill="#165B33"/>
                    <path d="M7 11l1.5 1.5L11 10M7 16l1.5 1.5L11 15" stroke="#15803D" stroke-width="1.6" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M13 11.5h3M13 16.5h3" stroke="#165B33" stroke-width="1.6" stroke-linecap="round"/>
                    <path d="M18 22l4-9 1.5 .8-4 9z" fill="#D4AF37"/>
                @else
                    <rect x="3" y="13" width="5" height="8" rx="2" fill="#F2D27A"/>
                    <rect x="9.5" y="9" width="5" height="12" rx="2" fill="#D4AF37"/>
                    <rect x="16" y="5" width="5" height="16" rx="2" fill="#C8102E"/>
                    <circle cx="18.5" cy="3" r="1.6" fill="#F6C343"/>
                @endif
            </svg>
        </span>
        {{ $label }}
    </div>

    <div class="flex items-baseline gap-2 mt-1">
        <span class="text-[26px] font-extrabold {{ $t['value'] }}">{{ $value }}</span>
        @if (! empty($chip))
            <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-800 text-[11px] font-bold">{{ $chip }}</span>
        @endif
    </div>

    @if (! empty($note))
        <div class="mt-0.5 text-xs text-slate-500">{{ $note }}</div>
    @endif
</div>
