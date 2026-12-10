<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-800 antialiased bg-[#F8FAFC]">
        <div class="min-h-screen grid lg:grid-cols-2">
            {{-- Nửa trái: không khí Giáng sinh (ẩn bớt trên mobile) --}}
            <aside class="relative overflow-hidden bg-gradient-to-br from-[#C8102E] via-[#B91C1C] to-[#8E0B20] text-white px-6 py-8 lg:px-14 lg:py-12 flex flex-col">
                <div class="absolute inset-0 pointer-events-none opacity-[0.07]" style="background-image: radial-gradient(#fff 1.5px, transparent 1.5px); background-size: 22px 22px;" aria-hidden="true"></div>
                <div class="absolute -top-24 -right-24 w-72 h-72 rounded-full bg-white/10 blur-2xl pointer-events-none" aria-hidden="true"></div>
                <div class="absolute -bottom-32 -left-20 w-80 h-80 rounded-full bg-[#D4AF37]/20 blur-3xl pointer-events-none" aria-hidden="true"></div>

                <a href="/" class="relative z-10 self-start xmas-logo xmas-logo--on-red text-2xl lg:text-3xl font-extrabold tracking-[0.18em] ml-3 mt-2">
                    @include('partials.xmas.hat')
                    <span>ARENA</span>
                    <span class="text-xs font-semibold tracking-normal text-white/80 border border-white/30 rounded-full px-2 py-0.5">LMS</span>
                </a>

                <div class="relative z-10 flex-1 flex flex-col lg:justify-center items-center text-center gap-4 lg:gap-6 mt-4 lg:mt-0">
                    @include('partials.xmas.santa', ['santaClass' => 'xmas-float w-32 sm:w-40 lg:w-72 xl:w-80 drop-shadow-xl'])
                    <div class="max-w-md">
                        <p class="font-xmas text-3xl lg:text-5xl text-[#FDE68A] drop-shadow">Merry Christmas!</p>
                        <h1 class="mt-2 text-lg lg:text-2xl font-bold leading-snug">
                            Chào mừng bạn đến với <span class="whitespace-nowrap">IELTS Arena LMS</span>
                        </h1>
                        <p class="hidden sm:block mt-2 text-sm lg:text-base text-white/85 leading-relaxed">
                            Mùa lễ hội ấm áp, cùng nhau chinh phục mục tiêu IELTS. Chúc bạn một mùa Giáng sinh an lành và học tập thật hiệu quả!
                        </p>
                    </div>
                </div>

                {{-- Đồi tuyết chân trang --}}
                <svg class="absolute bottom-0 left-0 w-full h-16 lg:h-24 pointer-events-none" viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0 70 Q240 30 520 62 T1040 56 T1440 64 L1440 120 L0 120 Z" fill="#ffffff" fill-opacity=".18"/>
                    <path d="M0 92 Q360 60 720 88 T1440 84 L1440 120 L0 120 Z" fill="#ffffff" fill-opacity=".9"/>
                    <polygon points="90,30 60,92 120,92" fill="#165B33"/>
                    <polygon points="140,48 116,96 164,96" fill="#1d6f42"/>
                    <polygon points="1340,26 1308,92 1372,92" fill="#165B33"/>
                    <polygon points="1290,46 1266,96 1314,96" fill="#1d6f42"/>
                </svg>

                @include('partials.xmas.snow', ['count' => 16])
            </aside>

            {{-- Nửa phải: form --}}
            <main class="relative flex items-start lg:items-center justify-center px-4 sm:px-6 py-8 lg:py-12">
                <div class="relative w-full sm:max-w-md">
                    <div class="relative bg-white rounded-2xl shadow-[0_24px_60px_-20px_rgba(200,16,46,0.35)] border border-slate-100 overflow-hidden">
                        <div class="xmas-candy-stripe"></div>
                        <div class="px-6 sm:px-8 pt-3">
                            @include('partials.xmas.lights')
                        </div>
                        <div class="px-6 sm:px-8 pb-7 pt-3">
                            {{ $slot }}
                        </div>
                    </div>
                    <p class="mt-6 text-center text-xs text-slate-400">
                        © {{ date('Y') }} IELTS Arena · Thành viên Tập đoàn Lạc Hồng
                    </p>
                </div>
            </main>
        </div>
    </body>
</html>
