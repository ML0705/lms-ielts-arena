{{--
    [M4 - Người 4] Người tuyết xanh biển (SVG) kèm bong bóng lời nói trên trang Kết quả tổng kết.
    Tham số: $mood ('happy' | 'calm' | 'wait'), $message (string)
--}}
@php
    $moods = [
        'happy' => [
            'bubble' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
            'eyes' => 'M41 60 q4 -6 8 0 M71 60 q4 -6 8 0', 'eyeWidth' => 3, 'shine' => 0,
            'mouth' => 'M50 78 Q60 90 70 78 Z', 'mouthFill' => '#FB7185',
        ],
        'calm' => [
            'bubble' => 'bg-blue-50 border-blue-200 text-blue-900',
            'eyes' => 'M45 60 l0 .1 M75 60 l0 .1', 'eyeWidth' => 9, 'shine' => 1,
            'mouth' => 'M53 81 Q60 85 67 81', 'mouthFill' => 'none',
        ],
        'wait' => [
            'bubble' => 'bg-amber-50 border-amber-200 text-amber-800',
            'eyes' => 'M45 60 l0 .1 M75 60 l0 .1', 'eyeWidth' => 9, 'shine' => 1,
            'mouth' => 'M56 80 a4 4.5 0 1 0 8 0 a4 4.5 0 1 0 -8 0', 'mouthFill' => '#FB7185',
        ],
    ];
    $m = $moods[$mood ?? 'wait'] ?? $moods['wait'];
@endphp

<div class="flex items-center gap-3 text-left">
    <div class="relative shrink-0 w-[104px]">
        @if (($mood ?? null) === 'happy')
            <svg class="xmas-twinkle absolute left-1 top-7 w-4 h-4" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 2l2.4 7.2H22l-6 4.6 2.3 7.2-6.3-4.5-6.3 4.5L8 13.8 2 9.2h7.6z" fill="#D4AF37"/>
            </svg>
            <svg class="xmas-twinkle absolute left-[88px] top-1.5 w-3 h-3" style="animation-delay: .7s" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 2l2.4 7.2H22l-6 4.6 2.3 7.2-6.3-4.5-6.3 4.5L8 13.8 2 9.2h7.6z" fill="#D4AF37"/>
            </svg>
        @endif
        <svg class="w-[104px] h-[150px]" viewBox="0 0 120 172" aria-hidden="true">
            <g class="summary-bob">
                <ellipse cx="60" cy="166" rx="40" ry="5" fill="#0F172A" opacity=".08"/>
                <path d="M26 120 L8 102" stroke="#8B5E3C" stroke-width="4" stroke-linecap="round"/>
                <circle cx="8" cy="101" r="6.5" fill="#5AB0E8"/>
                <g class="summary-wave">
                    <path d="M94 120 L112 102" stroke="#8B5E3C" stroke-width="4" stroke-linecap="round"/>
                    <circle cx="112" cy="101" r="6.5" fill="#5AB0E8"/>
                </g>
                <circle cx="60" cy="126" r="38" fill="#F6FBFF" stroke="#A9D3F0" stroke-width="3"/>
                <path d="M32 138 Q60 166 88 138" stroke="#DCEEFA" stroke-width="6" fill="none" stroke-linecap="round"/>
                <circle cx="60" cy="116" r="4" fill="#5AB0E8"/>
                <circle cx="60" cy="132" r="4" fill="#5AB0E8"/>
                <circle cx="60" cy="62" r="34" fill="#F6FBFF" stroke="#A9D3F0" stroke-width="3"/>
                <path d="M30 90 Q60 104 90 90 L90 100 Q60 114 30 100Z" fill="#5AB0E8"/>
                <path d="M78 98 L84 122 L94 118 L86 96Z" fill="#3C9BDC"/>
                <path d="M40 94 v9 M50 97 v10 M60 98 v10 M70 97 v10 M80 94 v9" stroke="#fff" stroke-width="2.5" stroke-linecap="round"/>
                <path d="{{ $m['eyes'] }}" stroke="#1E293B" stroke-width="{{ $m['eyeWidth'] }}" stroke-linecap="round" fill="none"/>
                <circle cx="45" cy="58" r="1.6" fill="#fff" opacity="{{ $m['shine'] }}"/>
                <circle cx="73" cy="58" r="1.6" fill="#fff" opacity="{{ $m['shine'] }}"/>
                <ellipse cx="40" cy="72" rx="6.5" ry="4" fill="#FFB3C4"/>
                <ellipse cx="80" cy="72" rx="6.5" ry="4" fill="#FFB3C4"/>
                <path d="M58 66 Q72 68 76 70 Q72 73 58 72Z" fill="#FF9A4D"/>
                <path d="{{ $m['mouth'] }}" stroke="#1E293B" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" fill="{{ $m['mouthFill'] }}"/>
                <g transform="rotate(-10 60 34)">
                    <path d="M30 38 C 32 10, 64 -2, 88 8 C 98 12, 104 22, 104 34 L 94 34 C 92 26, 88 22, 82 22 C 84 28, 86 34, 86 40Z" fill="#E11D48"/>
                    <path d="M44 20 C 54 12, 68 10, 78 12" stroke="#fff" stroke-opacity=".35" stroke-width="3" stroke-linecap="round" fill="none"/>
                    <rect x="24" y="34" width="70" height="13" rx="6.5" fill="#fff" stroke="#E2E8F0"/>
                    <circle cx="102" cy="36" r="7.5" fill="#fff" stroke="#E2E8F0"/>
                </g>
            </g>
        </svg>
    </div>

    <div class="relative flex-1 min-w-0 rounded-2xl border px-3.5 py-3 text-[13px] font-semibold leading-relaxed {{ $m['bubble'] }}">
        <span class="absolute -left-[7px] top-6 w-3 h-3 rotate-45 border-l border-b bg-inherit border-inherit" aria-hidden="true"></span>
        {{ $message }}
    </div>
</div>
