@extends('layouts.app')
{{-- [M4 - Người 4] 2.1.15 Kết quả tổng kết (chỉ xem) cho Giảng viên. --}}

@section('title', 'Kết quả tổng kết - Giảng viên')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-800">KẾT QUẢ TỔNG KẾT KHÓA HỌC - {{ $class->class_name }}</h2>
            <p class="text-xs text-slate-500 mt-1">
                Khóa học: <strong class="text-slate-700">{{ $class->course->name ?? 'N/A' }}</strong>
                | Trạng thái lớp: <x-badge :status="$class->status" />
            </p>
        </div>

        <div>
            @if ($approved)
                <x-button :href="route('teacher.classroom.summary.dashboard', $class)" variant="primary">
                    Xem Dashboard tổng hợp kết quả học tập
                </x-button>
            @else
                <x-button variant="secondary" disabled title="Chỉ xem được Dashboard sau khi Trợ lý phê duyệt tổng kết">
                    Xem Dashboard tổng hợp kết quả học tập
                </x-button>
            @endif
        </div>
    </div>

    <x-card :accent="true">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Mục tiêu đầu ra khóa học</div>
                <div class="text-sm text-slate-700">
                    Overall mục tiêu:
                    <strong class="text-[#C8102E] text-base">
                        {{ $courseTargets['overall'] !== null ? number_format($courseTargets['overall'], 1) : 'Chưa thiết lập' }}
                    </strong>
                    @if (! empty($courseTargets['skills']))
                        <span class="mx-2 text-slate-300">|</span>
                        @foreach ($courseTargets['skills'] as $skillInfo)
                            <span class="inline-block mr-2 text-xs text-slate-600">
                                {{ $skillInfo['label'] }}: <strong>{{ number_format($skillInfo['target'], 1) }}</strong>
                            </span>
                        @endforeach
                    @endif
                </div>
            </div>
            <div class="text-xs text-slate-500">
                Giảng viên chỉ có quyền xem kết quả tổng kết; Trợ lý lớp học thực hiện phê duyệt.
            </div>
        </div>
    </x-card>

    @if ($approved)
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            Kết quả tổng kết đã được phê duyệt. Bạn có thể truy cập Dashboard tổng hợp kết quả học tập của lớp.
        </div>
    @else
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <div class="font-bold">Kết quả tổng kết chưa được Trợ lý lớp học phê duyệt.</div>
            @if ($blockingReasons)
                <ul class="list-disc pl-5 mt-1 space-y-0.5">
                    @foreach ($blockingReasons as $reason)
                        <li>{{ $reason }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    @include('ta.classes._summary_table', ['rows' => $rows, 'showSkills' => true])
</div>
@endsection
