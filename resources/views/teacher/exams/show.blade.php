@extends('layouts.app')

@section('title', 'Chi tiết cấu trúc đề thi')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-button :href="route('teacher.exams.index')" variant="outline" size="sm">
            ← Trở về ngân hàng đề
        </x-button>
        <x-button :href="route('teacher.exams.edit', $exam->id)" variant="warning" size="sm">
            Sửa đề thi này
        </x-button>
    </div>

    <x-card :accent="true">
        <div class="space-y-3">
            @if($exam->assignmentType ?? null)
                <x-badge variant="secondary">{{ $exam->assignmentType->name }}</x-badge>
            @endif
            <h2 class="text-2xl font-bold text-slate-800">{{ $exam->title }}</h2>
            <p class="text-xs text-slate-500">
                Ngày khởi tạo: {{ $exam->created_at->format('d/m/Y H:i') }} | Tác giả: {{ $exam->user->name ?? 'Hệ thống' }}
            </p>

            @if($exam->description)
                <div class="rounded-lg bg-slate-50 p-3 text-sm text-slate-600">
                    <strong>Hướng dẫn làm bài:</strong><br>{!! nl2br(e($exam->description)) !!}
                </div>
            @endif

            @if($exam->file_path)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-sky-200 bg-sky-50 px-4 py-2.5 text-sm text-sky-900">
                    <span>Đề thi có file đính kèm chính thức phục vụ làm bài.</span>
                    <x-button :href="asset('storage/' . $exam->file_path)" target="_blank" variant="primary" size="xs">
                        Tải xuống file đề bài
                    </x-button>
                </div>
            @endif
        </div>
    </x-card>

    <h3 class="text-base font-bold text-slate-700">CHI TIẾT ĐỀ THI ({{ $exam->questions->count() }} câu hỏi)</h3>

    <div class="space-y-4">
        @foreach($exam->questions as $question)
            <x-card>
                <div class="flex items-center justify-between border-b border-slate-100 pb-2 mb-3">
                    <span class="font-bold text-slate-800">Câu {{ $question->question_number }}</span>
                    <x-badge variant="info">Kỹ năng: {{ $question->skill->name ?? 'Chưa rõ' }}</x-badge>
                </div>

                <div class="rounded-lg bg-slate-50 p-3 text-sm font-medium text-slate-800 mb-3">
                    {!! nl2br(e($question->question_text)) !!}
                </div>

                @if($question->question_type === 'trac_nghiem')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                        @foreach($question->options as $option)
                            <div class="flex items-center justify-between gap-2 rounded-lg border px-3 py-2 text-sm {{ $option->is_correct ? 'bg-emerald-50 border-emerald-400 text-emerald-800 font-bold' : 'bg-white border-slate-200 text-slate-700' }}">
                                <span><strong>{{ $option->option_letter }}.</strong> {{ $option->option_content }}</span>
                                @if($option->is_correct)
                                    <x-badge variant="success">Đúng</x-badge>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @elseif($question->question_type === 'dien_tu')
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-3">
                        <div class="text-xs font-bold text-emerald-800 mb-2">Đáp án điền từ đúng xếp theo thứ tự:</div>
                        <div class="flex flex-wrap gap-2">
                            @foreach($question->keywords as $keyword)
                                <x-badge variant="success">Ô [{{ $keyword->blank_order }}]: {{ $keyword->correct_keyword }}</x-badge>
                            @endforeach
                        </div>
                    </div>
                @elseif($question->question_type === 'speaking')
                    <div class="text-xs text-red-700">
                        Học viên thực hiện thu âm trực tiếp trên hệ thống (Thời gian tối đa: {{ $question->max_recording_time ?? 120 }} giây).
                    </div>
                @elseif($question->question_type === 'writing')
                    <div class="text-xs text-slate-500">
                        Bài luận tự do (Writing Task) – Giảng viên sẽ chấm điểm thủ công sau khi học viên nộp bài.
                    </div>
                @endif
            </x-card>
        @endforeach
    </div>
</div>
@endsection
