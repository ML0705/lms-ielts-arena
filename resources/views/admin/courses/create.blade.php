@extends('layouts.app')

@section('title', 'Thêm khóa học mới')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <x-button :href="route('admin.courses.index')" variant="outline" size="sm">
            ← Quay lại danh sách khóa học
        </x-button>
    </div>

    <x-card title="THÊM MỚI KHÓA HỌC">
        <form action="{{ route('admin.courses.store') }}" method="POST" class="space-y-5">
            @csrf

            <x-form-input
                name="name"
                label="Tên khóa học"
                placeholder="Ví dụ: Khóa luyện thi IELTS Chuyên Sâu 6.5+"
                :required="true"
            />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-form-input
                    name="duration"
                    label="Thời lượng khóa học"
                    placeholder="Ví dụ: 60 (tương đương 30 buổi 2 tiếng)"
                />
                <x-form-input
                    name="output_target"
                    label="Chuẩn đầu ra (Cam kết)"
                    placeholder="Ví dụ: Cam kết đầu ra tối thiểu IELTS Band 6.5"
                />
            </div>

            <x-form-input
                name="description"
                type="textarea"
                label="Mô tả tóm tắt"
                rows="4"
                placeholder="Ví dụ: Khóa học bứt tốc giúp học viên nắm vững kỹ năng xử lý cả 4 đề thi IELTS."
            />

            <div class="flex justify-center gap-3 pt-4 border-t border-slate-100">
                <x-button type="submit" variant="primary" size="lg">Lưu khóa học</x-button>
                <x-button :href="route('admin.courses.index')" variant="outline" size="lg">Hủy bỏ</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
