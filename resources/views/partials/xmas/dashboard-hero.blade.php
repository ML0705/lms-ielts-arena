{{-- Banner chào mừng mùa Giáng sinh cho các trang Dashboard. Tham số: $title, $subtitle --}}
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#C8102E] via-[#B91C1C] to-[#8E0B20] text-white px-6 py-6 sm:px-8 shadow-lg shadow-red-200/70">
    <div class="absolute inset-0 pointer-events-none opacity-[0.08]" style="background-image: radial-gradient(#fff 1.4px, transparent 1.4px); background-size: 18px 18px;" aria-hidden="true"></div>
    <div class="absolute -right-10 -top-14 w-48 h-48 rounded-full bg-[#D4AF37]/20 blur-2xl pointer-events-none" aria-hidden="true"></div>

    <div class="relative flex items-center justify-between gap-6">
        <div class="min-w-0">
            <p class="font-xmas text-2xl sm:text-3xl text-[#FDE68A] leading-none">Merry Christmas!</p>
            <h2 class="mt-2 text-xl sm:text-2xl font-extrabold tracking-tight">{{ $title }}</h2>
            <p class="text-sm text-white/80 mt-1">{{ $subtitle }}</p>
        </div>

        <svg class="hidden sm:block shrink-0 w-24 h-24" viewBox="0 0 96 96" aria-hidden="true">
            <rect x="14" y="44" width="44" height="40" rx="4" fill="#ffffff"/>
            <rect x="32" y="44" width="8" height="40" fill="#C8102E" opacity=".85"/>
            <rect x="10" y="36" width="52" height="12" rx="3" fill="#f1f5f9"/>
            <rect x="32" y="36" width="8" height="12" fill="#C8102E"/>
            <path d="M36 36 C28 22 16 28 24 36 M36 36 C44 22 56 28 48 36" stroke="#D4AF37" stroke-width="4" fill="none" stroke-linecap="round"/>
            <polygon points="74,18 60,46 66,46 56,64 92,64 82,46 88,46" fill="#165B33"/>
            <rect x="71" y="64" width="6" height="10" fill="#7c4a1e"/>
            <path d="M74 10 l2 4 4.4.6 -3.2 3 .8 4.4 -4 -2.1 -4 2.1 .8 -4.4 -3.2 -3 4.4 -.6z" fill="#D4AF37"/>
            <circle class="xmas-twinkle" cx="70" cy="40" r="2.2" fill="#FDE68A"/>
            <circle class="xmas-twinkle" style="animation-delay:.9s" cx="80" cy="54" r="2.2" fill="#ffffff"/>
            <circle class="xmas-twinkle" style="animation-delay:1.5s" cx="66" cy="58" r="2.2" fill="#FDE68A"/>
        </svg>
    </div>
</div>
