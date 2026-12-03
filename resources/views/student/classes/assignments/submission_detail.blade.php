@extends('layouts.app')

@section('title', 'Chi tiết bài nộp')

@section('content')
<div class="space-y-6">
    <div>
        <x-button :href="route('student.classes.assignments.detail', [$class->id, $distribution->id])" variant="outline" size="sm">
            ← Quay lại lịch sử bài làm
        </x-button>
    </div>

    <x-card :title="'KẾT QUẢ TỔNG QUAN LƯỢT LÀM BÀI #' . $submission->attempt_number">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
            <div class="border border-slate-200 rounded-xl p-4 bg-slate-50">
                <div class="text-xs font-bold text-slate-500">LISTENING GRADE</div>
                <div class="text-2xl font-bold text-sky-700 mt-1">{{ $submission->listening_grade ?? 'N/A' }}</div>
            </div>
            <div class="border border-slate-200 rounded-xl p-4 bg-slate-50">
                <div class="text-xs font-bold text-slate-500">READING GRADE</div>
                <div class="text-2xl font-bold text-emerald-700 mt-1">{{ $submission->reading_grade ?? 'N/A' }}</div>
            </div>
            <div class="border border-slate-200 rounded-xl p-4 bg-slate-50">
                <div class="text-xs font-bold text-slate-500">WRITING GRADE</div>
                <div class="text-2xl font-bold text-amber-600 mt-1">{{ $submission->writing_grade ?? 'Chờ chấm' }}</div>
            </div>
            <div class="border border-slate-200 rounded-xl p-4 bg-slate-50">
                <div class="text-xs font-bold text-slate-500">SPEAKING GRADE</div>
                <div class="text-2xl font-bold text-red-600 mt-1">{{ $submission->speaking_grade ?? 'Chờ chấm' }}</div>
            </div>
        </div>

        @if($submission->teacher_comment)
            <div class="mt-4 p-4 border-l-4 border-l-amber-400 bg-amber-50/50 rounded-lg">
                <div class="text-sm font-bold text-slate-800 mb-1">Nhận xét từ Giáo viên:</div>
                <p class="text-sm text-slate-600 italic">"{{ $submission->teacher_comment }}"</p>
            </div>
        @endif
    </x-card>

    <x-card title="CHI TIẾT ĐÁP ÁN BÀI LÀM">
        <div class="divide-y divide-slate-100 space-y-5">
            @foreach($questions as $question)
                <div class="pt-4 first:pt-0">
                    <h3 class="text-sm font-bold text-slate-800 mb-2">Câu {{ $question->question_number }}: {!! $question->question_text !!}</h3>

                    @if($question->question_type === 'trac_nghiem')
                        @php $studentChoice = $mcAnswers->get($question->id); @endphp
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2 mt-2">
                            @foreach($question->options as $option)
                                @php
                                    $isPicked = $studentChoice && $studentChoice->question_option_id == $option->id;
                                    $cls = 'bg-slate-50 border-slate-200 text-slate-700';
                                    if ($option->is_correct) $cls = 'bg-emerald-600 text-white border-emerald-600';
                                    elseif ($isPicked && !$option->is_correct) $cls = 'bg-red-600 text-white border-red-600';
                                @endphp
                                <div class="p-3 border rounded-lg text-sm flex items-center justify-between gap-2 {{ $cls }}">
                                    <span><strong>{{ $option->option_letter }}.</strong> {{ $option->option_content }}</span>
                                    <span class="flex items-center gap-1">
                                        @if($isPicked) <x-badge variant="gray">Bạn chọn</x-badge> @endif
                                        @if($option->is_correct) <x-badge variant="success">Đáp án đúng</x-badge> @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @elseif($question->question_type === 'dien_tu')
                        @php
                            $fbAnswer = $fbAnswers->get($question->id);
                            $details = $fbAnswer ? ($fbDetails[$fbAnswer->id] ?? collect())->keyBy('blank_order') : collect();
                        @endphp
                        <div class="mt-2 bg-slate-50 p-4 rounded-lg border border-slate-200 space-y-2 text-sm">
                            @foreach($question->keywords as $keyword)
                                @php $studentInput = $details->get($keyword->blank_order); @endphp
                                <div>
                                    <strong>Ô trống #{{ $keyword->blank_order }}:</strong>
                                    Từ khóa đúng: <span class="text-emerald-700 font-bold">{{ $keyword->correct_keyword }}</span> |
                                    Học viên điền:
                                    <span class="{{ $studentInput && $studentInput->is_correct ? 'text-emerald-700 font-bold' : 'text-red-600 font-bold' }}">
                                        {{ $studentInput ? $studentInput->student_input : '(Bỏ trống)' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @elseif($question->question_type === 'writing')
                        @php $writing = $writingAnswers->get($question->id); @endphp
                        <div class="mt-2">
                            <div class="text-xs font-bold text-slate-500 mb-1">Bài viết luận học viên đã nộp (Số từ: {{ $writing->word_count ?? 0 }}):</div>
                            <div class="p-3 border border-slate-200 rounded-lg bg-slate-50 text-sm text-slate-800 whitespace-pre-wrap">
                                {{ $writing ? $writing->essay_content : 'Không nộp nội dung.' }}
                            </div>
                        </div>
                    @elseif($question->question_type === 'speaking')
                        @php $speaking = $speakingAnswers->get($question->id); @endphp
                        <div class="mt-2">
                            <div class="text-xs font-bold text-slate-500 mb-1">File ghi âm học viên đã nộp:</div>
                            @if($speaking && $speaking->audio_file_path)
                                <audio controls class="w-full mt-1">
                                    <source src="{{ asset('storage/' . $speaking->audio_file_path) }}" type="audio/mpeg">
                                    Trình duyệt không hỗ trợ nghe Audio.
                                </audio>
                            @else
                                <p class="text-sm text-red-600 italic">Không có file ghi âm được lưu trữ.</p>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </x-card>

    <x-card class="text-center">
        <h3 class="text-base font-bold text-slate-800 mb-1">Bạn có thắc mắc hoặc phản hồi về bài chấm này?</h3>
        <p class="text-sm text-slate-500 mb-4">Hệ thống hỗ trợ trao đổi trực tiếp với Giảng viên/Trợ giảng phụ trách lớp học thông qua hộp thoại riêng.</p>
        <x-button :href="route('student.classes.assignments.submissions.feedback', [$class->id, $distribution->id, $submission->id])" variant="primary">
            Mở khung chat phản hồi
        </x-button>
    </x-card>
</div>
@endsection
