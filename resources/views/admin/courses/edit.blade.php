@extends('layouts.app')

@section('title', 'Sửa khóa học')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <x-button :href="route('admin.courses.index')" variant="outline" size="sm">
            ← Quay lại danh sách khóa học
        </x-button>
    </div>

    <x-card title="SỬA THÔNG TIN KHÓA HỌC">
        @include('admin.courses._form', [
            'course' => $course,
            'nextCode' => $course->id,
            'action' => route('admin.courses.update', $course->id),
            'submitLabel' => 'Lưu cập nhật',
            'confirmTitle' => 'Xác nhận sửa khóa học',
            'confirmMessage' => 'Bạn có chắc chắn muốn lưu cập nhật cho khóa học này không?',
        ])
    </x-card>
</div>
@endsection
