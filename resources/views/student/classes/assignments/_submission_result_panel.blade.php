<div class="space-y-6">
    <x-card :title="'KẾT QUẢ LƯỢT LÀM BÀI #' . $submission->attempt_number">
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-center">
            <div class="border border-slate-200 rounded-xl p-3 bg-slate-50">
                <div class="text-[11px] font-bold text-slate-500">LISTENING</div>
                <div class="text-xl font-bold text-sky-700 mt-1">
                    @if ($submission->listening_grade !== null)
                        {{ number_format($submission->listening_grade, 1) }}
                    @else
                        {{ ($skillPresence['listening'] ?? false) ? 'Chờ chấm' : 'N/A' }}
                    @endif
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl p-3 bg-slate-50">
                <div class="text-[11px] font-bold text-slate-500">READING</div>
                <div class="text-xl font-bold text-emerald-700 mt-1">
                    @if ($submission->reading_grade !== null)
                        {{ number_format($submission->reading_grade, 1) }}
                    @else
                        {{ ($skillPresence['reading'] ?? false) ? 'Chờ chấm' : 'N/A' }}
                    @endif
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl p-3 bg-slate-50">
                <div class="text-[11px] font-bold text-slate-500">WRITING</div>
                <div class="text-base font-bold text-amber-600 mt-1.5">
                    @if ($submission->writing_grade !== null)
                        <span class="text-xl">{{ number_format($submission->writing_grade, 1) }}</span>
                    @else
                        {{ ($skillPresence['writing'] ?? false) ? 'Chờ chấm' : 'N/A' }}
                    @endif
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl p-3 bg-slate-50">
                <div class="text-[11px] font-bold text-slate-500">SPEAKING</div>
                <div class="text-base font-bold text-red-600 mt-1.5">
                    @if ($submission->speaking_grade !== null)
                        <span class="text-xl">{{ number_format($submission->speaking_grade, 1) }}</span>
                    @else
                        {{ ($skillPresence['speaking'] ?? false) ? 'Chờ chấm' : 'N/A' }}
                    @endif
                </div>
            </div>

            <div class="border border-sky-200 rounded-xl p-3 bg-sky-50">
                <div class="text-[11px] font-bold text-sky-700">OVERALL</div>
                <div class="text-base font-extrabold text-[#990000] mt-1.5">
                    @if ($submission->total_grade !== null)
                        <span class="text-xl">{{ number_format($submission->total_grade, 1) }}</span>
                    @else
                        Chờ chấm
                    @endif
                </div>
            </div>
        </div>

        @if ($submission->teacher_comment)
            <div class="mt-4 p-4 border-l-4 border-l-amber-400 bg-amber-50/50 rounded-lg">
                <div class="text-sm font-bold text-slate-800 mb-1">Nhận xét từ Giáo viên:</div>
                <p class="text-sm text-slate-600 italic">"{{ $submission->teacher_comment }}"</p>
            </div>
        @endif

        @if (! empty($gradeHistories) && $gradeHistories->isNotEmpty())
            <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-3">
                <div class="text-xs font-bold uppercase text-slate-600 mb-2">Lịch sử cập nhật điểm</div>
                <ul class="space-y-1 text-xs text-slate-600">
                    @foreach ($gradeHistories as $hist)
                        <li>
                            <span class="font-mono text-slate-400">{{ \Illuminate\Support\Carbon::parse($hist->changed_at)->format('d/m/Y H:i') }}:</span>
                            <strong>{{ number_format((float) $hist->old_grade, 1) }}</strong> → <strong class="text-[#990000]">{{ number_format((float) $hist->new_grade, 1) }}</strong>
                            @if ($hist->reason)
                                <span class="text-slate-500">({{ $hist->reason }})</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-card>

    <x-card title="CHI TIẾT ĐÁP ÁN BÀI LÀM">
        <div class="space-y-6">
            @foreach ($passages as $passage)
                <div class="space-y-4">
                    <div class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-bold uppercase text-slate-700">
                        {{ ($passage->skill?->name ? $passage->skill->name . ' - ' : '') . $passage->section . ($passage->title ? ': ' . $passage->title : '') }}
                    </div>

                    @if (! empty($passage->content))
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700 leading-relaxed">
                            {!! nl2br(e($passage->content)) !!}
                        </div>
                    @endif

                    @foreach ($passage->questions as $question)
                        <div class="pt-3 border-t border-slate-100 first:border-t-0 first:pt-0">
                            <h3 class="text-sm font-bold text-slate-800 mb-2">
                                Câu {{ $question->question_number }}: {!! nl2br(e($question->question_text)) !!}
                            </h3>

                            @if (in_array($question->question_type, ['trac_nghiem', 'dung_sai'], true))
                                @php $studentChoice = $mcAnswers->get($question->id); @endphp
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2 mt-2">
                                    @foreach ($question->options as $option)
                                        @php
                                            $isPicked = $studentChoice && $studentChoice->question_option_id == $option->id;
                                            $cls = 'bg-slate-50 border-slate-200 text-slate-700';
                                            if ($option->is_correct) {
                                                $cls = 'bg-emerald-50 border-emerald-400 text-emerald-900 font-semibold';
                                            } elseif ($isPicked && !$option->is_correct) {
                                                $cls = 'bg-red-50 border-red-400 text-red-900 font-semibold';
                                            }
                                        @endphp
                                        <div class="p-3 border rounded-lg text-sm flex items-center justify-between gap-2 {{ $cls }}">
                                            <span><strong>{{ $option->option_letter }}.</strong> {{ $option->option_content }}</span>
                                            <span class="flex items-center gap-1">
                                                @if ($isPicked) <x-badge variant="gray">Bạn chọn</x-badge> @endif
                                                @if ($option->is_correct) <x-badge variant="success">Đáp án đúng</x-badge> @endif
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif ($question->question_type === 'dien_tu')
                                @php
                                    $fbAnswer = $fbAnswers->get($question->id);
                                    $details = $fbAnswer ? ($fbDetails[$fbAnswer->id] ?? collect())->keyBy('blank_order') : collect();
                                @endphp
                                <div class="mt-2 bg-slate-50 p-4 rounded-lg border border-slate-200 space-y-2 text-sm">
                                    @foreach ($question->keywords as $keyword)
                                        @php $studentInput = $details->get($keyword->blank_order); @endphp
                                        <div>
                                            <strong>Ô trống #{{ $keyword->blank_order }}:</strong>
                                            Từ khóa đúng: <span class="text-emerald-700 font-bold">{{ $keyword->correct_keyword }}</span> |
                                            Học viên điền:
                                            <span class="{{ $studentInput && $studentInput->is_correct ? 'text-emerald-700 font-bold' : 'text-red-600 font-bold' }}">
                                                {{ $studentInput && $studentInput->student_input !== '' ? $studentInput->student_input : '(Bỏ trống)' }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif ($question->question_type === 'writing')
                                @php $writing = $writingAnswers->get($question->id); @endphp
                                <div class="mt-2 space-y-2">
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-500">
                                        <span>Bài viết luận học viên đã nộp (Số từ: {{ $writing->word_count ?? 0 }}):</span>
                                        <span class="text-amber-700">
                                            Điểm: {{ $writing && $writing->teacher_score !== null ? number_format((float) $writing->teacher_score, 1) : 'Chờ chấm' }}
                                        </span>
                                    </div>
                                    <div class="p-3 border border-slate-200 rounded-lg bg-slate-50 text-sm text-slate-800 whitespace-pre-wrap">
                                        {{ $writing && filled($writing->essay_content) ? $writing->essay_content : 'Không nộp nội dung.' }}
                                    </div>
                                </div>
                            @elseif ($question->question_type === 'speaking')
                                @php $speaking = $speakingAnswers->get($question->id); @endphp
                                <div class="mt-2 space-y-2">
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-500">
                                        <span>File ghi âm học viên đã nộp:</span>
                                        <span class="text-red-700">
                                            Điểm: {{ $speaking && $speaking->teacher_score !== null ? number_format((float) $speaking->teacher_score, 1) : 'Chờ chấm' }}
                                        </span>
                                    </div>
                                    @if ($speaking && filled($speaking->audio_file_path))
                                        <audio controls class="w-full mt-1">
                                            <source src="{{ route('student.classes.assignments.submissions.speaking_audio', [$class->id, $distribution->id, $submission->id, $speaking->id]) }}">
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
            @endforeach
        </div>
    </x-card>
</div>
