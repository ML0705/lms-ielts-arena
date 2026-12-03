@extends('layouts.app')

@section('title', 'Học viên - Trang chủ')

@section('content')
<div class="space-y-6">
    <div class="text-center">
        <h2 class="text-2xl font-bold text-[#990000]">BẢNG ĐIỀU KHIỂN HỌC VIÊN</h2>
        <p class="text-sm text-slate-500 mt-1">Học kỳ II - Năm học 2026 | Hôm nay là ngày {{ date('d/m/Y') }}</p>
    </div>

    @if(!empty($isAccountLocked))
        <div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900">
            Tài khoản của bạn đang bị khóa. Bạn chỉ xem được kết quả các lớp đã kết thúc
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-4">
        <form action="{{ route('student.dashboard') }}" method="GET" class="w-full sm:w-80">
            <x-form-input
                name="search"
                :value="request('search')"
                placeholder="Tìm nhanh tên lớp..."
            />
        </form>
        <div class="text-sm font-medium text-slate-600">
            Học viên: <span class="font-bold text-slate-800">{{ Auth::user()->name }}</span>
        </div>
    </div>

    <x-table :headers="[
        ['label' => 'STT', 'class' => 'text-center w-16'],
        ['label' => 'Tên lớp', 'class' => 'text-left'],
        ['label' => 'Số học viên', 'class' => 'text-center'],
        ['label' => 'Khóa học', 'class' => 'text-center'],
        ['label' => 'Trạng thái', 'class' => 'text-center'],
        ['label' => 'Hành động', 'class' => 'text-center'],
    ]">
        @forelse($classes as $key => $class)
            @php
                $memberStatus = $class->pivot?->status
                    ? \App\Enums\ClassMemberStatus::tryFrom($class->pivot->status)
                    : null;
                $isReserved = $memberStatus === \App\Enums\ClassMemberStatus::BaoLuu;
                $isFinished = (bool) $memberStatus?->isFinished();
            @endphp
            @continue($memberStatus === \App\Enums\ClassMemberStatus::Huy)
            <tr class="{{ $isReserved ? 'opacity-60 bg-slate-50' : 'hover:bg-slate-50' }}">
                <td class="px-4 py-3 text-center">{{ $key + 1 }}</td>
                <td class="px-4 py-3 font-semibold text-slate-800">{{ $class->class_name }}</td>
                <td class="px-4 py-3 text-center">{{ $class->students_count }}</td>
                <td class="px-4 py-3 text-center">{{ $class->course->name ?? '' }}</td>
                <td class="px-4 py-3 text-center">
                    @if($isReserved)
                        <x-badge status="Bảo lưu">Đang bảo lưu</x-badge>
                    @elseif($isFinished)
                        <x-badge :status="$memberStatus->value">Đã kết thúc</x-badge>
                    @else
                        <x-badge :status="$memberStatus?->value ?? $class->status" />
                    @endif
                </td>
                <td class="px-4 py-3 text-center">
                    @if($isReserved)
                        <x-button variant="secondary" size="xs" disabled>Chi tiết</x-button>
                    @elseif($isFinished)
                        <x-button :href="route('student.classes.show', $class->id)" variant="outline" size="xs">Chỉ xem</x-button>
                    @else
                        <x-button :href="route('student.classes.show', $class->id)" variant="primary" size="xs">Chi tiết</x-button>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-4 py-8 text-center text-slate-500">Bạn chưa được xếp vào lớp học nào.</td>
            </tr>
        @endforelse
    </x-table>
</div>
@endsection
