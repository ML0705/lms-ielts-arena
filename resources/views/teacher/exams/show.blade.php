@extends('layouts.app')

@section('title', 'Chi tiết bài tập')

@section('content')
@php
    $examCode = 'BT' . str_pad((string) $exam->id, 4, '0', STR_PAD_LEFT);
    $disabledReason = $isAssigned
        ? 'Bài tập đã giao, không thể sửa/xóa'
        : 'Chỉ người tạo mới có thể sửa/xóa bài tập này';
@endphp

<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-button :href="route('teacher.exams.index')" variant="outline" size="sm">
            ← Trở về Ngân hàng đề
        </x-button>

        <div class="flex flex-wrap items-center gap-2">
            <x-button :href="route('teacher.assignments.assign', $exam->id)" variant="outline-success" size="sm">
                Giao bài
            </x-button>
            <x-button :href="route('teacher.exams.download', [$exam->id, 'de'])" variant="outline-primary" size="sm">
                Tải đề (PDF)
            </x-button>
            <x-button :href="route('teacher.exams.download', [$exam->id, 'dap-an'])" variant="outline-primary" size="sm">
                Tải đáp án (PDF)
            </x-button>

            @if ($canModify)
                <x-button :href="route('teacher.exams.edit', $exam->id)" variant="warning" size="sm">
                    Sửa bài tập
                </x-button>
            @else
                <span class="relative group inline-block" title="{{ $disabledReason }}">
                    <x-button type="button" variant="warning" size="sm" disabled aria-disabled="true">
                        Sửa bài tập
                    </x-button>
                </span>
            @endif
        </div>
    </div>

    <x-card :accent="true">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <x-badge variant="primary">{{ $examCode }}</x-badge>
                @if ($isAssigned)
                    <x-badge variant="success">Đã giao ({{ $exam->distributions_count }} lượt)</x-badge>
                @else
                    <x-badge variant="secondary">Chưa giao</x-badge>
                @endif
            </div>
            <h2 class="text-2xl font-bold text-slate-800">{{ $exam->title }}</h2>
            <p class="text-xs text-slate-500">
                Ngày tạo: {{ $exam->created_at?->format('d/m/Y H:i') }} | Người tạo: {{ $exam->user->name ?? 'Giáo viên' }}
            </p>
            @if ($exam->description)
                <div class="rounded-lg bg-slate-50 p-3 text-sm text-slate-600 mt-2">
                    <strong>Mô tả / Hướng dẫn:</strong><br>{!! nl2br(e($exam->description)) !!}
                </div>
            @endif
        </div>
    </x-card>

    <h3 class="text-base font-bold text-slate-700">
        NỘI DUNG ĐỀ THI ({{ $exam->passages->count() }} đoạn văn, {{ $exam->questions->count() }} câu hỏi)
    </h3>

    <div class="space-y-6">
        @forelse ($exam->passages as $passage)
            <x-card
                :title="$passage->skill?->name . ' - ' . $passage->section . ($passage->title ? ': ' . $passage->title : '')"
                :subtitle="'Mã đoạn: P' . $passage->order_number"
            >
                <div class="space-y-4">
                    @if ($passage->file_path)
                        <div class="text-xs text-sky-700 bg-sky-50 border border-sky-200 rounded-lg px-3 py-2">
                            File đính kèm: <span class="font-mono break-all">{{ $passage->file_path }}</span>
                        </div>
                    @endif

                    @if ($passage->content)
                        <div class="rounded-lg bg-slate-50 border border-slate-200 p-4 text-sm text-slate-700">
                            {!! nl2br(e($passage->content)) !!}
                        </div>
                    @endif

                    <div class="space-y-3">
                        @foreach ($passage->questions as $question)
                            <div class="rounded-lg border border-slate-200 p-4 bg-white">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <span class="font-bold text-slate-800 text-sm">Câu {{ $question->question_number }}</span>
                                    <div class="flex items-center gap-2">
                                        <x-badge variant="secondary">
                                            {{ \App\Services\QuestionImportService::QUESTION_TYPES[$question->question_type] ?? $question->question_type }}
                                        </x-badge>
                                        <x-badge variant="info">{{ rtrim(rtrim(number_format((float) $question->points, 2, '.', ''), '0'), '.') }} điểm</x-badge>
                                    </div>
                                </div>

                                <div class="text-sm text-slate-800 mb-3">
                                    {!! nl2br(e($question->question_text)) !!}
                                </div>

                                @if (in_array($question->question_type, ['trac_nghiem', 'dung_sai'], true))
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                        @foreach ($question->options as $option)
                                            <div class="flex items-center justify-between gap-2 rounded-lg border px-3 py-2 text-sm {{ $option->is_correct ? 'bg-emerald-50 border-emerald-400 text-emerald-800 font-bold' : 'bg-white border-slate-200 text-slate-700' }}">
                                                <span><strong>{{ $option->option_letter }}.</strong> {{ $option->option_content }}</span>
                                                @if ($option->is_correct)
                                                    <x-badge variant="success">Correct Answer</x-badge>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @elseif ($question->question_type === 'dien_tu')
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($question->keywords as $keyword)
                                            <x-badge variant="success">Blank [{{ $keyword->blank_order }}]: {{ $keyword->correct_keyword }}</x-badge>
                                        @endforeach
                                    </div>
                                @elseif ($question->question_type === 'speaking')
                                    <div class="text-xs text-slate-600">
                                        Giới hạn thời gian ghi âm: <strong>{{ $question->max_recording_time ?? 120 }} giây</strong>.
                                    </div>
                                @elseif ($question->question_type === 'writing')
                                    <div class="text-xs text-slate-500">
                                        Bài luận tự do (Writing) — chấm thủ công.
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </x-card>
        @empty
            <x-card>
                <p class="text-sm text-slate-500 text-center py-4">Chưa có đoạn văn nào trong bài tập này.</p>
            </x-card>
        @endforelse
    </div>
</div>
@endsection
