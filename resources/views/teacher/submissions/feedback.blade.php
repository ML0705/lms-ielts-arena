@extends('layouts.app')
{{-- [M4 - Người 4] 2.1.14 Kết quả bài làm bên trái và Khung chat phản hồi bên phải cho Giáo viên (HĐ15). --}}

@section('title', 'Phản hồi học viên')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-button :href="route('teacher.submissions.index', [$class->id, $distribution->id])" variant="outline" size="sm">
            ← Quay lại danh sách bài nộp
        </x-button>

        @if ($isClassEnded)
            <x-badge variant="warning">Lớp học đã phê duyệt tổng kết, không thể sửa điểm</x-badge>
        @else
            <x-button :href="route('teacher.submissions.grade', [$class->id, $submission->id])" variant="primary" size="sm">
                Sửa điểm bài làm
            </x-button>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Cột trái: Kết quả bài làm & đáp án --}}
        <div class="lg:col-span-7 space-y-5">
            <x-card :accent="true" :title="'KẾT QUẢ BÀI LÀM - ' . $submission->user->name" :subtitle="$distribution->assignment->title . ' | Lượt #' . $submission->attempt_number">
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-center">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5">
                        <div class="text-[11px] font-bold text-slate-500">LISTENING</div>
                        <div class="text-lg font-bold text-sky-700 mt-0.5">{{ $submission->listening_grade !== null ? number_format($submission->listening_grade, 1) : 'N/A' }}</div>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5">
                        <div class="text-[11px] font-bold text-slate-500">READING</div>
                        <div class="text-lg font-bold text-emerald-700 mt-0.5">{{ $submission->reading_grade !== null ? number_format($submission->reading_grade, 1) : 'N/A' }}</div>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5">
                        <div class="text-[11px] font-bold text-slate-500">WRITING</div>
                        <div class="text-lg font-bold text-amber-700 mt-0.5">{{ $submission->writing_grade !== null ? number_format($submission->writing_grade, 1) : '—' }}</div>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5">
                        <div class="text-[11px] font-bold text-slate-500">SPEAKING</div>
                        <div class="text-lg font-bold text-red-700 mt-0.5">{{ $submission->speaking_grade !== null ? number_format($submission->speaking_grade, 1) : '—' }}</div>
                    </div>
                    <div class="rounded-lg border border-sky-200 bg-sky-50 p-2.5">
                        <div class="text-[11px] font-bold text-sky-700">OVERALL</div>
                        <div class="text-lg font-extrabold text-[#990000] mt-0.5">{{ $submission->total_grade !== null ? number_format($submission->total_grade, 1) : 'Chờ chấm' }}</div>
                    </div>
                </div>

                @if ($submission->teacher_comment)
                    <div class="mt-4 rounded-lg border-l-4 border-l-amber-400 bg-amber-50/50 p-3 text-xs text-slate-700">
                        <strong>Nhận xét:</strong> {{ $submission->teacher_comment }}
                    </div>
                @endif

                @if ($gradeHistories->isNotEmpty())
                    <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-3">
                        <div class="text-xs font-bold uppercase text-slate-600 mb-1.5">Lịch sử thay đổi điểm</div>
                        <ul class="space-y-1 text-xs text-slate-600">
                            @foreach ($gradeHistories as $hist)
                                <li>
                                    <span class="font-mono text-slate-400">{{ \Illuminate\Support\Carbon::parse($hist->changed_at)->format('d/m/Y H:i') }}:</span>
                                    <strong>{{ number_format((float) $hist->old_grade, 1) }}</strong> → <strong class="text-[#990000]">{{ number_format((float) $hist->new_grade, 1) }}</strong>
                                    @if ($hist->reason)
                                        <span>({{ $hist->reason }})</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </x-card>

            <x-card title="CHI TIẾT BÀI LÀM CỦA HỌC VIÊN">
                <div class="space-y-5">
                    @foreach ($passages as $passage)
                        <div class="space-y-3">
                            <div class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-bold uppercase text-slate-700">
                                {{ ($passage->skill?->name ? $passage->skill->name . ' - ' : '') . $passage->section . ($passage->title ? ': ' . $passage->title : '') }}
                            </div>

                            @foreach ($passage->questions as $question)
                                <div class="rounded-lg border border-slate-200 p-3 space-y-2 text-sm">
                                    <div class="font-bold text-slate-800">Câu {{ $question->question_number }}: {!! nl2br(e($question->question_text)) !!}</div>

                                    @if (in_array($question->question_type, ['trac_nghiem', 'dung_sai'], true))
                                        @php $picked = $mcAnswers->get($question->id); @endphp
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-xs">
                                            @foreach ($question->options as $opt)
                                                <div class="p-2 rounded border {{ $opt->is_correct ? 'bg-emerald-50 border-emerald-300 font-semibold' : ($picked && $picked->question_option_id == $opt->id ? 'bg-red-50 border-red-300' : 'bg-white border-slate-200') }}">
                                                    <strong>{{ $opt->option_letter }}.</strong> {{ $opt->option_content }}
                                                    @if ($picked && $picked->question_option_id == $opt->id)
                                                        <span class="ml-1 text-[10px] font-bold">(HV chọn)</span>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @elseif ($question->question_type === 'dien_tu')
                                        @php
                                            $fbAnswer = $fbAnswers->get($question->id);
                                            $details = $fbAnswer ? ($fbDetails[$fbAnswer->id] ?? collect())->keyBy('blank_order') : collect();
                                        @endphp
                                        <div class="text-xs space-y-1">
                                            @foreach ($question->keywords as $kw)
                                                @php $detail = $details->get($kw->blank_order); @endphp
                                                <div>
                                                    Ô #{{ $kw->blank_order }}: Đáp án <strong class="text-emerald-700">{{ $kw->correct_keyword }}</strong> |
                                                    HV điền: <strong class="{{ $detail && $detail->is_correct ? 'text-emerald-700' : 'text-red-600' }}">{{ $detail?->student_input ?: '—' }}</strong>
                                                </div>
                                            @endforeach
                                        </div>
                                    @elseif ($question->question_type === 'writing')
                                        @php $writing = $writingAnswers->get($question->id); @endphp
                                        <div class="text-xs text-slate-600 bg-slate-50 p-2.5 rounded border border-slate-200 whitespace-pre-wrap">{{ $writing && filled($writing->essay_content) ? $writing->essay_content : 'Không nộp nội dung.' }}</div>
                                        <div class="text-xs font-semibold text-amber-800">Điểm hiện tại: {{ $writing && $writing->teacher_score !== null ? number_format((float) $writing->teacher_score, 1) : 'Chờ chấm' }}</div>
                                    @elseif ($question->question_type === 'speaking')
                                        @php $speaking = $speakingAnswers->get($question->id); @endphp
                                        @if ($speaking && filled($speaking->audio_file_path))
                                            <audio controls class="w-full">
                                                <source src="{{ route('teacher.submissions.speaking_audio', [$class->id, $submission->id, $speaking->id]) }}">
                                            </audio>
                                        @endif
                                        <div class="text-xs font-semibold text-sky-800">Điểm hiện tại: {{ $speaking && $speaking->teacher_score !== null ? number_format((float) $speaking->teacher_score, 1) : 'Chờ chấm' }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </x-card>
        </div>

        {{-- Cột phải: Khung chat phản hồi --}}
        <div class="lg:col-span-5 lg:sticky lg:top-20">
            <x-card :padding="false">
                <div class="bg-[#990000] text-white px-5 py-3.5 flex items-center justify-between gap-2">
                    <div class="font-bold text-sm">
                        PHẢN HỒI: <span class="text-amber-300 uppercase">{{ $submission->user->name }}</span>
                    </div>
                    <x-badge variant="secondary">Mã HV: {{ $submission->user->id }}</x-badge>
                </div>

                <div class="chat-box p-5 h-96 overflow-y-auto bg-slate-50 space-y-4">
                    @forelse($chats as $chat)
                        @php $isMe = ($chat->user_id === Auth::id()); @endphp
                        <div class="flex {{ $isMe ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-xs sm:max-w-sm">
                                <div class="text-xs text-slate-500 mb-1 {{ $isMe ? 'text-right' : '' }}">
                                    <strong>{{ $chat->user->name }}</strong> ({{ $chat->user->role === 'teacher' ? 'Giảng viên' : 'Học viên' }})
                                </div>
                                <div class="p-3 rounded-xl shadow-sm text-sm whitespace-pre-wrap {{ $isMe ? 'bg-[#990000] text-white' : 'bg-white text-slate-800 border border-slate-200' }}">{{ $chat->content }}</div>
                                <div class="text-[11px] text-slate-400 mt-1 text-right font-mono">
                                    {{ \Carbon\Carbon::parse($chat->created_at)->format('H:i d/m/Y') }}
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-sm text-slate-500 py-12">
                            Chưa có lịch sử hội thoại nào cho bài nộp này.
                        </div>
                    @endforelse
                </div>

                <div class="p-4 bg-white border-t border-slate-200">
                    <form action="{{ route('teacher.submissions.feedback.send', [$class->id, $submission->id]) }}" method="POST" class="space-y-3">
                        @csrf
                        <x-form-input
                            name="content"
                            type="textarea"
                            rows="3"
                            placeholder="Nhập câu trả lời, nhận xét giải thích hoặc hướng dẫn bổ sung cho học viên..."
                            :required="true"
                        />
                        <div class="flex justify-end">
                            <x-button type="submit" variant="primary">Gửi phản hồi</x-button>
                        </div>
                    </form>
                </div>
            </x-card>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chatBox = document.querySelector('.chat-box');
    if (chatBox) {
        chatBox.scrollTop = chatBox.scrollHeight;
    }
});
</script>
@endpush
@endsection
