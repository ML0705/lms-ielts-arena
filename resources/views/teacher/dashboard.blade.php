@extends('layouts.app')

@section('title', 'Giảng viên - Trang chủ')

@section('content')
<div class="space-y-6">
    <div class="text-center">
        <h2 class="text-2xl font-bold text-[#990000]">BẢNG ĐIỀU KHIỂN GIẢNG VIÊN</h2>
        <p class="text-sm text-slate-500 mt-1">Học kỳ II - Năm học 2026 | Hôm nay là ngày {{ date('d/m/Y') }}</p>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="w-full sm:w-80">
            <x-form-input name="search" placeholder="Tìm nhanh mã lớp..." />
        </div>
        <div class="text-sm font-medium text-slate-600">
            Giảng viên: <span class="font-bold text-slate-800">{{ Auth::user()->name }}</span>
        </div>
    </div>

    <x-table :headers="[
        ['label' => 'STT', 'class' => 'text-center w-16'],
        ['label' => 'Tên lớp', 'class' => 'text-left'],
        ['label' => 'Số học viên', 'class' => 'text-center'],
        ['label' => 'Khóa học', 'class' => 'text-center'],
        ['label' => 'Trạng thái', 'class' => 'text-center'],
        ['label' => 'Hành động', 'class' => 'text-center'],
    ]">
        @forelse($classes as $key => $class)
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center">{{ $key + 1 }}</td>
                <td class="px-4 py-3 font-semibold text-slate-800">{{ $class->class_name }}</td>
                <td class="px-4 py-3 text-center">{{ $class->students_count }}</td>
                <td class="px-4 py-3 text-center">{{ $class->course->name ?? '' }}</td>
                <td class="px-4 py-3 text-center">
                    <x-badge :status="$class->status" />
                </td>
                <td class="px-4 py-3 text-center">
                    <x-button :href="route('teacher.classes.show', $class->id)" variant="outline-primary" size="xs">
                        Chi tiết
                    </x-button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-4 py-8 text-center text-slate-500">Bạn chưa được phân công lớp học nào.</td>
            </tr>
        @endforelse
    </x-table>
</div>
@endsection
