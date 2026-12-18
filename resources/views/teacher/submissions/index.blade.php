@extends('layouts.app')

@section('title', 'Danh sách bài nộp')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-800">Quản lý bài nộp học viên</h2>
            <p class="text-sm text-slate-500 mt-0.5">
                Bài tập: <strong class="text-slate-800">{{ $distribution->assignment->title }}</strong>
                | Buổi học: <strong class="text-sky-700">Ngày {{ $distribution->lessonSession ? \Carbon\Carbon::parse($distribution->lessonSession->lesson_date)->format('d/m/Y') : '---' }}</strong>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <x-card class="px-4 py-2 text-center" :padding="false">
                <div class="px-5 py-2.5">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Chờ chấm</div>
                    <div class="text-2xl font-extrabold text-amber-600 font-mono">{{ $pendingCount }}</div>
                </div>
            </x-card>
            <x-card class="px-4 py-2 text-center" :padding="false">
                <div class="px-5 py-2.5">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Tổng số bài nộp</div>
                    <div class="text-2xl font-extrabold text-[#C8102E] font-mono">{{ $totalSubmissions }}</div>
                </div>
            </x-card>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <x-button :href="route('teacher.submissions.index', [$class->id, $distribution->id])" :variant="$statusFilter === 'all' ? 'primary' : 'outline'" size="sm">
                Tất cả ({{ $totalSubmissions }})
            </x-button>
            <x-button :href="route('teacher.submissions.index', [$class->id, $distribution->id, 'status' => 'pending'])" :variant="$statusFilter === 'pending' ? 'primary' : 'outline'" size="sm">
                Chờ chấm ({{ $pendingCount }})
            </x-button>
            <x-button :href="route('teacher.submissions.index', [$class->id, $distribution->id, 'status' => 'graded'])" :variant="$statusFilter === 'graded' ? 'primary' : 'outline'" size="sm">
                Đã chấm ({{ $gradedCount }})
            </x-button>
            <x-button :href="route('teacher.submissions.index', [$class->id, $distribution->id, 'status' => 'not_submitted'])" :variant="$statusFilter === 'not_submitted' ? 'primary' : 'outline'" size="sm">
                Chưa nộp ({{ $notSubmittedCount }})
            </x-button>
        </div>

        <x-button :href="route('teacher.assignments.index', $class->id)" variant="outline" size="sm">
            ← Danh sách bài tập
        </x-button>
    </div>

    @if ($statusFilter === 'not_submitted')
    <x-table :headers="[
        ['label' => 'STT', 'class' => 'text-center w-16'],
        ['label' => 'Mã học viên', 'class' => 'text-center'],
        ['label' => 'Tên học viên', 'class' => 'text-left'],
        ['label' => 'Email', 'class' => 'text-left'],
        ['label' => 'Trạng thái', 'class' => 'text-center'],
    ]">
        @forelse ($notSubmitted as $index => $item)
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center font-medium text-slate-500">{{ $index + 1 }}</td>
                <td class="px-4 py-3 text-center">{{ $item->user->id }}</td>
                <td class="px-4 py-3 font-bold text-slate-800">{{ $item->user->name }}</td>
                <td class="px-4 py-3 text-slate-600">{{ $item->user->email }}</td>
                <td class="px-4 py-3 text-center">
                    <x-badge :variant="match ($item->state) { 'Quá hạn' => 'danger', 'Chưa nộp' => 'gray', default => 'warning' }">{{ $item->state }}</x-badge>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                    Tất cả học viên trong lớp đã nộp bài.
                </td>
            </tr>
        @endforelse
    </x-table>
    @else
    <x-table :headers="[
        ['label' => 'STT', 'class' => 'text-center w-16'],
        ['label' => 'Mã học viên', 'class' => 'text-center'],
        ['label' => 'Tên học viên', 'class' => 'text-left'],
        ['label' => 'Lần nộp', 'class' => 'text-center'],
        ['label' => 'Thời gian nộp', 'class' => 'text-center'],
        ['label' => 'Trạng thái', 'class' => 'text-center'],
        ['label' => 'Điểm (Overall)', 'class' => 'text-center'],
        ['label' => 'Hành động', 'class' => 'text-right'],
    ]">
        @forelse($submissions as $index => $sub)
            @php
                $meta = $feedbackMeta[$sub->id] ?? ['has_feedback' => false, 'has_unread' => false];
                $isGraded = in_array($sub->status, ['graded', 'Đã chấm'], true);
            @endphp
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center font-medium text-slate-500">{{ $index + 1 }}</td>
                <td class="px-4 py-3 text-center">{{ $sub->user->id }}</td>
                <td class="px-4 py-3 font-bold text-slate-800">{{ $sub->user->name }}</td>
                <td class="px-4 py-3 text-center text-slate-600">#{{ $sub->attempt_number }}</td>
                <td class="px-4 py-3 text-center text-xs text-slate-500">
                    <div>{{ $sub->submission_time ? \Carbon\Carbon::parse($sub->submission_time)->format('H:i:s d/m/Y') : '---' }}</div>
                    @if ($sub->submit_method)
                        <div class="text-[11px] text-slate-400">{{ $sub->submit_method }}</div>
                    @endif
                </td>
                <td class="px-4 py-3 text-center">
                    @if($isGraded)
                        <x-badge status="graded">Đã chấm</x-badge>
                    @else
                        <x-badge status="submitted">Chờ chấm</x-badge>
                    @endif
                </td>
                <td class="px-4 py-3 text-center font-bold text-sky-700">
                    {{ $sub->total_grade !== null ? number_format($sub->total_grade, 1) : '—' }}
                </td>
                <td class="px-4 py-3 text-right">
                    <div class="inline-flex items-center justify-end gap-2">
                        @if($meta['has_feedback'])
                            <div class="relative inline-block">
                                <x-button :href="route('teacher.submissions.feedback', [$class->id, $sub->id])" variant="warning" size="xs">
                                    Phản hồi
                                </x-button>
                                @if($meta['has_unread'])
                                    <span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-red-600 ring-2 ring-white"></span>
                                @endif
                            </div>
                        @endif

                        <x-button
                            :href="route('teacher.submissions.grade', [$class->id, $sub->id])"
                            :variant="$isGraded ? 'outline' : 'danger'"
                            size="xs"
                        >
                            {{ $isClassEnded ? 'Xem bài nộp' : ($isGraded ? 'Xem / Sửa điểm' : 'Chấm bài') }}
                        </x-button>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="px-4 py-10 text-center text-slate-500">
                    Không có bài nộp nào phù hợp bộ lọc hiện tại.
                </td>
            </tr>
        @endforelse
    </x-table>
    @endif
</div>
@endsection
