@extends('layouts.app')

@section('title', 'Trợ lý - Trang chủ')

@section('content')
<div class="space-y-6">
    <div class="text-center">
        <h2 class="text-2xl font-bold text-[#990000]">BẢNG ĐIỀU KHIỂN TRỢ LÝ GIẢNG DẠY (TA)</h2>
        <p class="text-sm text-slate-500 mt-1">Học kỳ II - Năm học 2026 | Hôm nay là ngày {{ date('d/m/Y') }}</p>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('ta.dashboard') }}" class="w-full sm:w-80">
            <x-form-input
                name="search"
                :value="request('search')"
                placeholder="Tìm nhanh tên lớp..."
                onchange="this.form.submit()"
            />
        </form>
        <div class="text-sm font-medium text-slate-600">
            Trợ lý học vụ: <span class="font-bold text-slate-800">{{ Auth::user()->name }}</span>
        </div>
    </div>

    <x-table :headers="[
        ['label' => 'STT', 'class' => 'text-center w-16'],
        ['label' => 'Tên lớp học', 'class' => 'text-left'],
        ['label' => 'Số lượng học viên', 'class' => 'text-center'],
        ['label' => 'Khóa học chuyên môn', 'class' => 'text-center'],
        ['label' => 'Trạng thái lớp', 'class' => 'text-center'],
        ['label' => 'Hành động', 'class' => 'text-center'],
    ]">
        @forelse($classes as $key => $class)
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center">{{ $classes->firstItem() + $key }}</td>
                <td class="px-4 py-3 font-semibold text-slate-800">{{ $class->class_name }}</td>
                <td class="px-4 py-3 text-center font-semibold text-slate-600">{{ $class->students_count }} học viên</td>
                <td class="px-4 py-3 text-center">{{ $class->course->name ?? 'Chưa xác định' }}</td>
                <td class="px-4 py-3 text-center">
                    <x-badge :status="$class->status" />
                </td>
                <td class="px-4 py-3 text-center">
                    <x-button :href="route('ta.classes.attendance', $class->id)" variant="primary" size="sm">
                        Vào quản lý
                    </x-button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                    Bạn chưa được phân công phụ trách lớp học nào hoặc không tìm thấy kết quả.
                </td>
            </tr>
        @endforelse
    </x-table>

    <div class="mt-4">
        {{ $classes->links() }}
    </div>
</div>
@endsection
