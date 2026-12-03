@extends('layouts.app')
{{-- [M3 - Người 3] 2.1.18 Form xin gia hạn nộp bài --}}

@section('title', 'Xin gia hạn nộp bài')

@section('content')
<div class="max-w-2xl space-y-5">
    <h2 class="text-lg font-bold text-slate-800">XIN GIA HẠN NỘP BÀI</h2>

    <x-card>
        <form method="POST" enctype="multipart/form-data" class="space-y-4"
            action="{{ route('student.classes.extensions.store', [$class, $distribution]) }}">
            @csrf

            <div class="rounded-lg bg-slate-50 border border-slate-200 p-4 text-sm space-y-1">
                <p><strong>Bài tập:</strong> {{ $distribution->assignment->title }}</p>
                <p><strong>Hạn nộp hiện tại:</strong> {{ $currentDeadline->format('d/m/Y H:i') }}</p>
            </div>

            <x-form-input
                name="desired_deadline"
                type="datetime-local"
                label="Hạn muốn gia hạn đến"
                :required="true"
            />

            <x-form-input
                name="reason"
                type="textarea"
                label="Lý do xin nộp muộn"
                rows="3"
                :required="true"
            />

            <x-form-input
                name="evidence"
                type="file"
                label="File minh chứng (tùy chọn; .pdf, .jpg, .jpeg, .png; tối đa 2MB)"
                accept=".pdf,.jpg,.jpeg,.png"
            />

            <x-button type="submit" variant="primary">Gửi yêu cầu</x-button>
        </form>
    </x-card>
</div>
@endsection
