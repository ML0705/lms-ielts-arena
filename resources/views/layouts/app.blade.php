<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'Arena LMS'))</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-[#F8FAFC] text-slate-800 antialiased">
@php
    $currentUser = Auth::user();
    $role = $currentUser?->role;
    $classModel = isset($class) && is_object($class) ? $class : null;
    $unreadCount = $unreadNotificationCount ?? 0;

    $navLinkClass = fn (bool $active) => $active
        ? 'flex items-center gap-2.5 px-4 py-2.5 text-sm font-semibold rounded-xl bg-gradient-to-r from-[#C8102E] to-[#A00D25] text-white shadow-md shadow-red-200 border-l-4 border-[#D4AF37]'
        : 'flex items-center gap-2.5 px-4 py-2.5 text-sm font-medium rounded-xl text-slate-700 border-l-4 border-transparent hover:bg-red-50 hover:text-[#C8102E] transition-colors';

    // Tắt tuyết rơi khi học viên đang làm bài để tránh mất tập trung
    $showSnow = ! request()->routeIs('student.classes.assignments.take');
@endphp

<div x-data="{ sidebarOpen: false }" class="min-h-screen flex">
    {{-- Mobile backdrop --}}
    <div
        x-show="sidebarOpen"
        x-transition.opacity
        @click="sidebarOpen = false"
        class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"
        style="display: none;"
    ></div>

    {{-- Left Sidebar --}}
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed inset-y-0 left-0 z-40 w-64 shrink-0 bg-white border-r border-slate-200 flex flex-col transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
    >
        <div class="relative h-16 flex items-center justify-between px-6 bg-gradient-to-r from-[#C8102E] to-[#8E0B20] overflow-hidden">
            <div class="absolute inset-0 pointer-events-none opacity-[0.10]" style="background-image: radial-gradient(#fff 1.2px, transparent 1.2px); background-size: 14px 14px;" aria-hidden="true"></div>
            <a href="{{ route('dashboard') }}" class="relative xmas-logo xmas-logo--on-red text-2xl font-extrabold tracking-[0.18em] text-white ml-2 mt-1">
                @include('partials.xmas.hat')
                <span>ARENA</span>
            </a>
            <button type="button" @click="sidebarOpen = false" class="relative lg:hidden text-white/80 hover:text-white">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="xmas-candy-stripe"></div>

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
            @if ($role === 'admin')
                <a href="{{ route('admin.courses.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.courses.*', 'admin.classes.*')) }}">
                    Quản lý khóa học &amp; lớp
                </a>
                <a href="{{ route('admin.accounts.index') }}" class="{{ $navLinkClass(request()->routeIs('admin.accounts.*')) }}">
                    Quản lý tài khoản
                </a>
                <a href="{{ route('notifications.index') }}" class="{{ $navLinkClass(request()->routeIs('notifications.*')) }}">
                    Thông báo
                </a>
            @elseif ($role === 'ta')
                <a href="{{ route('ta.dashboard') }}" class="{{ $navLinkClass(request()->routeIs('ta.dashboard')) }}">
                    Trang chủ
                </a>
                <a href="{{ route('notifications.index') }}" class="{{ $navLinkClass(request()->routeIs('notifications.*')) }}">
                    Thông báo
                </a>

                @if ($classModel && request()->routeIs('ta.classes.*', 'ta.leave_requests.*'))
                    <div class="pt-4 mt-4 border-t border-dashed border-red-100 space-y-1">
                        <div class="px-4 pb-1 text-xs font-bold uppercase tracking-wider text-[#165B33] truncate" title="{{ $classModel->class_name }}">
                            Lớp: {{ $classModel->class_name }}
                        </div>
                        <a href="{{ route('ta.classes.attendance', $classModel->id) }}" class="{{ $navLinkClass(request()->routeIs('ta.classes.attendance*')) }}">
                            Điểm danh
                        </a>
                        <a href="{{ route('ta.classes.leave_requests', $classModel->id) }}" class="{{ $navLinkClass(request()->routeIs('ta.classes.leave_requests*')) }}">
                            Đơn xin nghỉ
                        </a>
                        <a href="{{ route('ta.classes.reservations.index', $classModel->id) }}" class="{{ $navLinkClass(request()->routeIs('ta.classes.reservations.*')) }}">
                            Học viên của lớp
                        </a>
                        <a href="{{ route('ta.classes.exam-scores.index', $classModel->id) }}" class="{{ $navLinkClass(request()->routeIs('ta.classes.exam-scores.*')) }}">
                            Điểm giữa / cuối khóa
                        </a>
                        <a href="{{ route('ta.classes.summary', $classModel->id) }}" class="{{ $navLinkClass(request()->routeIs('ta.classes.summary*')) }}">
                            Kết quả tổng kết
                        </a>
                    </div>
                @endif
            @elseif ($role === 'teacher')
                <a href="{{ route('teacher.dashboard') }}" class="{{ $navLinkClass(request()->routeIs('teacher.dashboard')) }}">
                    Trang chủ
                </a>
                <a href="{{ route('teacher.exams.index') }}" class="{{ $navLinkClass(request()->routeIs('teacher.exams.*', 'teacher.assignments.assign*')) }}">
                    Ngân hàng đề
                </a>
                <a href="{{ route('notifications.index') }}" class="{{ $navLinkClass(request()->routeIs('notifications.*')) }}">
                    Thông báo
                </a>

                @if ($classModel && request()->routeIs('teacher.classes.*', 'teacher.classroom.*', 'teacher.materials.*', 'teacher.assignments.*', 'teacher.submissions.*'))
                    <div class="pt-4 mt-4 border-t border-dashed border-red-100 space-y-1">
                        <div class="px-4 pb-1 text-xs font-bold uppercase tracking-wider text-[#165B33] truncate" title="{{ $classModel->class_name }}">
                            Lớp: {{ $classModel->class_name }}
                        </div>
                        <a href="{{ route('teacher.classes.show', $classModel->id) }}" class="{{ $navLinkClass(request()->routeIs('teacher.classes.show')) }}">
                            Thông tin chung
                        </a>
                        <a href="{{ route('teacher.materials.index', ['class' => $classModel->id]) }}" class="{{ $navLinkClass(request()->routeIs('teacher.materials.*')) }}">
                            Tài liệu
                        </a>
                        <a href="{{ route('teacher.classroom.students', $classModel->id) }}" class="{{ $navLinkClass(request()->routeIs('teacher.classroom.students')) }}">
                            Danh sách học viên
                        </a>
                        <a href="{{ route('teacher.assignments.global_index', ['class_id' => $classModel->id]) }}" class="{{ $navLinkClass(request()->routeIs('teacher.assignments.global_index')) }}">
                            Giao bài
                        </a>
                        <a href="{{ route('teacher.assignments.index', $classModel->id) }}" class="{{ $navLinkClass(request()->routeIs('teacher.assignments.index', 'teacher.submissions.*')) }}">
                            Bài nộp
                        </a>
                        <a href="{{ route('teacher.classes.extensions.index', $classModel->id) }}" class="{{ $navLinkClass(request()->routeIs('teacher.classes.extensions.*')) }}">
                            Yêu cầu gia hạn
                        </a>
                        <a href="{{ route('teacher.classroom.summary', $classModel->id) }}" class="{{ $navLinkClass(request()->routeIs('teacher.classroom.summary')) }}">
                            Kết quả tổng kết
                        </a>
                    </div>
                @endif
            @elseif ($role === 'student')
                <a href="{{ route('student.dashboard') }}" class="{{ $navLinkClass(request()->routeIs('student.dashboard')) }}">
                    Danh sách lớp học
                </a>
                <a href="{{ route('student.leave_requests.index') }}" class="{{ $navLinkClass(request()->routeIs('student.leave_requests.*')) }}">
                    Quản lý đơn
                </a>
                <a href="{{ route('notifications.index') }}" class="{{ $navLinkClass(request()->routeIs('notifications.*')) }}">
                    Thông báo
                </a>

                @if ($classModel && request()->routeIs('student.classes.*'))
                    <div class="pt-4 mt-4 border-t border-dashed border-red-100 space-y-1">
                        <div class="px-4 pb-1 text-xs font-bold uppercase tracking-wider text-[#165B33] truncate" title="{{ $classModel->class_name }}">
                            Lớp: {{ $classModel->class_name }}
                        </div>
                        <a href="{{ route('student.classes.show', $classModel->id) }}" class="{{ $navLinkClass(request()->routeIs('student.classes.show', 'student.classes.assignments.*', 'student.classes.extensions.*')) }}">
                            Bài tập
                        </a>
                        <a href="{{ route('student.classes.materials', $classModel->id) }}" class="{{ $navLinkClass(request()->routeIs('student.classes.materials*')) }}">
                            Tài liệu
                        </a>
                        <a href="{{ route('student.classes.summary', $classModel->id) }}" class="{{ $navLinkClass(request()->routeIs('student.classes.summary*')) }}">
                            Kết quả tổng kết
                        </a>
                    </div>
                @endif
            @endif
        </nav>

        <div class="relative p-4 border-t border-slate-100 bg-gradient-to-b from-white to-red-50/60 overflow-hidden">
            <svg class="absolute right-3 bottom-2 w-14 h-14" viewBox="0 0 64 64" aria-hidden="true">
                <polygon points="32,6 16,30 24,30 12,46 52,46 40,30 48,30" fill="#165B33"/>
                <rect x="28" y="46" width="8" height="10" rx="1" fill="#7c4a1e"/>
                <path d="M32 1 l2 4 4.5 .7 -3.2 3.1 .8 4.4 -4.1 -2.1 -4.1 2.1 .8 -4.4 -3.2 -3.1 4.5 -.7z" fill="#D4AF37"/>
                <circle class="xmas-twinkle" cx="26" cy="26" r="2" fill="#C8102E"/>
                <circle class="xmas-twinkle" style="animation-delay:.8s" cx="38" cy="36" r="2" fill="#D4AF37"/>
                <circle class="xmas-twinkle" style="animation-delay:1.4s" cx="24" cy="40" r="2" fill="#ffffff"/>
            </svg>
            <div class="text-xs font-bold text-[#C8102E]">IELTS Arena LMS</div>
            <div class="text-[11px] text-slate-500">❄ Giáng sinh an lành</div>
        </div>
    </aside>

    {{-- Right Content Wrapper --}}
    <div class="flex-1 min-w-0 flex flex-col">
        {{-- Top Header --}}
        <header class="relative h-16 bg-white/95 backdrop-blur border-b border-slate-200 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4 sticky top-0 z-20">
            <div class="absolute left-0 right-0 -bottom-[18px] px-6 pointer-events-none hidden sm:block" aria-hidden="true">
                @include('partials.xmas.lights', ['lightsClass' => 'opacity-80'])
            </div>
            <div class="flex items-center gap-3 min-w-0">
                <button
                    type="button"
                    @click="sidebarOpen = true"
                    class="lg:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100"
                    aria-label="Mở menu"
                >
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                {{-- Tiêu đề trang chỉ dành cho trình đọc màn hình (đã có tiêu đề lớn trong nội dung) --}}
                <h1 class="sr-only">
                    @hasSection('header')
                        @yield('header')
                    @elseif(isset($header))
                        {{ $header }}
                    @else
                        @yield('title', 'Hệ thống quản lý học tập')
                    @endif
                </h1>

                {{-- Linh vật mèo Giáng sinh --}}
                <div class="flex items-center gap-2 min-w-0 select-none">
                    @include('partials.xmas.cat', ['catClass' => 'h-12 sm:h-14 w-auto shrink-0' . ($showSnow ? '' : ' xmas-cat--still')])
                    <span class="hidden sm:inline-flex items-center gap-1 px-3 py-1 rounded-full bg-red-50 border border-red-100 text-xs font-semibold text-[#C8102E] whitespace-nowrap">
                        {{ $role === 'student' ? 'Học chăm chỉ nhé!' : 'Chúc một ngày làm việc vui vẻ!' }} 🎄
                    </span>
                </div>
            </div>

            @auth
                <div class="flex items-center gap-4 shrink-0">
                    <a href="{{ route('notifications.index') }}" class="relative p-1.5 text-slate-500 hover:text-[#C8102E] transition-colors" title="Thông báo">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        @if ($unreadCount > 0)
                            <span class="absolute -top-1 -right-1 inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-bold leading-none text-white bg-red-600 rounded-full">
                                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                            </span>
                        @endif
                    </a>

                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 text-right group">
                        @if ($currentUser->avatar)
                            <img
                                src="{{ route('profile.avatar', ['v' => optional($currentUser->updated_at)->timestamp]) }}"
                                alt="{{ $currentUser->name }}"
                                class="w-9 h-9 rounded-full object-cover shrink-0 ring-2 ring-[#D4AF37]/70 ring-offset-1"
                            >
                        @else
                            <div class="w-9 h-9 rounded-full bg-gradient-to-br from-[#C8102E] to-[#8E0B20] text-white flex items-center justify-center font-bold text-sm shrink-0 ring-2 ring-[#D4AF37]/70 ring-offset-1">
                                {{ mb_strtoupper(mb_substr($currentUser->name, 0, 1)) }}
                            </div>
                        @endif
                        <div class="hidden sm:block leading-tight">
                            <div class="text-sm font-semibold text-slate-800 group-hover:text-[#C8102E]">{{ $currentUser->name }}</div>
                            <div class="text-xs text-slate-500">{{ $currentUser->role_text }}</div>
                        </div>
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 text-xs sm:text-sm font-semibold text-slate-700 hover:bg-red-50 hover:text-red-700 hover:border-red-300 transition-colors"
                        >
                            Đăng xuất
                        </button>
                    </form>
                </div>
            @endauth
        </header>

        {{-- Main Area --}}
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            {{-- Flash Messages --}}
            @if (session('success'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 flex items-start justify-between gap-3" role="alert">
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('warning'))
                <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 flex items-start justify-between gap-3" role="alert">
                    <span>{{ session('warning') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 flex items-start justify-between gap-3" role="alert">
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <div class="font-semibold mb-1">Vui lòng kiểm tra lại dữ liệu:</div>
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
            {{ $slot ?? '' }}
        </main>
    </div>
</div>

@if ($showSnow)
    @include('partials.xmas.snow', ['count' => 10, 'variant' => 'light'])
@endif

@stack('scripts')
</body>
</html>
