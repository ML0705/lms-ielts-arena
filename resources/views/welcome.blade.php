<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Laravel') }} · IELTS Arena LMS</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white text-slate-800 antialiased">
        {{-- ================= NAVBAR ================= --}}
        <header class="sticky top-0 z-30 bg-white/90 backdrop-blur border-b border-slate-100">
            <div class="xmas-candy-stripe"></div>
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <a href="/" class="xmas-logo text-2xl font-extrabold tracking-[0.18em] text-[#C8102E] ml-3">
                    @include('partials.xmas.hat')
                    <span>ARENA</span>
                    <span class="hidden sm:inline text-[11px] font-semibold tracking-normal text-slate-500 border border-slate-200 rounded-full px-2 py-0.5">IELTS LMS</span>
                </a>

                <nav class="hidden md:flex items-center gap-7 text-sm font-semibold text-slate-600">
                    <a href="#gioi-thieu" class="hover:text-[#C8102E] transition-colors">Giới thiệu</a>
                    <a href="#lo-trinh" class="hover:text-[#C8102E] transition-colors">Lộ trình học</a>
                    <a href="#lms" class="hover:text-[#C8102E] transition-colors">Hệ thống LMS</a>
                </nav>

                @if (Route::has('login'))
                    <div class="flex items-center gap-2">
                        @auth
                            <a href="{{ url('/dashboard') }}" class="inline-flex items-center gap-2 px-5 py-2 rounded-full bg-[#C8102E] hover:bg-[#A00D25] text-white text-sm font-semibold shadow-md shadow-red-200 transition-colors">
                                Vào Dashboard
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5-5 5M6 12h12"/></svg>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center gap-2 px-5 py-2 rounded-full bg-[#C8102E] hover:bg-[#A00D25] text-white text-sm font-semibold shadow-md shadow-red-200 transition-colors">
                                Đăng nhập
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5-5 5M6 12h12"/></svg>
                            </a>
                        @endauth
                    </div>
                @endif
            </div>
        </header>

        <main>
            {{-- ================= HERO ================= --}}
            <section class="relative overflow-hidden bg-gradient-to-br from-[#C8102E] via-[#B91C1C] to-[#8E0B20] text-white">
                <div class="absolute inset-0 pointer-events-none opacity-[0.07]" style="background-image: radial-gradient(#fff 1.5px, transparent 1.5px); background-size: 22px 22px;" aria-hidden="true"></div>
                <div class="absolute -top-28 -left-28 w-96 h-96 rounded-full bg-white/10 blur-3xl pointer-events-none" aria-hidden="true"></div>
                <div class="absolute top-10 right-0 w-96 h-96 rounded-full bg-[#D4AF37]/20 blur-3xl pointer-events-none" aria-hidden="true"></div>

                <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-36 lg:pt-20 lg:pb-44 grid lg:grid-cols-12 gap-10 items-center">
                    <div class="lg:col-span-7 text-center lg:text-left">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 border border-white/25 text-xs sm:text-sm font-semibold">
                            <span class="text-[#FDE68A]">★</span> Mùa Giáng sinh {{ date('Y') }} · IELTS Arena
                        </span>
                        <p class="mt-5 font-xmas text-4xl sm:text-5xl text-[#FDE68A] drop-shadow">Merry Christmas!</p>
                        <h1 class="mt-2 text-[1.7rem] sm:text-4xl lg:text-5xl font-extrabold leading-tight tracking-tight">
                            Chào mừng học viên đến với<br class="hidden sm:block">
                            <span class="relative inline-block">
                                Hệ thống học tập IELTS Arena
                                <svg class="absolute left-0 -bottom-2 w-full h-3" viewBox="0 0 300 12" preserveAspectRatio="none" aria-hidden="true"><path d="M2 9 Q150 -2 298 9" stroke="#D4AF37" stroke-width="4" fill="none" stroke-linecap="round"/></svg>
                            </span>
                        </h1>
                        <p class="mt-6 text-base sm:text-lg text-white/85 max-w-2xl mx-auto lg:mx-0 leading-relaxed">
                            Học tập, làm bài, theo dõi tiến độ và nhận phản hồi từ giáo viên – tất cả trong một nền tảng. Cùng IELTS Arena đón một mùa lễ hội ấm áp và bứt phá band điểm!
                        </p>
                        <div class="mt-8 flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3">
                            @if (Route::has('login'))
                                @auth
                                    <a href="{{ url('/dashboard') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-full bg-white text-[#C8102E] font-bold shadow-xl shadow-red-900/30 hover:bg-red-50 transition-colors">
                                        🎁 Tiếp tục học tập
                                    </a>
                                @else
                                    <a href="{{ route('login') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-full bg-white text-[#C8102E] font-bold shadow-xl shadow-red-900/30 hover:bg-red-50 transition-colors">
                                        🎁 Đăng nhập học ngay
                                    </a>
                                @endauth
                            @endif
                            <a href="#gioi-thieu" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-full border-2 border-white/60 text-white font-semibold hover:bg-white/10 transition-colors">
                                Tìm hiểu IELTS Arena
                            </a>
                        </div>
                    </div>

                    <div class="lg:col-span-5 flex justify-center">
                        <div class="relative">
                            <div class="absolute inset-6 rounded-full bg-white/15 blur-2xl" aria-hidden="true"></div>
                            @include('partials.xmas.santa', ['santaClass' => 'relative xmas-float w-60 sm:w-72 lg:w-[22rem] drop-shadow-2xl'])
                        </div>
                    </div>
                </div>

                {{-- Đồi tuyết & rừng thông --}}
                <svg class="absolute bottom-0 left-0 w-full h-24 sm:h-32 pointer-events-none" viewBox="0 0 1440 140" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0 80 Q240 34 520 70 T1040 62 T1440 72 L1440 140 L0 140 Z" fill="#ffffff" fill-opacity=".2"/>
                    <polygon points="80,40 46,112 114,112" fill="#165B33"/>
                    <polygon points="140,60 112,118 168,118" fill="#1d6f42"/>
                    <polygon points="1360,36 1324,112 1396,112" fill="#165B33"/>
                    <polygon points="1296,58 1268,118 1324,118" fill="#1d6f42"/>
                    <path d="M0 108 Q360 76 720 104 T1440 100 L1440 140 L0 140 Z" fill="#ffffff"/>
                </svg>

                @include('partials.xmas.snow', ['count' => 20])
            </section>

            {{-- ================= GIỚI THIỆU ================= --}}
            <section id="gioi-thieu" class="relative -mt-16 sm:-mt-20 z-10">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="xmas-card !rounded-3xl p-6 sm:p-10 lg:p-12 overflow-hidden">
                        <div class="absolute top-0 left-0 right-0 xmas-candy-stripe rounded-t-3xl"></div>
                        <div class="grid lg:grid-cols-5 gap-8 lg:gap-12 items-center">
                            <div class="lg:col-span-3">
                                <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#165B33]">Về chúng tôi</p>
                                <h2 class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900">
                                    IELTS Arena – <span class="text-[#C8102E]">Đấu trường chinh phục IELTS</span>
                                </h2>
                                <blockquote class="mt-5 relative pl-5 border-l-4 border-[#C8102E] text-slate-600 leading-relaxed text-[15px] sm:text-base">
                                    <strong class="text-slate-900">IELTS Arena</strong> là hệ thống trung tâm đào tạo tiếng Anh trực thuộc <strong class="text-slate-900">Công ty Cổ phần Giáo dục Quốc tế IELTS Arena</strong>, đồng thời là thành viên của <strong class="text-[#C8102E]">Tập đoàn Lạc Hồng (Lạc Hồng Group)</strong>. Trung tâm hoạt động trong lĩnh vực đào tạo tiếng Anh và luyện thi IELTS với nhiều chương trình học được thiết kế theo từng trình độ, từ cơ bản đến nâng cao. Hiện nay, hệ thống đã phát triển với <strong class="text-[#C8102E]">14 cơ sở đào tạo</strong>.
                                </blockquote>
                            </div>

                            <div class="lg:col-span-2 grid grid-cols-2 gap-4">
                                <div class="col-span-2 rounded-2xl bg-gradient-to-br from-[#C8102E] to-[#8E0B20] text-white p-6 relative overflow-hidden">
                                    <svg class="absolute -right-3 -bottom-4 w-28 h-28 text-white/10" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2L6.5 10h3L5 17h5.5v4h3v-4H19l-4.5-7h3L12 2z"/></svg>
                                    <div class="text-6xl font-extrabold leading-none">14</div>
                                    <div class="mt-2 font-semibold">Cơ sở đào tạo</div>
                                    <div class="text-sm text-white/75">trên toàn hệ thống IELTS Arena</div>
                                </div>
                                <div class="rounded-2xl border border-slate-100 bg-[#F8FAFC] p-5">
                                    <div class="w-10 h-10 rounded-xl bg-[#165B33]/10 text-[#165B33] flex items-center justify-center">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                    </div>
                                    <div class="mt-3 text-sm font-bold text-slate-900">Lạc Hồng Group</div>
                                    <div class="text-xs text-slate-500">Thành viên tập đoàn</div>
                                </div>
                                <div class="rounded-2xl border border-slate-100 bg-[#F8FAFC] p-5">
                                    <div class="w-10 h-10 rounded-xl bg-[#D4AF37]/15 text-[#B8962E] flex items-center justify-center">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                    </div>
                                    <div class="mt-3 text-sm font-bold text-slate-900">Cơ bản → Nâng cao</div>
                                    <div class="text-xs text-slate-500">Chương trình theo trình độ</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ================= LỘ TRÌNH ================= --}}
            <section id="lo-trinh" class="py-20 sm:py-24">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="text-center max-w-2xl mx-auto">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#165B33]">Lộ trình học tập</p>
                        <h2 class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900">Từ cơ bản đến nâng cao, <span class="text-[#C8102E]">từng bước vững chắc</span></h2>
                        <p class="mt-3 text-slate-500">Mỗi chương trình được thiết kế theo trình độ để học viên tiến bộ đều đặn – như những món quà được mở dần trong mùa lễ hội.</p>
                        <div class="mt-4 max-w-xs mx-auto">@include('partials.xmas.lights')</div>
                    </div>

                    @php
                        $tracks = [
                            ['step' => '01', 'title' => 'Cơ bản', 'desc' => 'Xây nền tảng ngữ pháp, từ vựng và phát âm; làm quen với cấu trúc bài thi IELTS.', 'icon' => '🎄', 'tone' => 'from-[#165B33] to-[#0f4426]'],
                            ['step' => '02', 'title' => 'Trung cấp', 'desc' => 'Phát triển đồng đều 4 kỹ năng Nghe – Nói – Đọc – Viết với chiến lược làm bài hiệu quả.', 'icon' => '🎁', 'tone' => 'from-[#C8102E] to-[#8E0B20]'],
                            ['step' => '03', 'title' => 'Nâng cao', 'desc' => 'Luyện đề chuyên sâu, chữa bài chi tiết và tối ưu band điểm mục tiêu.', 'icon' => '⭐', 'tone' => 'from-[#D4AF37] to-[#A8861F]'],
                        ];
                    @endphp

                    <div class="mt-12 grid md:grid-cols-3 gap-6">
                        @foreach ($tracks as $track)
                            <article class="xmas-card p-7 overflow-hidden">
                                <div class="absolute -top-10 -right-10 w-32 h-32 rounded-full bg-red-50" aria-hidden="true"></div>
                                <div class="relative flex items-center justify-between">
                                    <div class="w-14 h-14 rounded-2xl bg-gradient-to-br {{ $track['tone'] }} flex items-center justify-center text-2xl shadow-lg">{{ $track['icon'] }}</div>
                                    <span class="text-4xl font-extrabold text-slate-100">{{ $track['step'] }}</span>
                                </div>
                                <h3 class="relative mt-5 text-xl font-bold text-slate-900">Lộ trình {{ $track['title'] }}</h3>
                                <p class="relative mt-2 text-sm text-slate-500 leading-relaxed">{{ $track['desc'] }}</p>
                                <div class="relative mt-5 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-gradient-to-r from-[#C8102E] to-[#D4AF37]" style="width: {{ 33 * (int) $track['step'] + 1 }}%"></div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- ================= TÍNH NĂNG LMS ================= --}}
            <section id="lms" class="py-20 sm:py-24 bg-[#F8FAFC] border-y border-slate-100">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="text-center max-w-2xl mx-auto">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#165B33]">Hệ thống LMS</p>
                        <h2 class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900">Mọi thứ bạn cần để <span class="text-[#C8102E]">học tốt mỗi ngày</span></h2>
                    </div>

                    @php
                        $features = [
                            ['title' => 'Lớp học & tài liệu', 'desc' => 'Truy cập tài liệu lớp học mọi lúc, mọi nơi.', 'path' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
                            ['title' => 'Bài tập & đề thi', 'desc' => 'Làm bài trực tuyến, có tính giờ như thi thật.', 'path' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
                            ['title' => 'Phản hồi giáo viên', 'desc' => 'Nhận chấm điểm và nhận xét chi tiết.', 'path' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z'],
                            ['title' => 'Theo dõi tiến độ', 'desc' => 'Xem kết quả tổng kết và chuyên cần.', 'path' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                        ];
                    @endphp

                    <div class="mt-12 grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        @foreach ($features as $i => $feature)
                            <div class="xmas-card p-6">
                                <div class="w-12 h-12 rounded-xl flex items-center justify-center {{ $i % 2 === 0 ? 'bg-red-50 text-[#C8102E]' : 'bg-[#165B33]/10 text-[#165B33]' }}">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $feature['path'] }}"/></svg>
                                </div>
                                <h3 class="mt-4 font-bold text-slate-900">{{ $feature['title'] }}</h3>
                                <p class="mt-1 text-sm text-slate-500">{{ $feature['desc'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- ================= CTA ================= --}}
            <section class="py-20">
                <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-[#C8102E] to-[#8E0B20] px-6 py-12 sm:px-12 text-center text-white shadow-2xl shadow-red-200">
                        <div class="absolute inset-0 pointer-events-none opacity-[0.08]" style="background-image: radial-gradient(#fff 1.5px, transparent 1.5px); background-size: 20px 20px;" aria-hidden="true"></div>
                        <p class="relative font-xmas text-3xl sm:text-4xl text-[#FDE68A]">Season's Greetings</p>
                        <h2 class="relative mt-2 text-2xl sm:text-3xl font-extrabold">Món quà Giáng sinh tuyệt nhất là band điểm mơ ước!</h2>
                        <p class="relative mt-3 text-white/85 max-w-xl mx-auto">Đăng nhập để tiếp tục hành trình chinh phục IELTS cùng giáo viên và bạn học tại IELTS Arena.</p>
                        @if (Route::has('login'))
                            <div class="relative mt-7">
                                @auth
                                    <a href="{{ url('/dashboard') }}" class="inline-flex items-center gap-2 px-8 py-3.5 rounded-full bg-white text-[#C8102E] font-bold hover:bg-red-50 transition-colors">🎄 Vào Dashboard</a>
                                @else
                                    <a href="{{ route('login') }}" class="inline-flex items-center gap-2 px-8 py-3.5 rounded-full bg-white text-[#C8102E] font-bold hover:bg-red-50 transition-colors">🎄 Đăng nhập ngay</a>
                                @endauth
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        </main>

        {{-- ================= FOOTER ================= --}}
        <footer class="bg-slate-900 text-slate-400">
            <div class="xmas-candy-stripe"></div>
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 flex flex-col md:flex-row items-center justify-between gap-4 text-sm">
                <div class="text-center md:text-left">
                    <div class="text-lg font-extrabold tracking-[0.18em] text-white">ARENA</div>
                    <div class="mt-1">Công ty Cổ phần Giáo dục Quốc tế IELTS Arena · Thành viên Tập đoàn Lạc Hồng</div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-[#D4AF37]">❄</span> © {{ date('Y') }} IELTS Arena LMS · Giáng sinh an lành
                </div>
            </div>
        </footer>
    </body>
</html>
