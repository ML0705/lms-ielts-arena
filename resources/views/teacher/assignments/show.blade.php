@extends('layouts.app')

@section('title', 'Chi tiết bài tập đã giao')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-button :href="route('teacher.assignments.index')" variant="outline" size="sm">
            ← Quay lại danh sách lớp
        </x-button>
        <x-badge :variant="$assignment->is_visible ? 'success' : 'secondary'">
            Trạng thái: {{ $assignment->is_visible ? 'Đang mở hiển thị' : 'Đang ẩn với học sinh' }}
        </x-badge>
    </div>

    <x-card :accent="true">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-xs font-bold uppercase text-slate-500">Chi tiết bài kiểm tra được giao</div>
                <h2 class="text-xl font-bold text-slate-800 mt-1">{{ $assignment->exam->title ?? $assignment->title }}</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Hình thức: <strong class="text-sky-700">{{ method_exists($assignment, 'typeLabel') ? $assignment->typeLabel() : (($assignment->exam ?? null) ? $assignment->exam->typeLabel() : 'Trắc nghiệm') }}</strong>
                    | Lớp học nhận bài: <strong class="text-slate-800">{{ $assignment->courseClass->class_name }}</strong>
                    | Số bài học viên đã nộp: <strong class="text-red-600">{{ $assignment->submissions_count ?? 0 }} bài</strong>
                </p>
            </div>
            <div class="text-right">
                <div class="text-xs text-slate-500 font-medium">Hạn cuối nộp bài:</div>
                <div class="text-lg font-bold text-red-600">{{ $assignment->due_time ? $assignment->due_time->format('d/m/Y H:i') : 'Không giới hạn' }}</div>
            </div>
        </div>

        @if(($assignment->exam->file_path ?? $assignment->file_path))
            <div class="mt-4 pt-4 border-t border-slate-100">
                <x-button :href="route('teacher.exams.download', [$assignment->exam_id ?? $assignment->id, 'de'])" variant="outline-primary" size="xs">
                    Tải đề bài / File nghe đính kèm từ Ngân hàng đề
                </x-button>
            </div>
        @endif
    </x-card>

    @if(($assignment->exam ?? $assignment)->isEssay())
        <x-card title="NỘI DUNG ĐỀ BÀI TỰ LUẬN">
            <div class="p-4 bg-slate-50 rounded-lg text-sm text-slate-800 whitespace-pre-line leading-relaxed">
                {{ $assignment->exam->content ?? $assignment->content }}
            </div>
        </x-card>
    @else
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-base font-bold text-slate-800">
                DANH SÁCH CÂU HỎI TRONG ĐỀ THI ĐÃ GIAO ({{ ($assignment->exam->questions ?? $assignment->questions)->count() }} câu)
            </h3>
            <x-button :href="route('teacher.exams.export', $assignment->exam_id)" variant="success" size="xs">
                Xuất File câu hỏi (.CSV)
            </x-button>
        </div>

        <div class="space-y-4">
            @forelse(($assignment->exam->questions ?? $assignment->questions) as $index => $question)
                <x-card>
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <span class="font-bold text-slate-800">Câu {{ $index + 1 }}: {{ $question->question_text }}</span>
                        <x-badge variant="secondary">Trắc nghiệm</x-badge>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-sm">
                        @foreach(['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $letter => $field)
                            <div class="px-3 py-2 rounded-lg border {{ $question->correct_option === $letter ? 'border-emerald-400 bg-emerald-50 text-emerald-800 font-bold' : 'bg-slate-50 border-slate-200 text-slate-700' }}">
                                <span class="font-bold mr-1.5">{{ $letter }}.</span> {{ $question->$field }}
                            </div>
                        @endforeach
                    </div>
                </x-card>
            @empty
                <x-card>
                    <div class="py-8 text-center text-sm text-slate-500">
                        Bài kiểm tra trắc nghiệm này chưa có câu hỏi nào trong cơ sở dữ liệu gốc.
                    </div>
                </x-card>
            @endforelse
        </div>
    @endif
</div>
@endsection
