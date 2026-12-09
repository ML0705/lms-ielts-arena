@extends('layouts.app')

@section('title', 'Chỉnh sửa bài tập')

@section('content')
@php
    $examCode = 'BT' . str_pad((string) $exam->id, 4, '0', STR_PAD_LEFT);
    $itemErrors = $errors->getMessages();
@endphp

<div
    class="max-w-5xl mx-auto space-y-6"
    x-data="{ isDirty: false, confirmSaveOpen: false }"
    x-on:keydown.escape.window="confirmSaveOpen = false"
>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-button :href="route('teacher.exams.index')" variant="outline" size="sm">
            ← Hủy và quay lại Ngân hàng đề
        </x-button>
        <x-badge variant="info">{{ $examCode }}</x-badge>
    </div>

    <form id="exam-edit-form" action="{{ route('teacher.exams.update', $exam->id) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        @include('teacher.exams._form_sections', [
            'examCode'         => $examCode,
            'titleValue'       => old('title', $exam->title),
            'descriptionValue' => old('description', $exam->description),
            'passages'         => $passages,
            'questions'        => $questions,
            'itemErrors'       => $itemErrors,
            'skills'           => $skills,
            'questionTypes'    => $questionTypes,
        ])

        <div class="flex items-center justify-end gap-3 pt-2">
            <x-button :href="route('teacher.exams.index')" variant="outline">Hủy</x-button>
            <x-button type="button" variant="primary" size="lg" @click="confirmSaveOpen = true">
                Lưu cập nhật
            </x-button>
        </div>
    </form>

    {{-- Popup xác nhận lưu cập nhật (HĐ22 - HĐ24) --}}
    <div
        x-show="confirmSaveOpen"
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50"
        style="display: none;"
        role="dialog"
        aria-modal="true"
    >
        <div @click.outside="confirmSaveOpen = false" class="w-full max-w-md bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden text-left">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-800">Xác nhận cập nhật bài tập</h3>
                <button type="button" @click="confirmSaveOpen = false" class="text-slate-400 hover:text-slate-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="px-6 py-5 text-sm text-slate-600">
                Bạn có chắc chắn muốn lưu cập nhật bài tập <strong>{{ $exam->title }}</strong> không?
            </div>
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
                <x-button type="button" variant="outline" size="sm" @click="confirmSaveOpen = false">
                    Hủy
                </x-button>
                <x-button type="button" variant="primary" size="sm" @click="document.getElementById('exam-edit-form').submit()">
                    Đồng ý
                </x-button>
            </div>
        </div>
    </div>
</div>
@endsection
