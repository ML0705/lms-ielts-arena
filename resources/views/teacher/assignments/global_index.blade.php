@extends('layouts.app')

@section('title', 'Danh sách bài tập đã giao')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-800">
                Quản lý bài tập đã giao{{ $class ? ' - ' . $class->class_name : '' }}
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Chọn đề trong Ngân hàng đề để giao bài mới hoặc theo dõi trạng thái mở/đóng bài tập.
            </p>
        </div>
        <x-button :href="route('teacher.exams.index')" variant="primary" size="sm">
            + Giao bài tập mới
        </x-button>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Tên bài tập</th>
                @if (! $class)
                    <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Lớp học nhận</th>
                @endif
                <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Loại bài tập</th>
                <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Buổi học</th>
                <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Thời gian mở</th>
                <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Thời gian đóng</th>
                <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Làm bài / Lượt</th>
                <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Trạng thái</th>
                <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Hành động</th>
            </tr>
        </x-slot:head>

        @forelse ($distributions as $item)
            @php
                $effectiveStatus = $item->effectiveStatus();
                $statusVariant = match ($effectiveStatus) {
                    \App\Models\AssignmentDistribution::STATUS_OPEN => 'success',
                    \App\Models\AssignmentDistribution::STATUS_NOT_OPEN => 'warning',
                    default => 'secondary',
                };
            @endphp
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 font-bold text-slate-800">{{ $item->assignment->title ?? 'N/A' }}</td>
                @if (! $class)
                    <td class="px-4 py-3 text-center text-slate-600">{{ $item->lessonSession?->courseClass?->class_name ?? 'N/A' }}</td>
                @endif
                <td class="px-4 py-3 text-center">
                    <x-badge variant="info">{{ $item->type?->name ?? 'Chưa phân loại' }}</x-badge>
                </td>
                <td class="px-4 py-3 text-center text-xs text-slate-600">
                    {{ $item->lessonSession ? \Carbon\Carbon::parse($item->lessonSession->lesson_date)->format('d/m/Y') : '---' }}
                </td>
                <td class="px-4 py-3 text-center text-xs text-slate-500">
                    {{ $item->open_time ? $item->open_time->format('H:i d/m/Y') : '---' }}
                </td>
                <td class="px-4 py-3 text-center text-xs font-medium text-red-600">
                    {{ $item->close_time ? $item->close_time->format('H:i d/m/Y') : '---' }}
                </td>
                <td class="px-4 py-3 text-center text-xs text-slate-700">
                    <div>{{ $item->duration_minutes }} phút</div>
                    <div class="text-slate-500">
                        {{ $item->isUnlimitedAttempts() ? 'Không giới hạn' : $item->max_attempts . ' lần' }}
                    </div>
                </td>
                <td class="px-4 py-3 text-center">
                    <x-badge :variant="$statusVariant">{{ $effectiveStatus }}</x-badge>
                </td>
                <td class="px-4 py-3 text-center">
                    @if ($item->submissions_count === 0)
                        <x-confirm-modal
                            :action="route('teacher.assignments.destroy', $item->id)"
                            method="DELETE"
                            title="Xác nhận hủy giao bài"
                            message="Bạn có chắc chắn muốn hủy giao bài này?"
                            confirm-text="Hủy giao"
                            variant="danger"
                        >
                            <x-slot:trigger>
                                <x-button variant="outline-danger" size="xs">Hủy giao</x-button>
                            </x-slot:trigger>
                        </x-confirm-modal>
                    @else
                        <x-button type="button" variant="outline-danger" size="xs" disabled title="Đã có học viên nộp bài, không thể hủy giao">
                            Hủy giao
                        </x-button>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="{{ $class ? 8 : 9 }}" class="px-4 py-8 text-center text-slate-500">
                    {{ $class ? 'Lớp học này chưa được giao bài tập nào.' : 'Bạn chưa giao bài tập nào cho các lớp học.' }}
                </td>
            </tr>
        @endforelse
    </x-table>
</div>
@endsection
