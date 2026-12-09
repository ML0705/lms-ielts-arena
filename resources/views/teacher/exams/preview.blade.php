@extends('layouts.app')

@section('title', 'Xem trước bài tập trước khi lưu')

@section('content')
@php
    $hasErrors = ! empty($previewErrors);
    $errorCount = count($previewErrors);
@endphp

<div class="max-w-5xl mx-auto space-y-6" x-data="{ isDirty: false }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-button :href="route('teacher.exams.create')" variant="outline" size="sm">
            ← Tải lại file Excel khác
        </x-button>
        <div class="text-xs text-slate-500">
            Tệp đã tải lên: <strong class="text-slate-700">{{ $fileName }}</strong>
        </div>
    </div>

    @if ($hasErrors)
        <div class="rounded-xl border border-red-300 bg-red-50 px-5 py-4 text-sm text-red-800">
            <div class="font-bold">Phát hiện dữ liệu chưa hợp lệ ở {{ $errorCount }} mục (đã đánh dấu đỏ bên dưới).</div>
            <div class="text-xs mt-1">
                Vui lòng chỉnh sửa trực tiếp nội dung lỗi ngay trên giao diện Preview và nhấn <strong>"Cập nhật &amp; Kiểm tra lại"</strong>.
            </div>
        </div>
    @else
        <div class="rounded-xl border border-emerald-300 bg-emerald-50 px-5 py-4 text-sm text-emerald-800">
            <div class="font-bold">Dữ liệu trích xuất từ Excel hoàn toàn hợp lệ!</div>
            <div class="text-xs mt-1">
                Kiểm tra lại danh sách đoạn văn và câu hỏi bên dưới, sau đó nhấn <strong>"Xác nhận lưu bài tập"</strong>.
            </div>
        </div>
    @endif

    <form id="preview-update-form" action="{{ route('teacher.exams.preview.update') }}" method="POST" class="space-y-6">
        @csrf

        @include('teacher.exams._form_sections', [
            'examCode'         => $suggestedCode,
            'titleValue'       => $title,
            'descriptionValue' => $description,
            'passages'         => $passages,
            'questions'        => $questions,
            'itemErrors'       => $previewErrors,
            'skills'           => $skills,
            'questionTypes'    => $questionTypes,
        ])

        <div class="sticky bottom-4 z-10 rounded-xl border border-slate-200 bg-white/95 backdrop-blur px-5 py-4 shadow-lg flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-slate-600">
                <span x-show="isDirty" style="display: none;" class="font-semibold text-amber-700">
                    Bạn vừa chỉnh sửa nội dung — vui lòng nhấn "Cập nhật &amp; Kiểm tra lại" trước khi lưu.
                </span>
                <span x-show="!isDirty">
                    Tổng cộng: <strong>{{ count($passages) }}</strong> đoạn văn, <strong>{{ count($questions) }}</strong> câu hỏi.
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <x-button type="submit" variant="outline-primary" size="md">
                    Cập nhật &amp; Kiểm tra lại
                </x-button>

                @if ($hasErrors)
                    <x-button type="button" variant="primary" size="md" disabled title="Vui lòng sửa hết các lỗi đánh dấu đỏ trước khi lưu">
                        Xác nhận lưu bài tập
                    </x-button>
                @else
                    <x-button
                        type="button"
                        variant="primary"
                        size="md"
                        x-bind:disabled="isDirty"
                        @click="$dispatch('open-confirm-modal', { name: 'confirm-save-exam' })"
                    >
                        Xác nhận lưu bài tập
                    </x-button>
                @endif
            </div>
        </div>
    </form>

    @if (! $hasErrors)
        <x-confirm-modal
            name="confirm-save-exam"
            :action="route('teacher.exams.store')"
            method="POST"
            title="Xác nhận lưu bài tập"
            message="Bạn có chắc chắn muốn lưu bài tập này vào Ngân hàng đề?"
            confirm-text="Đồng ý"
            cancel-text="Hủy"
            variant="primary"
        />
    @endif
</div>
@endsection
