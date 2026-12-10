@extends('layouts.app')

@section('title', 'Bài tập lớp học')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-bold uppercase text-[#C8102E]">Danh sách bài tập được giao</h2>
        <x-badge variant="secondary">Tổng số: {{ $distributions->count() }} bài</x-badge>
    </div>

    <x-table :headers="[
        ['label' => 'STT', 'class' => 'text-center w-14'],
        ['label' => 'Buổi học', 'class' => 'text-center'],
        ['label' => 'Tên bài tập', 'class' => 'text-left'],
        ['label' => 'Loại bài tập', 'class' => 'text-center'],
        ['label' => 'Thời gian làm', 'class' => 'text-center'],
        ['label' => 'Thời gian mở', 'class' => 'text-center'],
        ['label' => 'Thời gian đóng', 'class' => 'text-center'],
        ['label' => 'Số lần làm bài', 'class' => 'text-center'],
        ['label' => 'Hành động', 'class' => 'text-center'],
    ]">
        @forelse($distributions as $index => $dist)
            <tr class="hover:bg-slate-50">
                <td class="px-3 py-3 text-center">{{ $index + 1 }}</td>
                <td class="px-3 py-3 text-center text-slate-600 font-medium">
                    Buổi ngày {{ $dist->lessonSession ? \Carbon\Carbon::parse($dist->lessonSession->lesson_date)->format('d/m/Y') : '---' }}
                </td>
                <td class="px-3 py-3 font-bold text-slate-800">{{ $dist->assignment->title }}</td>
                <td class="px-3 py-3 text-center">
                    <x-badge variant="secondary">{{ $dist->type->name ?? 'Chưa phân loại' }}</x-badge>
                </td>
                <td class="px-3 py-3 text-center">{{ $dist->duration_minutes ? $dist->duration_minutes . ' phút' : 'Không giới hạn' }}</td>
                <td class="px-3 py-3 text-center text-xs text-slate-500">{{ $dist->open_time ? $dist->open_time->format('H:i d/m/Y') : '---' }}</td>
                @php
                    $effectiveDeadline = $studentDeadlines[$dist->id] ?? $dist->close_time;
                @endphp
                <td class="px-3 py-3 text-center text-xs text-slate-500">
                    @if($effectiveDeadline)
                        <div>{{ $effectiveDeadline->format('H:i d/m/Y') }}</div>
                        @if($dist->close_time && $effectiveDeadline->gt($dist->close_time))
                            <x-badge variant="info" class="mt-1">Đã gia hạn</x-badge>
                        @endif
                    @else
                        ---
                    @endif
                </td>
                <td class="px-3 py-3 text-center">
                    @php
                        $submissionCount = $dist->submissions->count();
                        $maxAttempts = $dist->max_attempts;
                    @endphp
                    @if($maxAttempts)
                        <x-badge variant="info">{{ $submissionCount }}/{{ $maxAttempts }}</x-badge>
                    @else
                        <x-badge variant="secondary">{{ $submissionCount }}</x-badge>
                    @endif
                </td>
                <td class="px-3 py-3 text-center">
                    <x-button :href="route('student.classes.assignments.detail', ['class' => $class->id, 'distribution' => $dist->id])" variant="outline" size="xs">
                        Chi tiết
                    </x-button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9" class="px-4 py-10 text-center text-slate-500">
                    Hiện tại chưa có bài tập nào được giao cho lớp học này.
                </td>
            </tr>
        @endforelse
    </x-table>
</div>
@endsection
