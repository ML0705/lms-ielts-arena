@extends('layouts.app')

@section('title', 'Danh sách bài tập đã giao')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h2 class="text-xl font-bold text-slate-800">Quản lý bài tập đã giao</h2>
        <x-button :href="route('teacher.exams.index')" variant="primary" size="sm">
            + Giao bài tập mới
        </x-button>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Tên bài tập / Đề thi</th>
                @if(!$class)
                    <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Lớp học nhận</th>
                @endif
                <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Thời gian mở</th>
                <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Hạn nộp</th>
                <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Hành động</th>
            </tr>
        </x-slot:head>

        @forelse($distributions as $item)
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 font-bold text-slate-800">{{ $item->assignment->title ?? $item->exam->title ?? 'N/A' }}</td>
                @if(!$class)
                    <td class="px-4 py-3 text-center text-slate-600">{{ $item->lessonSession->courseClass->class_name ?? 'N/A' }}</td>
                @endif
                <td class="px-4 py-3 text-center text-xs text-slate-500">
                    {{ $item->open_time ? \Carbon\Carbon::parse($item->open_time)->format('d/m/Y H:i') : '---' }}
                </td>
                <td class="px-4 py-3 text-center text-xs font-medium text-red-600">
                    {{ $item->close_time ? \Carbon\Carbon::parse($item->close_time)->format('d/m/Y H:i') : '---' }}
                </td>
                <td class="px-4 py-3 text-center">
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
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="{{ $class ? 4 : 5 }}" class="px-4 py-8 text-center text-slate-500">
                    {{ $class ? 'Lớp học này chưa được giao bài tập nào.' : 'Bạn chưa giao bài tập nào cho các lớp học.' }}
                </td>
            </tr>
        @endforelse
    </x-table>
</div>
@endsection
