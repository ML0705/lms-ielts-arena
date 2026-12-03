@extends('layouts.app')

@section('title', 'Danh sách bài nộp')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-800">Quản lý bài nộp học viên</h2>
            <p class="text-sm text-slate-500 mt-0.5">
                Bài tập: <strong class="text-slate-800">{{ $distribution->assignment->title }}</strong>
                | Buổi học: <strong class="text-sky-700">Ngày {{ \Carbon\Carbon::parse($distribution->lessonSession->lesson_date)->format('d/m/Y') }}</strong>
            </p>
        </div>

        <x-card class="px-4 py-2 text-center" :padding="false">
            <div class="px-5 py-2.5">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Tổng số bài nộp</div>
                <div class="text-2xl font-extrabold text-[#990000] font-mono">{{ $totalSubmissions }}</div>
            </div>
        </x-card>
    </div>

    <x-table :headers="[
        ['label' => 'STT', 'class' => 'text-center w-16'],
        ['label' => 'Mã học viên', 'class' => 'text-center'],
        ['label' => 'Tên học viên', 'class' => 'text-left'],
        ['label' => 'Buổi học giao', 'class' => 'text-center'],
        ['label' => 'Thời gian nộp', 'class' => 'text-center'],
        ['label' => 'Trạng thái', 'class' => 'text-center'],
        ['label' => 'Điểm (Overall)', 'class' => 'text-center'],
        ['label' => 'Hành động', 'class' => 'text-right'],
    ]">
        @forelse($submissions as $index => $sub)
            @php
                $hasStudentFeedback = \App\Models\Feedback::where('submission_id', $sub->id)->exists();
                $hasUnreadFeedback = \App\Models\Feedback::where('submission_id', $sub->id)
                    ->where('user_id', $sub->user_id)
                    ->where('is_read', 0)
                    ->exists();
            @endphp
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center font-medium text-slate-500">{{ $index + 1 }}</td>
                <td class="px-4 py-3 text-center">{{ $sub->user->id }}</td>
                <td class="px-4 py-3 font-bold text-slate-800">{{ $sub->user->name }}</td>
                <td class="px-4 py-3 text-center text-slate-600">
                    {{ \Carbon\Carbon::parse($distribution->lessonSession->lesson_date)->format('d/m/Y') }}
                </td>
                <td class="px-4 py-3 text-center text-xs text-slate-500">
                    {{ \Carbon\Carbon::parse($sub->submission_time)->format('H:i:s d/m/Y') }}
                </td>
                <td class="px-4 py-3 text-center">
                    @if($sub->status === 'graded')
                        <x-badge status="graded">Đã chấm</x-badge>
                    @else
                        <x-badge status="submitted">Chưa chấm</x-badge>
                    @endif
                </td>
                <td class="px-4 py-3 text-center font-bold text-sky-700">
                    {{ $sub->total_grade !== null ? number_format($sub->total_grade, 1) : '—' }}
                </td>
                <td class="px-4 py-3 text-right">
                    <div class="inline-flex items-center justify-end gap-2">
                        @if($hasStudentFeedback)
                            <div class="relative inline-block">
                                <x-button :href="route('teacher.submissions.feedback', [$class->id, $sub->id])" variant="warning" size="xs">
                                    Phản hồi
                                </x-button>
                                @if($hasUnreadFeedback)
                                    <span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-red-600 ring-2 ring-white"></span>
                                @endif
                            </div>
                        @endif

                        <x-button
                            :href="route('teacher.submissions.grade', [$class->id, $sub->id])"
                            :variant="$sub->status === 'graded' ? 'outline' : 'danger'"
                            size="xs"
                        >
                            Chấm bài
                        </x-button>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="px-4 py-10 text-center text-slate-500">
                    Hiện tại chưa có học viên nào nộp bài cho đợt giao bài này.
                </td>
            </tr>
        @endforelse
    </x-table>
</div>
@endsection
