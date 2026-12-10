@extends('layouts.app')

@section('title', 'Tạo lớp học mới')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <x-button :href="route('admin.classes.index', array_filter(['course_id' => $selectedCourseId]))" variant="outline" size="sm">
            ← Quay lại danh sách lớp học
        </x-button>
    </div>

    <x-card title="TẠO LỚP HỌC MỚI" subtitle="Mã lớp học và ngày kết thúc dự kiến sẽ được hệ thống tự động tính." :accent="true">
        @include('admin.classes._form', [
            'action' => route('admin.classes.store'),
            'class' => null,
            'courses' => $courses,
            'selectedCourseId' => $selectedCourseId,
            'courseMetadata' => $courseMetadata,
            'submitLabel' => 'Tiếp tục',
            'confirmTitle' => 'Xác nhận tạo lớp học',
            'confirmMessage' => 'Bạn có chắc chắn muốn tạo lớp học này không?',
        ])
    </x-card>
</div>
@endsection
