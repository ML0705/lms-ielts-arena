{{-- Dây đèn Giáng sinh mảnh. Tham số: $lightsClass --}}
<svg class="xmas-lights {{ $lightsClass ?? '' }}" viewBox="0 0 600 18" preserveAspectRatio="none" aria-hidden="true">
    <path d="M0 3 Q50 14 100 4 T200 4 T300 4 T400 4 T500 4 T600 3" stroke="#94a3b8" stroke-opacity=".55" stroke-width="1" fill="none"/>
    @php $colors = ['#C8102E', '#D4AF37', '#165B33', '#C8102E', '#D4AF37', '#165B33']; @endphp
    @foreach ([35, 85, 135, 185, 235, 285, 335, 385, 435, 485, 535, 575] as $i => $x)
        <ellipse class="xmas-twinkle" style="animation-delay: {{ ($i % 4) * 0.45 }}s" cx="{{ $x }}" cy="{{ 10 - (($i % 2) * 2) }}" rx="3.2" ry="4.2" fill="{{ $colors[$i % 6] }}"/>
    @endforeach
</svg>
