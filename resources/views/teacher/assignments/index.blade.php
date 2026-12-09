@extends('layouts.app')

@section('title', 'Danh sách bài tập của lớp')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-bold text-slate-800">Bài tập đã giao - Lớp {{ $class->class_name }}</h2>
        <p class="text-sm text-slate-500 mt-0.5">Sĩ số: <strong>{{ $class->students_count }}</strong> học viên</p>
    </div>

    <x-table :headers="[
        ['label' => 'Tên bài tập', 'class' => 'text-left'],
        ['label' => 'Loại bài tập', 'class' => 'text-center'],
        ['label' => 'Buổi học', 'class' => 'text-center'],
        ['label' => 'Thời gian mở', 'class' => 'text-center'],
        ['label' => 'Thời gian đóng', 'class' => 'text-center'],
        ['label' => 'Trạng thái', 'class' => 'text-center'],
        ['label' => 'Hành động', 'class' => 'text-right'],
    ]">
        @forelse ($distributions as $dist)
            @php
                $effectiveStatus = $dist->effectiveStatus();
                $statusVariant = match ($effectiveStatus) {
                    \App\Models\AssignmentDistribution::STATUS_OPEN => 'success',
                    \App\Models\AssignmentDistribution::STATUS_NOT_OPEN => 'warning',
                    default => 'secondary',
                };
            @endphp
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 font-bold text-slate-800">{{ $dist->assignment->title ?? 'N/A' }}</td>
                <td class="px-4 py-3 text-center">
                    <x-badge variant="info">{{ $dist->type?->name ?? 'Chưa phân loại' }}</x-badge>
                </td>
                <td class="px-4 py-3 text-center">
                    {{ $dist->lessonSession ? 'Ngày ' . \Carbon\Carbon::parse($dist->lessonSession->lesson_date)->format('d/m/Y') : '---' }}
                </td>
                <td class="px-4 py-3 text-center text-xs">{{ $dist->open_time?->format('H:i d/m/Y') }}</td>
                <td class="px-4 py-3 text-center text-xs">{{ $dist->close_time?->format('H:i d/m/Y') }}</td>
                <td class="px-4 py-3 text-center">
                    <x-badge :variant="$statusVariant">{{ $effectiveStatus }}</x-badge>
                </td>
                <td class="px-4 py-3 text-right">
                    <x-button :href="route('teacher.submissions.index', [$class->id, $dist->id])" variant="primary" size="xs">
                        Xem bài nộp ({{ $dist->submissions_count }})
                    </x-button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                    Lớp học này chưa được giao bài tập nào.
                </td>
            </tr>
        @endforelse
    </x-table>
</div>
@endsection
