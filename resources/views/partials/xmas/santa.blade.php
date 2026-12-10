{{-- Ông già Noel đáng yêu vẫy tay, ôm sách IELTS. Tham số: $santaClass --}}
<svg class="{{ $santaClass ?? '' }}" viewBox="0 0 320 340" role="img" aria-label="Ông già Noel vẫy tay chào học viên IELTS Arena">
    {{-- Bóng đổ --}}
    <ellipse cx="160" cy="326" rx="104" ry="10" fill="#0f172a" opacity=".12"/>

    {{-- Thân áo đỏ --}}
    <path d="M70 330 C66 250 92 205 160 205 C228 205 254 250 250 330 Z" fill="#C8102E"/>
    <path d="M150 210 L170 210 L170 330 L150 330 Z" fill="#ffffff"/>
    <rect x="68" y="282" width="184" height="18" rx="4" fill="#1f2937"/>
    <rect x="146" y="278" width="28" height="26" rx="4" fill="none" stroke="#D4AF37" stroke-width="5"/>

    {{-- Tay trái vẫy chào --}}
    <g class="xmas-wave">
        <path d="M232 238 C258 222 270 196 272 168" stroke="#C8102E" stroke-width="28" stroke-linecap="round" fill="none"/>
        <rect x="256" y="176" width="34" height="12" rx="6" transform="rotate(-80 273 182)" fill="#ffffff"/>
        <circle cx="274" cy="150" r="17" fill="#165B33"/>
        <path d="M262 142 C258 132 264 126 268 132" stroke="#165B33" stroke-width="9" stroke-linecap="round" fill="none"/>
    </g>

    {{-- Sách IELTS --}}
    <g transform="rotate(-8 140 258)">
        <rect x="88" y="226" width="104" height="72" rx="6" fill="#ffffff" stroke="#e2e8f0" stroke-width="2"/>
        <rect x="88" y="226" width="14" height="72" rx="4" fill="#165B33"/>
        <text x="146" y="258" text-anchor="middle" font-family="Be Vietnam Pro, sans-serif" font-size="18" font-weight="800" fill="#C8102E">IELTS</text>
        <text x="146" y="278" text-anchor="middle" font-family="Be Vietnam Pro, sans-serif" font-size="11" font-weight="700" fill="#D4AF37">★ BAND 8.0 ★</text>
    </g>
    {{-- Tay phải ôm sách --}}
    <path d="M86 236 C74 252 78 272 96 280" stroke="#C8102E" stroke-width="26" stroke-linecap="round" fill="none"/>
    <circle cx="104" cy="282" r="14" fill="#165B33"/>

    {{-- Mặt --}}
    <circle cx="160" cy="150" r="58" fill="#FCD9C4"/>
    {{-- Râu --}}
    <path d="M100 150 C96 210 130 240 160 240 C190 240 224 210 220 150 C206 172 186 178 160 178 C134 178 114 172 100 150 Z" fill="#ffffff" stroke="#f1f5f9" stroke-width="2"/>
    <path d="M136 172 C146 164 154 168 160 172 C166 168 174 164 184 172 C176 180 166 180 160 176 C154 180 144 180 136 172 Z" fill="#ffffff" stroke="#e2e8f0" stroke-width="2"/>
    <ellipse cx="160" cy="186" rx="9" ry="6" fill="#B91C1C" opacity=".75"/>
    {{-- Mắt, má, mũi --}}
    <ellipse cx="140" cy="146" rx="5.5" ry="7" fill="#1f2937"/>
    <ellipse cx="180" cy="146" rx="5.5" ry="7" fill="#1f2937"/>
    <circle cx="142" cy="143" r="1.8" fill="#ffffff"/>
    <circle cx="182" cy="143" r="1.8" fill="#ffffff"/>
    <ellipse cx="126" cy="162" rx="9" ry="6" fill="#f9a8a8" opacity=".75"/>
    <ellipse cx="194" cy="162" rx="9" ry="6" fill="#f9a8a8" opacity=".75"/>
    <circle cx="160" cy="161" r="8" fill="#ef6b6b"/>
    {{-- Lông mày --}}
    <path d="M130 132 Q140 126 150 132" stroke="#ffffff" stroke-width="6" stroke-linecap="round" fill="none"/>
    <path d="M170 132 Q180 126 190 132" stroke="#ffffff" stroke-width="6" stroke-linecap="round" fill="none"/>

    {{-- Mũ --}}
    <path d="M100 118 C100 64 140 40 186 46 C222 52 246 78 254 112 C240 100 226 98 216 106 C208 96 150 92 100 118 Z" fill="#C8102E"/>
    <path d="M150 58 C176 50 206 56 226 72" stroke="#ffffff" stroke-opacity=".3" stroke-width="5" stroke-linecap="round" fill="none"/>
    <rect x="92" y="106" width="140" height="28" rx="14" fill="#ffffff" stroke="#e2e8f0" stroke-width="2"/>
    <circle cx="256" cy="116" r="17" fill="#ffffff" stroke="#e2e8f0" stroke-width="2"/>

    {{-- Lấp lánh --}}
    <path class="xmas-twinkle" d="M54 70 l4 10 10 4 -10 4 -4 10 -4 -10 -10 -4 10 -4 Z" fill="#D4AF37"/>
    <path class="xmas-twinkle" style="animation-delay:1s" d="M282 62 l3 7 7 3 -7 3 -3 7 -3 -7 -7 -3 7 -3 Z" fill="#D4AF37"/>
</svg>
