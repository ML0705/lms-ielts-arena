@extends('layouts.app')

@section('title', 'Chấm điểm bài nộp')

@section('content')
<div class="space-y-6">
    <x-card :accent="true">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <x-badge variant="primary" class="mb-2">Workspace chấm điểm giáo viên</x-badge>
                <h2 class="text-xl font-bold text-slate-800">{{ $distribution->assignment->title }}</h2>
                <p class="text-sm text-slate-500 mt-1">
                    Học viên: <strong class="text-[#990000]">{{ $submission->user->name }}</strong>
                    | Lượt làm bài: <strong>#{{ $submission->attempt_number }}</strong>
                </p>
            </div>
            <x-button :href="route('teacher.submissions.index', [$class->id, $distribution->id])" variant="outline" size="sm">
                Quay lại danh sách
            </x-button>
        </div>
    </x-card>

    <form action="{{ route('teacher.submissions.post_grade', [$class->id, $submission->id]) }}" method="POST">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Cột trái: Câu hỏi & Bài làm --}}
            <div class="lg:col-span-8 space-y-5">
                @foreach($questions as $index => $question)
                    <x-card id="q-box-{{ $question->id }}">
                        <div class="mb-3">
                            <x-badge variant="secondary">Câu {{ $question->question_number }}</x-badge>
                        </div>

                        <div class="text-slate-800 font-semibold mb-4 whitespace-pre-wrap">{!! $question->question_text !!}</div>

                        @if($question->question_type === 'trac_nghiem')
                            @php
                                $studentAns = $mcAnswers->get($question->id);
                                $selectedOptionId = $studentAns ? $studentAns->question_option_id : null;
                            @endphp
                            <div class="space-y-2">
                                @foreach($question->options as $option)
                                    @php
                                        $isStudentSelected = ($selectedOptionId == $option->id);
                                        $isCorrectOption = $option->is_correct;
                                        $boxClass = 'bg-slate-50 border-slate-200 text-slate-700';
                                        if ($isCorrectOption) {
                                            $boxClass = 'bg-emerald-50 border-emerald-400 text-emerald-800 font-semibold';
                                        } elseif ($isStudentSelected && !$isCorrectOption) {
                                            $boxClass = 'bg-red-50 border-red-400 text-red-800 font-semibold';
                                        }
                                    @endphp
                                    <div class="p-3 rounded-lg border flex items-center justify-between gap-2 {{ $boxClass }}">
                                        <label class="flex items-center gap-2 text-sm">
                                            <input type="radio" disabled {{ $isStudentSelected ? 'checked' : '' }} class="text-[#990000]">
                                            <span><strong>{{ $option->option_letter }}.</strong> {{ $option->option_content }}</span>
                                        </label>
                                        @if ($isCorrectOption)
                                            <x-badge variant="success">ĐÁP ÁN ĐÚNG</x-badge>
                                        @elseif ($isStudentSelected && !$isCorrectOption)
                                            <x-badge variant="danger">HỌC VIÊN CHỌN SAI</x-badge>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @elseif($question->question_type === 'dien_tu')
                            @php
                                $studentFbMe = $fbAnswers->get($question->id);
                                $details = $studentFbMe ? ($fbDetails[$studentFbMe->id] ?? collect()) : collect();
                            @endphp
                            <x-table :headers="[
                                ['label' => 'Ô trống', 'class' => 'text-center'],
                                ['label' => 'Học viên điền', 'class' => 'text-left'],
                                ['label' => 'Đáp án chính xác', 'class' => 'text-left'],
                                ['label' => 'Kết quả', 'class' => 'text-center'],
                            ]">
                                @foreach($question->keywords as $kw)
                                    @php
                                        $detail = $details->firstWhere('blank_order', $kw->blank_order);
                                        $studentInput = $detail ? $detail->student_input : '—';
                                        $isOk = $detail ? $detail->is_correct : false;
                                    @endphp
                                    <tr>
                                        <td class="px-3 py-2 text-center font-bold">Ô số {{ $kw->blank_order }}</td>
                                        <td class="px-3 py-2 font-semibold {{ $isOk ? 'text-emerald-700' : 'text-red-700 bg-red-50' }}">{{ $studentInput }}</td>
                                        <td class="px-3 py-2 font-bold bg-emerald-50 text-slate-800">{{ $kw->correct_keyword }}</td>
                                        <td class="px-3 py-2 text-center">
                                            @if($isOk)
                                                <x-badge variant="success">Đúng</x-badge>
                                            @else
                                                <x-badge variant="danger">Sai</x-badge>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </x-table>
                        @elseif($question->question_type === 'writing')
                            @php $writing = $writingAnswers->get($question->id); @endphp
                            <div class="space-y-3">
                                <div class="text-xs font-bold uppercase text-slate-500">Bài làm luận của Học viên (Số từ: {{ $writing->word_count ?? 0 }}):</div>
                                <div class="p-3 border border-slate-200 rounded-lg bg-slate-50 text-sm text-slate-800 whitespace-pre-wrap max-h-64 overflow-y-auto">
                                    {{ $writing ? $writing->essay_content : 'Không nộp nội dung bài viết.' }}
                                </div>
                                @if($writing)
                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center bg-amber-50 p-3 rounded-lg border border-amber-200">
                                        <div class="sm:col-span-7">
                                            <div class="text-sm font-bold text-amber-900">Nhập số điểm cho câu Writing này (Thang điểm 9.0):</div>
                                            <div class="text-xs text-slate-500">Ví dụ: 6.5, 7.0, 7.5...</div>
                                        </div>
                                        <div class="sm:col-span-5">
                                            <input type="number" step="0.25" min="0" max="9"
                                                name="writing_scores[{{ $writing->id }}]"
                                                value="{{ $writing->teacher_score }}"
                                                placeholder="0.0 - 9.0"
                                                class="w-full rounded-lg border border-amber-400 bg-white py-2 text-center text-lg font-bold text-[#990000]">
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @elseif($question->question_type === 'speaking')
                            @php $speaking = $speakingAnswers->get($question->id); @endphp
                            <div class="space-y-3">
                                <div class="text-xs font-bold uppercase text-slate-500">File ghi âm học viên nộp:</div>
                                <div class="p-3 border border-slate-200 rounded-lg bg-slate-50">
                                    @if($speaking && $speaking->audio_file_path)
                                        <audio controls class="w-full">
                                            <source src="{{ asset('storage/' . $speaking->audio_file_path) }}" type="audio/mpeg">
                                            Trình duyệt không hỗ trợ phát Audio này.
                                        </audio>
                                    @else
                                        <span class="text-sm text-red-600 italic">Không tìm thấy file thu âm bài làm.</span>
                                    @endif
                                </div>
                                @if($speaking)
                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center bg-sky-50 p-3 rounded-lg border border-sky-200">
                                        <div class="sm:col-span-7">
                                            <div class="text-sm font-bold text-sky-900">Nhập số điểm cho câu Speaking này (Thang điểm 9.0):</div>
                                            <div class="text-xs text-slate-500">Ví dụ: 5.5, 6.0, 6.5...</div>
                                        </div>
                                        <div class="sm:col-span-5">
                                            <input type="number" step="0.25" min="0" max="9"
                                                name="speaking_scores[{{ $speaking->id }}]"
                                                value="{{ $speaking->teacher_score }}"
                                                placeholder="0.0 - 9.0"
                                                class="w-full rounded-lg border border-sky-400 bg-white py-2 text-center text-lg font-bold text-[#990000]">
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </x-card>
                @endforeach
            </div>

            {{-- Cột phải: Panel điểm tổng hợp --}}
            <div class="lg:col-span-4 lg:sticky lg:top-20">
                <x-card title="Điểm số thành phần tự động">
                    <div class="space-y-4">
                        <div>
                            <div class="text-xs font-bold text-slate-500">LISTENING GRADE (Hệ thống)</div>
                            <div class="text-2xl font-bold text-emerald-600 font-mono">
                                {{ $submission->listening_grade !== null ? number_format($submission->listening_grade, 2) : 'N/A' }}
                            </div>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-slate-500">READING GRADE (Hệ thống)</div>
                            <div class="text-2xl font-bold text-emerald-600 font-mono">
                                {{ $submission->reading_grade !== null ? number_format($submission->reading_grade, 2) : 'N/A' }}
                            </div>
                        </div>

                        <hr class="border-slate-200">

                        <x-form-input
                            name="teacher_comment"
                            type="textarea"
                            label="Nhận xét tổng quan của Giáo viên:"
                            rows="4"
                            :value="$submission->teacher_comment"
                            placeholder="Viết lời khuyên, đánh giá điểm mạnh/yếu của học viên tại đây..."
                        />

                        <x-button type="submit" variant="primary" size="lg" class="w-full">
                            Hoàn tất chấm bài
                        </x-button>
                    </div>
                </x-card>
            </div>
        </div>
    </form>
</div>
@endsection
