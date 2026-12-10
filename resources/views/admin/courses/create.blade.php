@extends('layouts.app')

@section('title', 'Tạo khóa học')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <x-button :href="route('admin.courses.index')" variant="outline" size="sm">
            ← Quay lại danh sách khóa học
        </x-button>
    </div>

    <x-card title="TẠO KHÓA HỌC MỚI">
        @include('admin.courses._form', [
            'course' => null,
            'nextCode' => $nextCode,
            'action' => route('admin.courses.store'),
            'submitLabel' => 'Tạo khóa học',
            'confirmTitle' => 'Xác nhận tạo khóa học',
            'confirmMessage' => 'Bạn có chắc chắn muốn tạo khóa học này với các thông tin đã nhập không?',
        ])
    </x-card>
</div>
@endsection
