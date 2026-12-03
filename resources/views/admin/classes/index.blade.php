@extends('layouts.app')

@section('title', 'Quản lý lớp học')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h2 class="text-xl font-bold text-[#990000]">QUẢN LÝ DANH SÁCH LỚP HỌC</h2>
        <x-button :href="route('admin.classes.create')" variant="primary">
            + Tạo lớp học mới
        </x-button>
    </div>

    <x-card>
        <form method="GET" action="{{ route('admin.classes.index') }}" class="flex flex-wrap items-center gap-3">
            <div class="w-full sm:w-80">
                <x-form-input
                    name="search"
                    :value="request('search')"
                    placeholder="Tìm theo tên lớp học..."
                />
            </div>
            <x-button type="submit" variant="dark">Lọc</x-button>
            @if(request('search'))
                <x-button :href="route('admin.classes.index')" variant="outline">Xóa bộ lọc</x-button>
            @endif
        </form>
    </x-card>

    <x-table :headers="[
        ['label' => 'STT', 'class' => 'text-center w-16'],
        ['label' => 'Tên lớp học', 'class' => 'text-left'],
        ['label' => 'Khóa học tổng thể', 'class' => 'text-center'],
        ['label' => 'Phòng học', 'class' => 'text-center'],
        ['label' => 'Thời gian lớp học', 'class' => 'text-center'],
        ['label' => 'Trạng thái', 'class' => 'text-center'],
        ['label' => 'Sĩ số', 'class' => 'text-center'],
        ['label' => 'Hành động', 'class' => 'text-center'],
    ]">
        @forelse($classes as $index => $class)
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center">{{ $classes->firstItem() + $index }}</td>
                <td class="px-4 py-3 font-semibold text-slate-800">{{ $class->class_name }}</td>
                <td class="px-4 py-3 text-center">
                    <x-badge variant="secondary">{{ $class->course?->name ?? 'Không rõ khóa học' }}</x-badge>
                </td>
                <td class="px-4 py-3 text-center text-slate-500">{{ $class->room ?? 'Chưa xếp phòng' }}</td>
                <td class="px-4 py-3 text-center text-xs text-slate-700">
                    @if($class->start_date && $class->end_date)
                        {{ $class->start_date->format('d/m/Y') }} - {{ $class->end_date->format('d/m/Y') }}
                    @else
                        <span class="italic text-slate-400">Chưa cập nhật</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-center">
                    @if(strtolower($class->status) == 'active' || $class->status == 'Đang mở' || $class->status == 'Đang diễn ra')
                        <x-badge variant="success">{{ $class->status === 'Đang diễn ra' ? 'Đang diễn ra' : 'HOẠT ĐỘNG' }}</x-badge>
                    @else
                        <x-badge variant="warning">{{ $class->status ?: 'TẠM DỪNG' }}</x-badge>
                    @endif
                </td>
                <td class="px-4 py-3 text-center">
                    <div class="font-semibold text-slate-800">{{ $class->students_count }}</div>
                    <div class="text-xs text-slate-500">học viên</div>
                </td>
                <td class="px-4 py-3 text-center">
                    <div class="flex items-center justify-center gap-2">
                        <x-button :href="route('admin.classes.members', $class->id)" variant="outline-primary" size="xs">Thành viên</x-button>
                        <x-button :href="route('admin.classes.edit', $class->id)" variant="outline" size="xs">Sửa</x-button>
                        <x-confirm-modal
                            :action="route('admin.classes.destroy', $class->id)"
                            method="DELETE"
                            title="Xác nhận xóa lớp học"
                            message="Bạn có chắc chắn muốn xóa lớp học này không?"
                            confirm-text="Xóa"
                            variant="danger"
                        >
                            <x-slot:trigger>
                                <x-button variant="danger" size="xs">Xóa</x-button>
                            </x-slot:trigger>
                        </x-confirm-modal>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="px-4 py-10 text-center text-slate-500">Hệ thống chưa có dữ liệu lớp học nào.</td>
            </tr>
        @endforelse
    </x-table>

    <div class="mt-4">
        {{ $classes->links() }}
    </div>
</div>
@endsection
