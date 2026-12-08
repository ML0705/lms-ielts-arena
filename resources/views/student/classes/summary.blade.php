@extends('layouts.app')
{{-- [M4 - Người 4] 2.1.15 Kết quả tổng kết khóa học cho Học viên. --}}

@section('title', 'Kết quả tổng kết khóa học')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-800">KẾT QUẢ TỔNG KẾT KHÓA HỌC</h2>
            <p class="text-xs font-semibold text-slate-500 mt-0.5">
                Lớp học: {{ $class->class_name }} | Khóa học: {{ $class->course->name ?? 'N/A' }}
            </p>
        </div>

        @if ($approved && $row)
            <x-button :href="route('student.classes.summary.dashboard', $class)" variant="primary">
                Xem Dashboard học tập cá nhân
            </x-button>
        @endif
    </div>

    @if ($approved)
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            Kết quả tổng kết khóa học đã được Trợ lý lớp học phê duyệt.
            @if ($row?->approved_date)
                (Ngày duyệt: {{ \Illuminate\Support\Carbon::parse($row->approved_date)->format('d/m/Y') }})
            @endif
        </div>
    @else
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Kết quả tổng kết chưa được phê duyệt. Hệ thống đang hiển thị dữ liệu học tập hiện có đến thời điểm hiện tại.
        </div>
    @endif

    @if (! $row)
        <x-card class="text-center py-8">
            <p class="text-sm text-slate-600">Chưa có dữ liệu tổng kết cho học viên trong lớp học này.</p>
        </x-card>
    @else
        <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
            <div class="md:col-span-4">
                <x-card class="h-full text-center">
                    <div class="w-16 h-16 mx-auto mb-3 rounded-full bg-[#990000] text-white flex items-center justify-center text-xl font-bold">
                        {{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}
                    </div>
                    <h3 class="text-lg font-bold text-slate-800">{{ $student->name }}</h3>
                    <p class="text-xs text-slate-500 mb-3">{{ $student->email }}</p>

                    <div class="mb-4">
                        <x-badge :status="$row->status" />
                    </div>

                    <hr class="border-slate-200 my-4">

                    <div class="space-y-3 text-sm">
                        <div>
                            <div class="text-xs font-bold uppercase text-slate-500 mb-1">Trạng thái đảm bảo đầu ra</div>
                            <x-badge :variant="$row->guarantee === \App\Services\OutputEvaluationService::GUARANTEED ? 'success' : 'danger'">
                                {{ $row->guarantee }}
                            </x-badge>
                        </div>

                        <div>
                            <div class="text-xs font-bold uppercase text-slate-500 mb-1">
                                Kết quả đầu ra {{ $approved ? '' : '(Tạm tính)' }}
                            </div>
                            <x-badge :status="$row->outcome" />
                        </div>
                    </div>
                </x-card>
            </div>

            <div class="md:col-span-8">
                <x-card title="CHI TIẾT KẾT QUẢ HỌC TẬP" class="h-full">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50">
                            <div class="text-[11px] font-bold uppercase text-slate-500">Điểm giữa khóa (Overall)</div>
                            <div class="text-2xl font-extrabold text-slate-800 mt-1">
                                {{ $row->midterm !== null ? number_format($row->midterm, 1) : '—' }}
                            </div>
                        </div>

                        <div class="p-4 rounded-xl border border-amber-200 bg-amber-50">
                            <div class="text-[11px] font-bold uppercase text-slate-500">Điểm cuối khóa (Overall)</div>
                            <div class="text-2xl font-extrabold text-[#990000] mt-1">
                                {{ $row->final !== null ? number_format($row->final, 1) : '—' }}
                            </div>
                        </div>

                        <div class="p-4 rounded-xl border border-red-200 bg-red-50">
                            <div class="text-[11px] font-bold uppercase text-slate-500">Tổng số buổi nghỉ</div>
                            <div class="text-2xl font-bold mt-1 {{ $row->total_absent >= $absentLimit ? 'text-red-700' : 'text-slate-800' }}">
                                {{ $row->total_absent }} buổi
                            </div>
                            <div class="text-xs text-slate-500 mt-1">Ngưỡng vi phạm: &ge; {{ $absentLimit }} buổi</div>
                        </div>

                        <div class="p-4 rounded-xl border border-amber-200 bg-amber-50/60">
                            <div class="text-[11px] font-bold uppercase text-slate-500">Tổng số bài tập thiếu</div>
                            <div class="text-2xl font-bold mt-1 {{ $row->total_missing >= $missingLimit ? 'text-red-700' : 'text-slate-800' }}">
                                {{ $row->total_missing }} bài
                            </div>
                            <div class="text-xs text-slate-500 mt-1">Ngưỡng vi phạm: &ge; {{ $missingLimit }} bài</div>
                        </div>
                    </div>

                    <div class="mt-5 p-4 rounded-lg bg-slate-50 border-l-4 border-l-[#990000]">
                        <h4 class="text-xs font-bold text-slate-800 mb-1.5">Mục tiêu đầu ra khóa học &amp; Quy chế:</h4>
                        <ul class="list-disc pl-4 space-y-1 text-xs text-slate-600">
                            <li>
                                Mục tiêu Overall của khóa học:
                                <strong>{{ $courseTargets['overall'] !== null ? number_format($courseTargets['overall'], 1) : 'Chưa thiết lập' }}</strong>
                                @if (! empty($courseTargets['skills']))
                                    (
                                    @foreach ($courseTargets['skills'] as $skillInfo)
                                        {{ $skillInfo['label'] }}: {{ number_format($skillInfo['target'], 1) }}{{ ! $loop->last ? ', ' : '' }}
                                    @endforeach
                                    )
                                @endif
                            </li>
                            <li>Đạt khi điểm cuối khóa Overall &ge; mục tiêu Overall của khóa học.</li>
                            <li>Nghỉ từ {{ $absentLimit }} buổi hoặc thiếu từ {{ $missingLimit }} bài trở lên sẽ xếp trạng thái <strong>Không được đảm bảo chất lượng đầu ra</strong>.</li>
                        </ul>
                    </div>
                </x-card>
            </div>
        </div>
    @endif
</div>
@endsection
