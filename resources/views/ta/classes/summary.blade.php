@extends('layouts.app')
{{-- [M4 - Người 4] 2.1.15 Kết quả tổng kết và Phê duyệt của Trợ lý lớp học. --}}

@section('title', 'Kết quả tổng kết - TA')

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

        <div class="flex flex-wrap items-center gap-2">
            @if ($approved)
                <x-button :href="route('ta.classes.summary.dashboard', $class)" variant="primary">
                    Xem Dashboard tổng hợp kết quả học tập
                </x-button>
            @else
                <x-button variant="secondary" disabled title="Chỉ xem được Dashboard sau khi phê duyệt tổng kết">
                    Xem Dashboard tổng hợp kết quả học tập
                </x-button>

                @if ($blockingReasons)
                    <x-button variant="success" disabled>Phê duyệt</x-button>
                @else
                    <x-confirm-modal
                        :action="route('ta.classes.summary.approve', $class)"
                        method="POST"
                        title="Xác nhận phê duyệt tổng kết"
                        message="Bạn có chắc chắn muốn phê duyệt tổng kết lớp học này? Lớp sẽ chuyển sang trạng thái Đã kết thúc, khóa chỉnh sửa điểm số, chuyên cần và gửi thông báo đến học viên."
                        confirm-text="Đồng ý"
                        cancel-text="Hủy"
                        variant="success"
                    >
                        <x-slot:trigger>
                            <x-button variant="success">Phê duyệt</x-button>
                        </x-slot:trigger>
                    </x-confirm-modal>
                @endif
            @endif
        </div>
    </div>

    <x-card :accent="true">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Mục tiêu đầu ra khóa học</div>
                <div class="text-sm text-slate-700">
                    Overall mục tiêu:
                    <strong class="text-[#990000] text-base">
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
                Điều kiện đảm bảo: nghỉ &lt; {{ config('lms.violation_absent', 5) }} buổi và thiếu &lt; {{ config('lms.violation_missing', 9) }} bài. Chỉ xét học viên khác Bảo lưu và Hủy.
            </div>
        </div>
    </x-card>

    @if ($approved)
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            Đã phê duyệt tổng kết. Lớp học đã chuyển sang trạng thái Đã kết thúc và khóa chỉnh sửa điểm số, chuyên cần, kết quả học tập.
        </div>
    @elseif ($blockingReasons)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <div class="font-bold mb-1">Dữ liệu chưa đầy đủ, chưa thể phê duyệt:</div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($blockingReasons as $reason)
                    <li>{{ $reason }}</li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
            Dữ liệu lớp học đã đầy đủ. Trợ lý lớp học có thể kiểm tra kết quả và nhấn nút <strong>Phê duyệt</strong>.
        </div>
    @endif

    @include('ta.classes._summary_table', ['rows' => $rows])
</div>
@endsection
