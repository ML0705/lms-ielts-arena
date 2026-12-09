@extends('layouts.app')
{{-- [M3 - Người 3] 2.1.18 Form xin gia hạn nộp bài --}}

@section('title', 'Xin gia hạn nộp bài')

@section('content')
<div class="max-w-2xl space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-bold text-slate-800">XIN GIA HẠN NỘP BÀI</h2>
        <x-button :href="$backUrl" variant="outline" size="sm">← Quay lại</x-button>
    </div>

    <x-card title="Thông tin yêu cầu gia hạn" :accent="true">
        <form method="POST" enctype="multipart/form-data" class="space-y-4"
            action="{{ route('student.classes.extensions.store', [$class, $distribution]) }}">
            @csrf

            <div class="rounded-lg bg-slate-50 border border-slate-200 p-4 text-sm space-y-1.5">
                <p><strong>Lớp học:</strong> {{ $class->class_name }}</p>
                <p><strong>Tên bài tập:</strong> {{ $distribution->assignment->title }}</p>
                <p><strong>Hạn nộp hiện tại (không sửa):</strong> {{ $currentDeadline->format('d/m/Y H:i') }}</p>
                @if ($class->end_date)
                    <p><strong>Ngày kết thúc lớp:</strong> {{ $class->end_date->format('d/m/Y') }}</p>
                @endif
            </div>

            <x-form-input
                name="desired_deadline"
                type="datetime-local"
                label="Hạn muốn gia hạn đến"
                :required="true"
                :help="'Phải sau hạn nộp hiện tại (' . $currentDeadline->format('d/m/Y H:i') . ')' . ($class->end_date ? ' và không sau ngày kết thúc lớp (' . $class->end_date->format('d/m/Y') . ').' : '.')"
            />

            <x-form-input
                name="reason"
                type="textarea"
                label="Lý do"
                rows="3"
                :required="true"
                placeholder="Nhập lý do xin gia hạn nộp bài..."
            />

            <x-form-input
                name="evidence"
                type="file"
                label="File minh chứng (nếu có)"
                accept=".pdf,.jpg,.jpeg,.png"
                help="Định dạng hỗ trợ: .pdf, .jpg, .jpeg, .png. Dung lượng tối đa 2MB."
            />

            <div class="flex items-center gap-3 pt-2">
                <x-button type="submit" variant="primary">Gửi yêu cầu</x-button>
                <x-button :href="$backUrl" variant="outline">Hủy</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
