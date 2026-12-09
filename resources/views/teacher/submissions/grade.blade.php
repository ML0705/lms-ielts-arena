@extends('layouts.app')

@section('title', 'Chấm điểm bài nộp')

@section('content')
<div class="space-y-6">
    <x-card :accent="true">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <x-badge variant="primary" class="mb-2">{{ $isRegrading ? 'Sửa điểm bài làm' : 'Workspace chấm điểm giáo viên' }}</x-badge>
                <h2 class="text-xl font-bold text-slate-800">{{ $distribution->assignment->title }}</h2>
                <p class="text-sm text-slate-500 mt-1">
                    Học viên: <strong class="text-[#990000]">{{ $submission->user->name }}</strong>
                    | Lượt làm bài: <strong>#{{ $submission->attempt_number }}</strong>
                    @if ($submission->submit_method)
                        | Hình thức: <strong>{{ $submission->submit_method }}</strong>
                    @endif
                </p>
            </div>
            <x-button :href="route('teacher.submissions.index', [$class->id, $distribution->id])" variant="outline" size="sm">
                ← Quay lại danh sách
            </x-button>
        </div>
    </x-card>

    @if ($isClassEnded)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
            Lớp học đã phê duyệt tổng kết, không thể sửa điểm.
        </div>
    @endif

    <form action="{{ route('teacher.submissions.post_grade', [$class->id, $submission->id]) }}" method="POST">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Cột trái: Đoạn văn, Câu hỏi & Bài làm --}}
            <div class="lg:col-span-8 space-y-6">
                @foreach ($passages as $passage)
                    <x-card
                        :title="($passage->skill?->name ? $passage->skill->name . ' - ' : '') . $passage->section . ($passage->title ? ': ' . $passage->title : '')"
                        :subtitle="'Đoạn ' . $passage->order_number"
                    >
                        <div class="space-y-4">
                            @if (! empty($passage->content))
                                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">
                                    {!! nl2br(e($passage->content)) !!}
                                </div>
                            @endif

                            @foreach ($passage->questions as $question)
                                <div id="q-box-{{ $question->id }}" class="rounded-xl border border-slate-200 p-4 space-y-3 bg-white">
                                    <div class="flex items-center justify-between gap-2">
                                        <x-badge variant="secondary">Câu {{ $question->question_number }}</x-badge>
                                        <x-badge variant="info">{{ rtrim(rtrim(number_format((float) $question->points, 2, '.', ''), '0'), '.') }} điểm</x-badge>
                                    </div>

                                    <div class="text-slate-800 font-semibold whitespace-pre-wrap">{!! nl2br(e($question->question_text)) !!}</div>

                                    @if (in_array($question->question_type, ['trac_nghiem', 'dung_sai'], true))
                                        @php
                                            $studentAns = $mcAnswers->get($question->id);
                                            $selectedOptionId = $studentAns ? $studentAns->question_option_id : null;
                                        @endphp
                                        <div class="space-y-2">
                                            @foreach ($question->options as $option)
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
                                    @elseif ($question->question_type === 'dien_tu')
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
                                            @foreach ($question->keywords as $kw)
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
                                                        @if ($isOk)
                                                            <x-badge variant="success">Đúng</x-badge>
                                                        @else
                                                            <x-badge variant="danger">Sai</x-badge>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </x-table>
                                    @elseif ($question->question_type === 'writing')
                                        @php
                                            $writing = $writingAnswers->get($question->id);
                                            $wErrKey = $writing ? "writing_scores.{$writing->id}" : '';
                                        @endphp
                                        <div class="space-y-3">
                                            <div class="text-xs font-bold uppercase text-slate-500">Bài làm luận của Học viên (Số từ: {{ $writing->word_count ?? 0 }}):</div>
                                            <div class="p-3 border border-slate-200 rounded-lg bg-slate-50 text-sm text-slate-800 whitespace-pre-wrap max-h-64 overflow-y-auto">
                                                {{ $writing && filled($writing->essay_content) ? $writing->essay_content : 'Không nộp nội dung bài viết.' }}
                                            </div>
                                            @if ($writing)
                                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center bg-amber-50 p-3 rounded-lg border {{ $errors->has($wErrKey) ? 'border-red-500' : 'border-amber-200' }}">
                                                    <div class="sm:col-span-7">
                                                        <div class="text-sm font-bold text-amber-900">Nhập điểm Writing (Thang điểm 0.0 – 9.0):</div>
                                                        <div class="text-xs text-slate-500">Ví dụ: 6.5, 7.0, 7.5...</div>
                                                        @error($wErrKey)
                                                            <div class="text-xs font-semibold text-red-600 mt-1">{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                    <div class="sm:col-span-5">
                                                        <input type="number" step="0.5" min="0" max="9"
                                                            name="writing_scores[{{ $writing->id }}]"
                                                            value="{{ old($wErrKey, $writing->teacher_score) }}"
                                                            @disabled($isClassEnded)
                                                            placeholder="0.0 - 9.0"
                                                            class="w-full rounded-lg border {{ $errors->has($wErrKey) ? 'border-red-500' : 'border-amber-400' }} bg-white py-2 text-center text-lg font-bold text-[#990000] disabled:bg-slate-100 disabled:text-slate-400">
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @elseif ($question->question_type === 'speaking')
                                        @php
                                            $speaking = $speakingAnswers->get($question->id);
                                            $sErrKey = $speaking ? "speaking_scores.{$speaking->id}" : '';
                                        @endphp
                                        <div class="space-y-3">
                                            <div class="text-xs font-bold uppercase text-slate-500">File ghi âm học viên nộp:</div>
                                            <div class="p-3 border border-slate-200 rounded-lg bg-slate-50">
                                                @if ($speaking && filled($speaking->audio_file_path))
                                                    <audio controls class="w-full">
                                                        <source src="{{ route('teacher.submissions.speaking_audio', [$class->id, $submission->id, $speaking->id]) }}">
                                                        Trình duyệt không hỗ trợ phát Audio này.
                                                    </audio>
                                                @else
                                                    <span class="text-sm text-red-600 italic">Không tìm thấy file thu âm bài làm.</span>
                                                @endif
                                            </div>
                                            @if ($speaking)
                                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center bg-sky-50 p-3 rounded-lg border {{ $errors->has($sErrKey) ? 'border-red-500' : 'border-sky-200' }}">
                                                    <div class="sm:col-span-7">
                                                        <div class="text-sm font-bold text-sky-900">Nhập điểm Speaking (Thang điểm 0.0 – 9.0):</div>
                                                        <div class="text-xs text-slate-500">Ví dụ: 5.5, 6.0, 6.5...</div>
                                                        @error($sErrKey)
                                                            <div class="text-xs font-semibold text-red-600 mt-1">{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                    <div class="sm:col-span-5">
                                                        <input type="number" step="0.5" min="0" max="9"
                                                            name="speaking_scores[{{ $speaking->id }}]"
                                                            value="{{ old($sErrKey, $speaking->teacher_score) }}"
                                                            @disabled($isClassEnded)
                                                            placeholder="0.0 - 9.0"
                                                            class="w-full rounded-lg border {{ $errors->has($sErrKey) ? 'border-red-500' : 'border-sky-400' }} bg-white py-2 text-center text-lg font-bold text-[#990000] disabled:bg-slate-100 disabled:text-slate-400">
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </x-card>
                @endforeach
            </div>

            {{-- Cột phải: Panel điểm tổng hợp --}}
            <div class="lg:col-span-4 lg:sticky lg:top-20">
                <x-card title="Điểm số thành phần &amp; Nhận xét">
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
                                <div class="text-[11px] font-bold text-slate-500">LISTENING</div>
                                <div class="text-xl font-bold text-emerald-600 font-mono">
                                    {{ $submission->listening_grade !== null ? number_format($submission->listening_grade, 1) : 'N/A' }}
                                </div>
                            </div>
                            <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
                                <div class="text-[11px] font-bold text-slate-500">READING</div>
                                <div class="text-xl font-bold text-emerald-600 font-mono">
                                    {{ $submission->reading_grade !== null ? number_format($submission->reading_grade, 1) : 'N/A' }}
                                </div>
                            </div>
                        </div>

                        <div class="rounded-lg bg-sky-50 border border-sky-200 p-3 text-center">
                            <div class="text-[11px] font-bold uppercase text-slate-500">OVERALL HIỆN TẠI</div>
                            <div class="text-2xl font-extrabold text-sky-700 font-mono">
                                {{ $submission->total_grade !== null ? number_format($submission->total_grade, 1) : 'Chờ chấm' }}
                            </div>
                        </div>

                        <hr class="border-slate-200">

                        <x-form-input
                            name="teacher_comment"
                            type="textarea"
                            label="Nhận xét tổng quan của Giáo viên:"
                            rows="4"
                            :value="$submission->teacher_comment"
                            :disabled="$isClassEnded"
                            placeholder="Viết lời khuyên, đánh giá điểm mạnh/yếu của học viên tại đây..."
                        />

                        @if ($isRegrading && ! $isClassEnded)
                            <x-form-input
                                name="reason"
                                type="text"
                                label="Lý do sửa điểm (tùy chọn):"
                                placeholder="VD: Cộng lại điểm bài viết theo phản hồi..."
                            />
                        @endif

                        @unless ($isClassEnded)
                            <x-button type="submit" variant="primary" size="lg" class="w-full">
                                {{ $isRegrading ? 'Lưu điểm' : 'Hoàn tất chấm bài' }}
                            </x-button>
                        @endunless

                        @if ($gradeHistories->isNotEmpty())
                            <hr class="border-slate-200">
                            <div>
                                <div class="text-xs font-bold uppercase text-slate-500 mb-2">Lịch sử thay đổi điểm</div>
                                <ul class="space-y-1 text-xs text-slate-600">
                                    @foreach ($gradeHistories as $hist)
                                        <li>
                                            <span class="font-mono text-slate-400">{{ \Illuminate\Support\Carbon::parse($hist->changed_at)->format('d/m H:i') }}:</span>
                                            <strong>{{ number_format((float) $hist->old_grade, 1) }}</strong> → <strong class="text-[#990000]">{{ number_format((float) $hist->new_grade, 1) }}</strong>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </x-card>
            </div>
        </div>
    </form>
</div>
@endsection
