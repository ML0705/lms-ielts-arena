<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
    body {
        background: transparent !important;
        font-family: 'Be Vietnam Pro', 'Segoe UI', system-ui, -apple-system, sans-serif !important;
        -webkit-font-smoothing: antialiased;
    }

    body > div.min-h-screen {
        background: transparent !important;
        padding: 2rem 1rem !important;
    }

    body > div.min-h-screen > div:first-child {
        text-align: center;
    }

    body > div.min-h-screen > div:first-child > a {
        color: #ffffff !important;
        font-weight: 800;
        letter-spacing: 0.18em;
        text-shadow: 0 4px 18px rgba(0, 0, 0, 0.45), 0 0 18px rgba(251, 191, 36, 0.35);
        display: inline-block;
    }

    body > div.min-h-screen > div:nth-child(2) {
        background: rgba(255, 255, 255, 0.98) !important;
        border: 1px solid rgba(255, 255, 255, 0.65);
        border-radius: 1.125rem !important;
        box-shadow: 0 24px 60px -12px rgba(0, 0, 0, 0.55), 0 0 0 1px rgba(251, 191, 36, 0.22);
        padding: 1.75rem !important;
    }

    .auth-header {
        text-align: center;
        margin-bottom: 1.25rem;
    }

    .auth-title {
        font-size: 1.4rem;
        font-weight: 800;
        letter-spacing: -0.015em;
        color: #7f1d1d;
        line-height: 1.3;
    }

    .auth-subtitle {
        margin-top: 0.35rem;
        font-size: 0.84rem;
        color: #475569;
        line-height: 1.5;
    }

    .xmas-backdrop {
        position: fixed;
        inset: 0;
        z-index: -1;
        pointer-events: none;
        overflow: hidden;
        background:
            radial-gradient(circle at 18% 18%, rgba(251, 191, 36, 0.14), transparent 36%),
            radial-gradient(circle at 82% 20%, rgba(185, 28, 28, 0.30), transparent 40%),
            radial-gradient(circle at 50% 85%, rgba(16, 185, 129, 0.14), transparent 45%),
            linear-gradient(155deg, #071e17 0%, #10382b 42%, #3b0a0e 78%, #580b12 100%);
    }

    .xmas-garland {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 70px;
        opacity: 0.92;
    }

    .xmas-trees {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        height: 185px;
        opacity: 0.9;
    }

    .xmas-flake {
        position: absolute;
        top: -24px;
        color: rgba(255, 255, 255, 0.82);
        user-select: none;
        animation-name: xmas-snowfall;
        animation-timing-function: linear;
        animation-iteration-count: infinite;
        text-shadow: 0 0 6px rgba(255, 255, 255, 0.45);
    }

    .xmas-twinkle {
        animation: xmas-pulse 2.6s ease-in-out infinite;
    }

    .xmas-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.45rem 0.75rem;
        margin-bottom: 1rem;
        border-radius: 0.625rem;
        background: linear-gradient(90deg, #fef2f2 0%, #fffbeb 55%, #ecfdf5 100%);
        border: 1px solid #fde68a;
        font-size: 0.75rem;
        font-weight: 600;
        color: #7f1d1d;
    }

    @keyframes xmas-snowfall {
        0% {
            transform: translate3d(0, -10px, 0) rotate(0deg);
        }
        50% {
            transform: translate3d(14px, 52vh, 0) rotate(180deg);
        }
        100% {
            transform: translate3d(-10px, 105vh, 0) rotate(360deg);
        }
    }

    @keyframes xmas-pulse {
        0%, 100% { opacity: 0.45; }
        50% { opacity: 1; }
    }
</style>

@php
    $flakes = [
        ['left' => '4%', 'size' => '12px', 'dur' => '11s', 'delay' => '0s', 'opacity' => '0.65'],
        ['left' => '11%', 'size' => '17px', 'dur' => '14s', 'delay' => '-3s', 'opacity' => '0.80'],
        ['left' => '18%', 'size' => '10px', 'dur' => '9s', 'delay' => '-5s', 'opacity' => '0.50'],
        ['left' => '25%', 'size' => '15px', 'dur' => '13s', 'delay' => '-2s', 'opacity' => '0.75'],
        ['left' => '33%', 'size' => '11px', 'dur' => '10s', 'delay' => '-7s', 'opacity' => '0.55'],
        ['left' => '41%', 'size' => '18px', 'dur' => '15s', 'delay' => '-4s', 'opacity' => '0.70'],
        ['left' => '49%', 'size' => '12px', 'dur' => '12s', 'delay' => '-8s', 'opacity' => '0.60'],
        ['left' => '57%', 'size' => '16px', 'dur' => '11s', 'delay' => '-1s', 'opacity' => '0.80'],
        ['left' => '64%', 'size' => '10px', 'dur' => '9.5s', 'delay' => '-6s', 'opacity' => '0.50'],
        ['left' => '72%', 'size' => '14px', 'dur' => '13.5s', 'delay' => '-3.5s', 'opacity' => '0.75'],
        ['left' => '79%', 'size' => '17px', 'dur' => '14.5s', 'delay' => '-9s', 'opacity' => '0.65'],
        ['left' => '86%', 'size' => '11px', 'dur' => '10.5s', 'delay' => '-2.5s', 'opacity' => '0.55'],
        ['left' => '93%', 'size' => '15px', 'dur' => '12.5s', 'delay' => '-5.5s', 'opacity' => '0.75'],
    ];
@endphp

<div class="xmas-backdrop" aria-hidden="true">
    {{-- Dây đèn giáng sinh phía trên --}}
    <svg class="xmas-garland" viewBox="0 0 1440 70" preserveAspectRatio="none" fill="none">
        <path d="M0 10 Q180 50 360 14 T720 14 T1080 14 T1440 10" stroke="rgba(255,255,255,0.22)" stroke-width="2"/>
        <circle class="xmas-twinkle" cx="120" cy="27" r="5" fill="#fbbf24"/>
        <circle class="xmas-twinkle" style="animation-delay:0.5s" cx="240" cy="30" r="5" fill="#ef4444"/>
        <circle class="xmas-twinkle" style="animation-delay:1.1s" cx="360" cy="15" r="5" fill="#34d399"/>
        <circle class="xmas-twinkle" style="animation-delay:0.3s" cx="500" cy="31" r="5" fill="#fbbf24"/>
        <circle class="xmas-twinkle" style="animation-delay:1.5s" cx="620" cy="26" r="5" fill="#f87171"/>
        <circle class="xmas-twinkle" style="animation-delay:0.8s" cx="760" cy="19" r="5" fill="#34d399"/>
        <circle class="xmas-twinkle" style="animation-delay:1.8s" cx="900" cy="32" r="5" fill="#fbbf24"/>
        <circle class="xmas-twinkle" style="animation-delay:0.6s" cx="1040" cy="18" r="5" fill="#ef4444"/>
        <circle class="xmas-twinkle" style="animation-delay:1.3s" cx="1180" cy="28" r="5" fill="#34d399"/>
        <circle class="xmas-twinkle" style="animation-delay:0.9s" cx="1320" cy="26" r="5" fill="#fbbf24"/>
    </svg>

    {{-- Tuyết rơi nhẹ --}}
    @foreach ($flakes as $flake)
        <span
            class="xmas-flake"
            style="left: {{ $flake['left'] }}; font-size: {{ $flake['size'] }}; opacity: {{ $flake['opacity'] }}; animation-duration: {{ $flake['dur'] }}; animation-delay: {{ $flake['delay'] }};"
        >&#10052;</span>
    @endforeach

    {{-- Đồi tuyết & rừng thông ở chân trang --}}
    <svg class="xmas-trees" viewBox="0 0 1440 185" preserveAspectRatio="none" fill="none">
        <path d="M0 150 Q260 110 540 142 T1080 135 T1440 145 L1440 185 L0 185 Z" fill="rgba(255,255,255,0.08)"/>
        <path d="M0 165 Q360 132 720 160 T1440 156 L1440 185 L0 185 Z" fill="rgba(255,255,255,0.14)"/>

        {{-- Cụm thông bên trái --}}
        <polygon points="85,68 45,155 125,155" fill="#0d3b2c"/>
        <polygon points="85,92 38,162 132,162" fill="#114b38"/>
        <polygon points="145,95 112,162 178,162" fill="#0b3124"/>
        <polygon points="205,108 178,165 232,165" fill="#13533e"/>

        {{-- Cụm thông bên phải --}}
        <polygon points="1355,65 1315,155 1395,155" fill="#0d3b2c"/>
        <polygon points="1355,90 1308,162 1402,162" fill="#114b38"/>
        <polygon points="1290,96 1256,162 1324,162" fill="#0b3124"/>
        <polygon points="1230,110 1204,165 1256,165" fill="#13533e"/>
    </svg>
</div>

<div class="xmas-banner">
    <span class="inline-flex items-center gap-1.5">
        <svg class="w-4 h-4 text-emerald-700 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2L6.5 10h3L5 17h5.5v4h3v-4H19l-4.5-7h3L12 2z"/>
        </svg>
        <span>IELTS Arena LMS • Giáng sinh an lành</span>
    </span>
    <span class="text-amber-600">&#10052; Merry Christmas</span>
</div>
