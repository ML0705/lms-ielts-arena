@extends('layouts.app')

@section('title', 'Tạo lớp học mới')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <x-button :href="route('admin.classes.index')" variant="outline" size="sm">
            ← Quay lại danh sách
        </x-button>
    </div>

    <x-card title="THÊM MỚI LỚP HỌC">
        <form action="{{ route('admin.classes.store') }}" method="POST" class="space-y-5">
            @csrf

            <x-form-input
                name="class_name"
                label="Tên lớp học"
                placeholder="Ví dụ: Luyện Writing nâng cao"
                :required="true"
            />

            <x-form-input
                name="course_id"
                type="select"
                label="Khóa học chuyên môn"
                :required="true"
            >
                <option value="">-- Chọn danh mục khóa học --</option>
                @foreach($courses as $course)
                    <option value="{{ $course->id }}" {{ old('course_id') == $course->id ? 'selected' : '' }}>
                        {{ $course->name }} (Mục tiêu: {{ $course->output_target }})
                    </option>
                @endforeach
            </x-form-input>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Lịch học hàng tuần (Tích chọn các ngày học) <span class="text-red-600">*</span>
                </label>
                <div class="flex flex-wrap gap-4 p-3 border border-slate-200 rounded-lg bg-slate-50">
                    @foreach([
                        1 => 'Thứ 2',
                        2 => 'Thứ 3',
                        3 => 'Thứ 4',
                        4 => 'Thứ 5',
                        5 => 'Thứ 6',
                        6 => 'Thứ 7'
                    ] as $value => $label)
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 cursor-pointer">
                            <input
                                type="checkbox"
                                name="days_of_week[]"
                                value="{{ $value }}"
                                id="day_{{ $value }}"
                                class="rounded border-slate-300 text-[#990000] focus:ring-[#990000]"
                                {{ is_array(old('days_of_week')) && in_array($value, old('days_of_week')) ? 'checked' : '' }}
                            >
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('days_of_week')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <x-form-input
                name="room"
                label="Phòng học / Địa điểm học"
                placeholder="Ví dụ: Phòng 402-A2 hoặc Link Zoom..."
            />

            <x-form-input
                name="start_time"
                type="date"
                label="Ngày bắt đầu lớp học"
                :required="true"
            />

            <x-form-input
                name="status"
                type="select"
                label="Trạng thái lớp"
                :required="true"
            >
                <option value="Đang mở" {{ old('status') == 'Đang mở' ? 'selected' : '' }}>Đang mở</option>
                <option value="Đã đóng" {{ old('status') == 'Đã đóng' ? 'selected' : '' }}>Đã đóng</option>
            </x-form-input>

            <div class="flex justify-center pt-4 border-t border-slate-100">
                <x-button type="submit" variant="primary" size="lg">Xác nhận lưu</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
