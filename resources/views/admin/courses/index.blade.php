@extends('layouts.app')

@section('title', 'Quản lý khóa học')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h2 class="text-xl font-bold text-[#990000]">DANH SÁCH KHÓA HỌC HIỆN CÓ</h2>
        <x-button :href="route('admin.courses.create')" variant="primary">
            + Thêm khóa học mới
        </x-button>
    </div>

    <x-card>
        <form method="GET" action="{{ route('admin.courses.index') }}" class="flex flex-wrap items-center gap-3">
            <div class="w-full sm:w-80">
                <x-form-input
                    name="search"
                    :value="request('search')"
                    placeholder="Tìm theo tên hoặc mô tả khóa học..."
                />
            </div>
            <x-button type="submit" variant="dark">Tìm kiếm</x-button>
        </form>
    </x-card>

    <x-table :headers="[
        ['label' => 'ID', 'class' => 'text-center w-20'],
        ['label' => 'Tên khóa học', 'class' => 'text-left'],
        ['label' => 'Mô tả tóm tắt', 'class' => 'text-left'],
        ['label' => 'Thời lượng', 'class' => 'text-center'],
        ['label' => 'Chuẩn đầu ra', 'class' => 'text-center'],
        ['label' => 'Số lượng lớp', 'class' => 'text-center'],
        ['label' => 'Hành động', 'class' => 'text-center'],
    ]">
        @forelse($courses as $course)
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center font-bold text-slate-600">#{{ $course->id }}</td>
                <td class="px-4 py-3 font-bold text-slate-800">{{ $course->name }}</td>
                <td class="px-4 py-3 text-slate-500 max-w-xs truncate">
                    {{ $course->description ?? 'Chưa có mô tả chi tiết' }}
                </td>
                <td class="px-4 py-3 text-center">
                    <x-badge variant="secondary">{{ $course->duration ? $course->duration . ' giờ' : 'N/A' }}</x-badge>
                </td>
                <td class="px-4 py-3 text-center font-medium text-emerald-700">
                    {{ $course->output_target ?? 'N/A' }}
                </td>
                <td class="px-4 py-3 text-center">
                    <x-badge variant="primary">{{ $course->course_classes_count }} Lớp học</x-badge>
                </td>
                <td class="px-4 py-3 text-center">
                    <div class="flex items-center justify-center gap-2">
                        <x-button :href="route('admin.courses.show', $course->id)" variant="outline-primary" size="xs">Chi tiết</x-button>
                        <x-button :href="route('admin.courses.edit', $course->id)" variant="outline" size="xs">Sửa</x-button>
                        <x-confirm-modal
                            :action="route('admin.courses.destroy', $course->id)"
                            method="DELETE"
                            title="Xác nhận xóa khóa học"
                            message="Bạn có chắc chắn muốn xóa khóa học này không?"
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
                <td colspan="7" class="px-4 py-10 text-center text-slate-500">Hệ thống chưa có dữ liệu khóa học nào.</td>
            </tr>
        @endforelse
    </x-table>

    <div class="mt-4">
        {{ $courses->links() }}
    </div>
</div>
@endsection
