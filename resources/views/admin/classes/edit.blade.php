@extends('layouts.app')

@section('title', 'Cập nhật lớp học')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <x-button :href="route('admin.classes.index')" variant="outline" size="sm">
            ← Hủy bỏ và Quay lại
        </x-button>
    </div>

    <x-card title="CẬP NHẬT THÔNG TIN LỚP HỌC">
        <form action="{{ route('admin.classes.update', $class->id) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <x-form-input
                name="class_name"
                label="Tên lớp học"
                :value="$class->class_name"
                :required="true"
            />

            <x-form-input
                name="course_id_display"
                type="select"
                label="Khóa học chuyên môn (Khóa)"
                :disabled="true"
                help="Không thể thay đổi khóa học sau khi đã tạo lớp."
            >
                @foreach($courses as $course)
                    <option value="{{ $course->id }}" {{ old('course_id', $class->course_id) == $course->id ? 'selected' : '' }}>{{ $course->name }}</option>
                @endforeach
            </x-form-input>

            <x-form-input
                name="room"
                label="Phòng học / Địa điểm học"
                :value="$class->room"
            />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-form-input
                    name="start_date_display"
                    type="date"
                    label="Ngày bắt đầu (Khóa)"
                    :value="$class->start_date?->format('Y-m-d')"
                    :disabled="true"
                    help="Không được phép sửa ngày bắt đầu."
                />
                <x-form-input
                    name="end_date_display"
                    type="date"
                    label="Ngày kết thúc (Khóa)"
                    :value="$class->end_date?->format('Y-m-d')"
                    :disabled="true"
                    help="Không được phép sửa ngày kết thúc tự động."
                />
            </div>

            <x-form-input
                name="status"
                type="select"
                label="Trạng thái lớp"
                :required="true"
            >
                <option value="Đang mở" {{ old('status', $class->status) == 'Đang mở' ? 'selected' : '' }}>Đang mở</option>
                <option value="Đã đóng" {{ old('status', $class->status) == 'Đã đóng' ? 'selected' : '' }}>Đã đóng</option>
            </x-form-input>

            <div class="flex justify-center pt-4 border-t border-slate-100">
                <x-button type="submit" variant="primary" size="lg">Cập nhật ngay</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
