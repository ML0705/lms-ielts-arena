{{--
    Linh vật mèo đội mũ Noel đang gõ laptop (SVG, nền trong suốt).
    Tham số: $catClass (class thêm cho thẻ svg)
--}}
<svg class="xmas-cat {{ $catClass ?? '' }}" viewBox="0 0 140 72" role="img" aria-label="Linh vật mèo IELTS Arena đang học bài">
    {{-- Bóng đổ trên bàn --}}
    <ellipse cx="70" cy="69" rx="56" ry="2.5" fill="#0f172a" opacity=".08"/>

    {{-- Thân mèo --}}
    <ellipse cx="74" cy="60" rx="23" ry="13" fill="#F7DDB5" stroke="#7a5a43" stroke-width="1.4"/>
    <path d="M66 52 Q74 58 82 52" stroke="#ffffff" stroke-width="5" stroke-linecap="round" fill="none"/>

    {{-- Tai --}}
    <path d="M54 26 L50 7 L66 18 Z" fill="#F7DDB5" stroke="#7a5a43" stroke-width="1.4" stroke-linejoin="round"/>
    <path d="M55 22 L53 12 L62 18 Z" fill="#F9B4BE"/>
    <path d="M84 18 L99 8 L95 27 Z" fill="#F7DDB5" stroke="#7a5a43" stroke-width="1.4" stroke-linejoin="round"/>
    <path d="M87 18 L96 12 L94 22 Z" fill="#F9B4BE"/>

    {{-- Đầu --}}
    <ellipse cx="74" cy="34" rx="23" ry="18" fill="#F7DDB5" stroke="#7a5a43" stroke-width="1.4"/>
    <path d="M70 18 v5 M74 17 v6 M78 18 v5" stroke="#E0A86A" stroke-width="2" stroke-linecap="round"/>
    <ellipse cx="74" cy="43" rx="11" ry="7" fill="#ffffff"/>

    {{-- Mắt (chớp mắt) --}}
    <g class="xmas-cat__eyes">
        <ellipse cx="65" cy="35" rx="3.6" ry="4.6" fill="#3b2a1f"/>
        <ellipse cx="83" cy="35" rx="3.6" ry="4.6" fill="#3b2a1f"/>
        <circle cx="66.2" cy="33.4" r="1.3" fill="#ffffff"/>
        <circle cx="84.2" cy="33.4" r="1.3" fill="#ffffff"/>
    </g>

    {{-- Má, mũi, miệng --}}
    <ellipse cx="59" cy="42" rx="3.5" ry="2.2" fill="#F9A8B4" opacity=".8"/>
    <ellipse cx="89" cy="42" rx="3.5" ry="2.2" fill="#F9A8B4" opacity=".8"/>
    <path d="M72.5 40 h3 l-1.5 1.8 Z" fill="#E8798A"/>
    <path d="M71 43.5 q1.5 1.6 3 0 q1.5 1.6 3 0" stroke="#7a5a43" stroke-width="1.1" fill="none" stroke-linecap="round"/>

    {{-- Mũ Noel nhỏ --}}
    <g transform="rotate(-10 74 16)">
        <path d="M56 19 C60 6 74 -1 88 2 C94 3 98 8 99 13 C95 11 91 11 90 14 C88 17 90 19 89 19 Z" fill="#C8102E"/>
        <path d="M66 9 C72 5 80 4 86 5" stroke="#ffffff" stroke-opacity=".35" stroke-width="2" stroke-linecap="round" fill="none"/>
        <rect x="54" y="16" width="38" height="7" rx="3.5" fill="#ffffff" stroke="#e2e8f0" stroke-width=".8"/>
        <circle cx="99.5" cy="14" r="4" fill="#ffffff" stroke="#e2e8f0" stroke-width=".8"/>
    </g>

    {{-- Laptop: nắp (mặt sau) và đế --}}
    <path d="M18 31 L46 35 L48 63 L21 62 Z" fill="#A3ACB9" stroke="#64748b" stroke-width="1.3" stroke-linejoin="round"/>
    <ellipse cx="33" cy="48" rx="4.5" ry="3" fill="#7b8594"/>
    <path d="M21 62 L78 62 L82 67 L18 67 Z" fill="#CBD2DC" stroke="#64748b" stroke-width="1.3" stroke-linejoin="round"/>

    {{-- Hai bàn chân gõ phím --}}
    <ellipse class="xmas-cat__paw xmas-cat__paw--left" cx="58" cy="60" rx="5.5" ry="3.8" fill="#ffffff" stroke="#7a5a43" stroke-width="1.2"/>
    <ellipse class="xmas-cat__paw xmas-cat__paw--right" cx="71" cy="60.5" rx="5.5" ry="3.8" fill="#ffffff" stroke="#7a5a43" stroke-width="1.2"/>

    {{-- Cốc cà phê + khói --}}
    <path class="xmas-cat__steam" d="M108 46 q-3 -4 0 -8 q3 -4 0 -8" stroke="#94a3b8" stroke-width="1.6" fill="none" stroke-linecap="round"/>
    <path class="xmas-cat__steam xmas-cat__steam--late" d="M115 46 q-3 -4 0 -8 q3 -4 0 -8" stroke="#94a3b8" stroke-width="1.6" fill="none" stroke-linecap="round"/>
    <path d="M102 50 h20 v12 a6 6 0 0 1 -6 6 h-8 a6 6 0 0 1 -6 -6 Z" fill="#BFE3F5" stroke="#5b8fb0" stroke-width="1.3" stroke-linejoin="round"/>
    <path d="M122 53 h3 a4 4 0 0 1 0 8 h-3" stroke="#5b8fb0" stroke-width="1.6" fill="none"/>
    <ellipse cx="112" cy="51" rx="9" ry="1.8" fill="#7c4a1e"/>
</svg>
