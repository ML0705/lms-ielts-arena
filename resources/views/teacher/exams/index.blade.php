@extends('layouts.app')

@section('title', 'Ngân hàng đề thi')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-800">NGÂN HÀNG ĐỀ THI</h2>
            <p class="text-xs font-semibold text-slate-500 mt-0.5">Tổng số đề thi: {{ $exams->total() }}</p>
        </div>
        <x-button :href="route('teacher.exams.create')" variant="primary" size="sm">
            + Thêm đề thi mới
        </x-button>
    </div>

    <x-table :headers="[
        ['label' => 'ID', 'class' => 'text-center w-16'],
        ['label' => 'Tiêu đề đề thi', 'class' => 'text-left'],
        ['label' => 'Loại đề', 'class' => 'text-center'],
        ['label' => 'Số lượng câu', 'class' => 'text-center'],
        ['label' => 'Người tạo', 'class' => 'text-center'],
        ['label' => 'Ngày khởi tạo', 'class' => 'text-center'],
        ['label' => 'Hành động', 'class' => 'text-center'],
    ]">
        @forelse($exams as $exam)
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center">{{ $exam->id }}</td>
                <td class="px-4 py-3 font-bold text-slate-800">{{ $exam->title }}</td>
                <td class="px-4 py-3 text-center">
                    <x-badge variant="secondary">{{ $exam->assignmentType->name ?? 'Ngân hàng đề' }}</x-badge>
                </td>
                <td class="px-4 py-3 text-center">
                    <x-badge variant="info">{{ $exam->questions_count }} câu</x-badge>
                </td>
                <td class="px-4 py-3 text-center">{{ $exam->user->name ?? 'Giảng viên' }}</td>
                <td class="px-4 py-3 text-center">{{ $exam->created_at->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-3 text-center">
                    <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                        <x-button :href="route('teacher.assignments.assign', $exam->id)" variant="outline-success" size="xs">Giao bài</x-button>
                        <x-button :href="route('teacher.exams.show', $exam->id)" variant="outline" size="xs">Chi tiết</x-button>
                        <x-button :href="route('teacher.exams.edit', $exam->id)" variant="outline-warning" size="xs">Sửa</x-button>
                        <x-confirm-modal
                            :action="route('teacher.exams.destroy', $exam->id)"
                            method="DELETE"
                            title="Xác nhận xóa đề thi"
                            message="Bạn có chắc xóa đề thi này không?"
                            confirm-text="Xóa"
                            variant="danger"
                        >
                            <x-slot:trigger>
                                <x-button variant="outline-danger" size="xs">Xóa</x-button>
                            </x-slot:trigger>
                        </x-confirm-modal>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-4 py-10 text-center text-slate-500">Trống ngân hàng đề.</td>
            </tr>
        @endforelse
    </x-table>

    <div class="mt-4">
        {{ $exams->links() }}
    </div>
</div>
@endsection
