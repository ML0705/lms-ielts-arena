@extends('layouts.app')

@section('title', 'Cập nhật lớp học')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <x-button :href="route('admin.classes.index', ['course_id' => $class->course_id])" variant="outline" size="sm">
            ← Quay lại danh sách lớp học
        </x-button>
    </div>

    <x-card title="CẬP NHẬT THÔNG TIN LỚP HỌC" subtitle="Chỉ sửa được khi lớp chưa đến ngày mở và chưa phát sinh dữ liệu." :accent="true">
        @include('admin.classes._form', [
            'action' => route('admin.classes.update', $class->id),
            'class' => $class,
            'courses' => $courses,
            'selectedCourseId' => $class->course_id,
            'courseMetadata' => $courseMetadata,
            'calculatedEndDate' => $calculatedEndDate,
            'submitLabel' => 'Lưu cập nhật',
            'confirmTitle' => 'Xác nhận sửa lớp học',
            'confirmMessage' => 'Bạn có chắc chắn muốn lưu các thay đổi cho lớp học này không?',
        ])
    </x-card>
</div>
@endsection
