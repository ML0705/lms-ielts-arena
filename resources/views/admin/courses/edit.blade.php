@extends('layouts.app')

@section('title', 'Cập nhật khóa học')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <x-button :href="route('admin.courses.index')" variant="outline" size="sm">
            ← Quay lại danh sách khóa học
        </x-button>
    </div>

    <x-card title="CẬP NHẬT THÔNG TIN KHÓA HỌC">
        <form action="{{ route('admin.courses.update', $course->id) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <x-form-input
                name="name"
                label="Tên khóa học"
                :value="$course->name"
                :required="true"
            />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-form-input
                    name="duration"
                    label="Thời lượng khóa học"
                    :value="$course->duration"
                />
                <x-form-input
                    name="output_target"
                    label="Chuẩn đầu ra (Cam kết)"
                    :value="$course->output_target"
                />
            </div>

            <x-form-input
                name="description"
                type="textarea"
                label="Mô tả tóm tắt"
                rows="4"
                :value="$course->description"
            />

            <div class="flex justify-center gap-3 pt-4 border-t border-slate-100">
                <x-button type="submit" variant="primary" size="lg">Cập nhật khóa học</x-button>
                <x-button :href="route('admin.courses.index')" variant="outline" size="lg">Hủy bỏ</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
