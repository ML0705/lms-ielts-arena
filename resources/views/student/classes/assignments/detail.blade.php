@extends('layouts.app')

@section('title', 'Không gian bài tập')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-button :href="route('student.classes.show', $class->id)" variant="outline" size="sm">
            ← Quay lại danh sách bài tập
        </x-button>
        <span class="text-xs text-slate-500 font-medium">Workspace học viên</span>
    </div>

    <x-card :accent="true">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
            <div class="md:col-span-7">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Tên bài tập / Đề thi</div>
                <h2 class="text-xl font-bold text-slate-800 mt-1 mb-2">{{ $distribution->assignment->title }}</h2>
                <p class="text-sm text-slate-500">
                    Học viên thực hiện: <strong class="text-slate-800">{{ Auth::user()->name }}</strong>
                </p>
            </div>
            <div class="md:col-span-5 md:border-l md:border-slate-200 md:pl-6">
                <ul class="space-y-1.5 text-sm text-slate-600">
                    <li>Thời gian làm bài: <strong class="text-slate-800">{{ $distribution->duration_minutes ? $distribution->duration_minutes . ' phút' : 'Không giới hạn' }}</strong></li>
                    <li>Thời gian mở: <strong class="text-slate-800">{{ $distribution->open_time ? $distribution->open_time->format('H:i - d/m/Y') : 'Bất cứ lúc nào' }}</strong></li>
                    <li>Thời gian đóng: <strong class="text-slate-800">{{ $distribution->close_time ? $distribution->close_time->format('H:i - d/m/Y') : 'Không đóng' }}</strong></li>
                    <li>Giới hạn số lần làm: <strong class="text-slate-800">{{ $submissions->count() }} / {{ $distribution->max_attempts }} lượt</strong></li>
                </ul>
            </div>
        </div>
    </x-card>

    <x-card title="LỊCH SỬ CÁC LẦN NỘP BÀI" :padding="false">
        <x-table :headers="[
            ['label' => 'Lần làm', 'class' => 'text-center w-20'],
            ['label' => 'Ngày giờ nộp bài', 'class' => 'text-center'],
            ['label' => 'Listening', 'class' => 'text-center'],
            ['label' => 'Reading', 'class' => 'text-center'],
            ['label' => 'Writing', 'class' => 'text-center'],
            ['label' => 'Speaking', 'class' => 'text-center'],
            ['label' => 'Overall Score', 'class' => 'text-center'],
            ['label' => 'Trạng thái', 'class' => 'text-center'],
            ['label' => 'Chi tiết', 'class' => 'text-center'],
        ]">
            @forelse($submissions as $sub)
                <tr class="hover:bg-slate-50">
                    <td class="px-3 py-3 text-center font-bold text-slate-800">{{ $sub->attempt_number }}</td>
                    <td class="px-3 py-3 text-center text-xs text-slate-500">
                        {{ $sub->submission_time ? $sub->submission_time->format('H:i:s d/m/Y') : $sub->created_at->format('H:i:s d/m/Y') }}
                    </td>
                    <td class="px-3 py-3 text-center bg-slate-50 font-medium">{{ $sub->listening_grade !== null ? number_format($sub->listening_grade, 1) : '---' }}</td>
                    <td class="px-3 py-3 text-center bg-slate-50 font-medium">{{ $sub->reading_grade !== null ? number_format($sub->reading_grade, 1) : '---' }}</td>
                    <td class="px-3 py-3 text-center bg-slate-50 font-medium">{{ $sub->writing_grade !== null ? number_format($sub->writing_grade, 1) : '---' }}</td>
                    <td class="px-3 py-3 text-center bg-slate-50 font-medium">{{ $sub->speaking_grade !== null ? number_format($sub->speaking_grade, 1) : '---' }}</td>
                    <td class="px-3 py-3 text-center bg-sky-50 font-bold text-sky-700">
                        {{ $sub->total_grade !== null ? number_format($sub->total_grade, 1) : '---' }}
                    </td>
                    <td class="px-3 py-3 text-center">
                        @if($sub->status === 'graded')
                            <x-badge status="graded">Đã chấm điểm</x-badge>
                        @else
                            <x-badge status="submitted">Chờ chấm điểm</x-badge>
                        @endif
                    </td>
                    <td class="px-3 py-3 text-center">
                        @if($distribution->close_time && now()->gt($distribution->close_time))
                            <x-button :href="route('student.classes.assignments.submissions.show', [$class->id, $distribution->id, $sub->id])" variant="outline-primary" size="xs">
                                Xem chi tiết
                            </x-button>
                        @else
                            <x-button variant="secondary" size="xs" disabled>Chỉ xem được khi hết hạn</x-button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="px-4 py-8 text-center text-slate-500">Bạn chưa thực hiện lượt làm bài nào cho bài tập này.</td>
                </tr>
            @endforelse
        </x-table>
    </x-card>

    <x-card class="bg-slate-50 text-center">
        @if($buttonState['status'] === 'disabled')
            <p class="text-sm font-medium text-red-600 mb-3">
                Bạn không đủ điều kiện thực hiện làm bài: Điều kiện thời gian hoặc giới hạn lượt.
            </p>
            <x-button variant="secondary" size="lg" disabled>
                {{ $buttonState['text'] }}
            </x-button>
        @else
            <p class="text-sm font-medium text-emerald-600 mb-3">
                Bạn đủ điều kiện thực hiện làm bài. Vui lòng bấm nút bên dưới để bắt đầu.
            </p>
            <x-button :href="$buttonState['link']" variant="primary" size="lg">
                {{ $buttonState['text'] }}
            </x-button>
        @endif
    </x-card>
</div>
@endsection
