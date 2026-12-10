{{--
    Tuyết rơi nhẹ, trang trí thuần CSS. Không chặn thao tác (pointer-events: none).
    Tham số: $count (số bông tuyết), $variant ('light' cho nền trắng)
--}}
@php
    $count = $count ?? 14;
    $variant = $variant ?? null;
    $flakes = ['❄', '❅', '•', '❆'];
@endphp
<div class="xmas-snow {{ $variant === 'light' ? 'xmas-snow--light' : '' }}" aria-hidden="true">
    @for ($i = 0; $i < $count; $i++)
        @php
            $left = round(($i + 0.5) * (100 / $count) + (($i * 37) % 7) - 3, 1);
            $size = 9 + (($i * 7) % 10);
            $dur = 10 + (($i * 13) % 9);
            $delay = -1 * (($i * 17) % 13);
        @endphp
        <span style="left: {{ $left }}%; font-size: {{ $size }}px; animation-duration: {{ $dur }}s; animation-delay: {{ $delay }}s;">{{ $flakes[$i % count($flakes)] }}</span>
    @endfor
</div>
