@extends('layouts.app')

@section('title', 'Đang làm bài tập / Đề thi')

@push('styles')
<style>
    .arena-audio-range {
        -webkit-appearance: none;
        appearance: none;
        height: 4px;
        border-radius: 9999px;
        outline: none;
    }
    .arena-audio-range::-webkit-slider-thumb {
        -webkit-appearance: none;
        appearance: none;
        width: 12px;
        height: 12px;
        border-radius: 9999px;
        background: #C8102E;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 1px rgba(200, 16, 46, 0.35);
        cursor: pointer;
    }
    .arena-audio-range::-moz-range-thumb {
        width: 12px;
        height: 12px;
        border-radius: 9999px;
        background: #C8102E;
        border: 2px solid #ffffff;
        box-shadow: 0 0 0 1px rgba(200, 16, 46, 0.35);
        cursor: pointer;
    }
    .arena-volume-range::-webkit-slider-thumb {
        width: 13px;
        height: 13px;
        background: #ffffff;
        border: 2px solid #f28b82;
        box-shadow: none;
    }
    .arena-volume-range::-moz-range-thumb {
        width: 13px;
        height: 13px;
        background: #ffffff;
        border: 2px solid #f28b82;
        box-shadow: none;
    }
    .arena-time-pill {
        background-color: #C8102E;
        color: #ffffff;
        font-variant-numeric: tabular-nums;
        padding: 2px 10px;
    }
</style>
@endpush

@section('content')
<div x-data="{ confirmOpen: false }" class="space-y-6">
    {{-- Thanh tiêu đề đầu bài & Bộ đếm thời gian cố định --}}
    <div class="sticky top-16 z-10 bg-white rounded-xl border border-slate-200 shadow-sm px-6 py-3 flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <x-badge variant="danger">ĐANG LÀM BÀI #{{ $submission->attempt_number }}</x-badge>
                @if ($studentDeadline)
                    <span class="text-xs text-slate-500">
                        Hạn nộp của bạn: <strong class="text-slate-700">{{ $studentDeadline->format('H:i - d/m/Y') }}</strong>
                    </span>
                @endif
            </div>
            <h2 class="text-lg font-bold text-slate-800">{{ $distribution->assignment->title }}</h2>
            <p class="text-[11px] text-amber-700 mt-0.5">
                Lưu ý: Hệ thống sẽ tự động nộp bài khi hết giờ hoặc khi bạn thoát khỏi màn hình làm bài.
            </p>
        </div>

        @if ($remainingSeconds !== null)
            <div class="text-right">
                <div class="text-xs font-semibold text-slate-500">THỜI GIAN CÒN LẠI</div>
                <div id="countdown-timer" class="text-2xl font-extrabold text-red-600 font-mono">--:--</div>
            </div>
        @endif
    </div>

    {{-- Form làm bài --}}
    <form id="exam-form" action="{{ route('student.classes.assignments.submit', [$class->id, $distribution->id]) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        <input type="hidden" name="submission_id" value="{{ $submission->id }}">
        <input type="hidden" name="submit_method" id="submit-method-input" value="{{ \App\Services\StudentExamService::SUBMIT_MANUAL }}">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Danh sách đoạn văn & câu hỏi bên trái --}}
            <div class="lg:col-span-9 space-y-6">
                @foreach ($passages as $passage)
                    <x-card
                        :title="($passage->skill?->name ? $passage->skill->name . ' - ' : '') . $passage->section . ($passage->title ? ': ' . $passage->title : '')"
                        :subtitle="'Đoạn ' . $passage->order_number"
                        :accent="true"
                    >
                        <div class="space-y-5">
                            @if ($passage->media_type === 'audio' && $passage->media_url)
                                <div
                                    x-data="{
                                        playing: false,
                                        muted: false,
                                        duration: 0,
                                        currentTime: 0,
                                        volume: 1,
                                        loadError: false,
                                        formatTime(sec) {
                                            if (!Number.isFinite(sec) || sec < 0) return '00:00';
                                            const m = Math.floor(sec / 60);
                                            const s = Math.floor(sec % 60);
                                            return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
                                        },
                                        progressPct() {
                                            return this.duration > 0 ? Math.min(100, (this.currentTime / this.duration) * 100) : 0;
                                        },
                                        togglePlay() {
                                            const audio = this.$refs.audio;
                                            if (!audio) return;
                                            if (audio.paused) {
                                                audio.play().then(() => { this.playing = true; }).catch(() => { this.loadError = true; });
                                            } else {
                                                audio.pause();
                                                this.playing = false;
                                            }
                                        },
                                        replay() {
                                            const audio = this.$refs.audio;
                                            if (!audio) return;
                                            audio.currentTime = 0;
                                            this.currentTime = 0;
                                            audio.play().then(() => { this.playing = true; }).catch(() => { this.loadError = true; });
                                        },
                                        seek(val) {
                                            const audio = this.$refs.audio;
                                            if (!audio) return;
                                            audio.currentTime = Number(val);
                                            this.currentTime = audio.currentTime;
                                        },
                                        toggleMute() {
                                            const audio = this.$refs.audio;
                                            if (!audio) return;
                                            audio.muted = !audio.muted;
                                            this.muted = audio.muted;
                                        },
                                        setVolume(val) {
                                            const audio = this.$refs.audio;
                                            if (!audio) return;
                                            this.volume = Number(val);
                                            audio.volume = this.volume;
                                            audio.muted = this.volume === 0;
                                            this.muted = audio.muted;
                                        }
                                    }"
                                    class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2"
                                >
                                    <audio
                                        x-ref="audio"
                                        preload="metadata"
                                        src="{{ $passage->media_url }}"
                                        x-on:loadedmetadata="duration = $refs.audio.duration || 0; loadError = false;"
                                        x-on:timeupdate="currentTime = $refs.audio.currentTime || 0;"
                                        x-on:ended="playing = false;"
                                        x-on:error="loadError = true;"
                                        class="hidden"
                                    ></audio>

                                    <div class="flex items-center gap-3">
                                        <button
                                            type="button"
                                            @click="togglePlay()"
                                            title="Phát / Tạm dừng"
                                            class="w-9 h-9 shrink-0 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-800 flex items-center justify-center transition-colors"
                                        >
                                            <svg x-show="!playing" class="w-4 h-4" style="margin-left: 2px;" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M8 5v14l11-7z"/>
                                            </svg>
                                            <svg x-show="playing" style="display: none;" class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/>
                                            </svg>
                                        </button>

                                        <button
                                            type="button"
                                            @click="replay()"
                                            title="Phát lại từ đầu"
                                            class="w-9 h-9 shrink-0 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-700 flex items-center justify-center transition-colors"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h4V6M3 10a9 9 0 1 1 2.64 6.36"/>
                                            </svg>
                                        </button>

                                        <span
                                            x-text="formatTime(currentTime)"
                                            class="arena-time-pill shrink-0 rounded-full bg-[#C8102E] text-xs font-bold text-white font-mono"
                                        >00:00</span>

                                        <input
                                            type="range"
                                            min="0"
                                            step="0.1"
                                            :max="duration > 0 ? duration : 100"
                                            :value="currentTime"
                                            @input="seek($event.target.value)"
                                            :style="`background: linear-gradient(to right, #C8102E ${progressPct()}%, #E2E8F0 ${progressPct()}%);`"
                                            aria-label="Tiến độ audio"
                                            class="arena-audio-range flex-1 min-w-0 cursor-pointer"
                                        >

                                        <button
                                            type="button"
                                            @click="toggleMute()"
                                            title="Bật / Tắt tiếng"
                                            class="shrink-0 p-1 text-slate-800 hover:text-[#C8102E] transition-colors"
                                        >
                                            <svg x-show="!muted && volume > 0" class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M3 9v6h4l5 5V4L7 9H3zm13.5 3A4.5 4.5 0 0 0 14 7.97v8.05c1.48-.73 2.5-2.25 2.5-4.02zM14 3.23v2.06c2.89.86 5 3.54 5 6.71s-2.11 5.85-5 6.71v2.06c4.01-.91 7-4.49 7-8.77s-2.99-7.86-7-8.77z"/>
                                            </svg>
                                            <svg x-show="muted || volume === 0" style="display: none;" class="w-4 h-4 text-slate-400" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M16.5 12A4.5 4.5 0 0 0 14 7.97v2.21l2.45 2.45c.03-.2.05-.41.05-.63zm2.5 0c0 .94-.2 1.82-.54 2.64l1.51 1.51C20.63 14.91 21 13.5 21 12c0-4.28-2.99-7.86-7-8.77v2.06c2.89.86 5 3.54 5 6.71zM4.27 3 3 4.27 7.73 9H3v6h4l5 5v-6.73l4.25 4.25c-.67.52-1.42.93-2.25 1.18v2.06c1.38-.31 2.63-.95 3.69-1.81L19.73 21 21 19.73l-9-9L4.27 3zM12 4 9.91 6.09 12 8.18V4z"/>
                                            </svg>
                                        </button>

                                        <input
                                            type="range"
                                            min="0"
                                            max="1"
                                            step="0.05"
                                            :value="muted ? 0 : volume"
                                            @input="setVolume($event.target.value)"
                                            :style="`background: linear-gradient(to right, #f28b82 ${(muted ? 0 : volume) * 100}%, #E2E8F0 ${(muted ? 0 : volume) * 100}%);`"
                                            aria-label="Âm lượng"
                                            class="arena-audio-range arena-volume-range w-20 shrink-0 cursor-pointer hidden sm:block"
                                        >
                                    </div>

                                    <p x-show="loadError" style="display: none;" class="mt-2 text-xs text-red-600">
                                        Không thể phát tệp âm thanh trực tiếp.
                                        @if (! empty($passage->file_path) && filter_var($passage->file_path, FILTER_VALIDATE_URL))
                                            <a href="{{ $passage->file_path }}" target="_blank" rel="noopener" class="font-semibold underline">Mở liên kết gốc</a>
                                        @endif
                                    </p>
                                </div>
                            @elseif ($passage->media_type === 'gdrive' && $passage->media_url)
                                <div class="rounded-lg border border-sky-200 bg-sky-50 p-4 space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-xs font-bold uppercase text-sky-800">File âm thanh (Google Drive)</span>
                                        <a href="{{ $passage->file_path }}" target="_blank" rel="noopener" class="text-xs font-semibold text-[#C8102E] hover:underline">
                                            Mở tab mới nếu không phát được
                                        </a>
                                    </div>
                                    <iframe
                                        src="{{ $passage->media_url }}"
                                        class="w-full h-24 rounded-lg border border-sky-200 bg-white"
                                        allow="autoplay"
                                    ></iframe>
                                </div>
                            @elseif ($passage->media_type === 'image' && $passage->media_url)
                                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                                    <img src="{{ $passage->media_url }}" alt="Tài liệu đính kèm" class="max-h-96 mx-auto rounded-lg">
                                </div>
                            @elseif ($passage->media_type === 'link' && $passage->media_url)
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm">
                                    Tài liệu đính kèm:
                                    <a href="{{ $passage->media_url }}" target="_blank" rel="noopener" class="font-semibold text-[#C8102E] hover:underline break-all">
                                        {{ $passage->media_url }}
                                    </a>
                                </div>
                            @endif

                            @if (! empty($passage->content))
                                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-800 leading-relaxed">
                                    {!! nl2br(e($passage->content)) !!}
                                </div>
                            @endif

                            <div class="space-y-4">
                                @foreach ($passage->questions as $question)
                                    <div id="q-box-{{ $question->id }}" class="rounded-xl border border-slate-200 bg-white p-5 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <x-badge variant="gray">Câu {{ $question->question_number }}</x-badge>
                                                <span class="text-xs font-semibold text-slate-500">
                                                    {{ \App\Services\QuestionImportService::QUESTION_TYPES[$question->question_type] ?? $question->question_type }}
                                                </span>
                                            </div>
                                            <x-badge variant="info">{{ rtrim(rtrim(number_format((float) $question->points, 2, '.', ''), '0'), '.') }} điểm</x-badge>
                                        </div>

                                        <div class="text-sm text-slate-800 leading-relaxed">
                                            {!! nl2br(e($question->question_text)) !!}
                                        </div>

                                        <hr class="border-slate-100">

                                        @if (in_array($question->question_type, ['trac_nghiem', 'dung_sai'], true))
                                            <div class="space-y-2">
                                                @foreach ($question->options as $option)
                                                    <label class="flex items-center gap-3 p-3 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 cursor-pointer transition-colors text-sm">
                                                        <input type="radio"
                                                            name="answers[{{ $question->id }}]"
                                                            value="{{ $option->id }}"
                                                            class="question-radio text-[#C8102E] focus:ring-[#C8102E]"
                                                            data-qid="{{ $question->id }}">
                                                        <span><strong>{{ $option->option_letter }}.</strong> {{ $option->option_content }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        @elseif ($question->question_type === 'dien_tu')
                                            <div class="bg-slate-50 p-4 rounded-lg border border-slate-200 space-y-3">
                                                <p class="text-xs font-semibold text-slate-600">Nhập từ khóa tương ứng với các ô trống:</p>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                                    @foreach ($question->keywords as $keyword)
                                                        <div class="flex items-center rounded-lg border border-slate-300 bg-white overflow-hidden">
                                                            <span class="px-2.5 py-1.5 bg-slate-100 text-xs font-bold text-slate-700 border-r border-slate-200 whitespace-nowrap">
                                                                Ô số {{ $keyword->blank_order }}
                                                            </span>
                                                            <input type="text"
                                                                name="answers_blank[{{ $question->id }}][{{ $keyword->blank_order }}]"
                                                                data-qid="{{ $question->id }}"
                                                                class="question-input w-full border-0 px-2.5 py-1.5 text-sm focus:ring-0"
                                                                placeholder="Nhập đáp án...">
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @elseif ($question->question_type === 'writing')
                                            <div>
                                                <textarea name="answers_writing[{{ $question->id }}]" rows="8"
                                                    class="question-textarea w-full rounded-lg border border-slate-300 p-3 text-sm focus:border-[#C8102E] focus:ring-[#C8102E]"
                                                    data-qid="{{ $question->id }}"
                                                    placeholder="Viết bài luận của bạn tại đây..."></textarea>
                                                <div class="text-right text-xs text-slate-500 mt-1.5 font-medium">
                                                    Số từ tạm tính: <span id="word-count-{{ $question->id }}">0</span> từ
                                                </div>
                                            </div>
                                        @elseif ($question->question_type === 'speaking')
                                            <div class="speaking-container bg-slate-50 p-4 rounded-lg border border-slate-200 space-y-3" data-qid="{{ $question->id }}">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <x-button type="button" variant="outline-danger" size="sm" id="btn-start-{{ $question->id }}" onclick="startLiveRecording({{ $question->id }}, {{ (int) ($question->max_recording_time ?? 0) }})">
                                                            Bắt đầu ghi âm trực tiếp
                                                        </x-button>
                                                        <x-button type="button" variant="danger" size="sm" class="hidden" id="btn-stop-{{ $question->id }}" onclick="stopLiveRecording({{ $question->id }})">
                                                            Dừng và Lưu đoạn ghi
                                                        </x-button>
                                                        <span class="text-xs font-bold text-red-600 hidden" id="status-recording-{{ $question->id }}">
                                                            ● Đang thu âm...
                                                        </span>
                                                    </div>
                                                    @if ($question->max_recording_time)
                                                        <span class="text-xs text-slate-500">Tối đa: <strong>{{ $question->max_recording_time }} giây</strong></span>
                                                    @endif
                                                </div>

                                                <div class="hidden" id="preview-container-{{ $question->id }}">
                                                    <div class="text-xs font-semibold text-emerald-700 mb-1">Bản nghe thử của bạn:</div>
                                                    <audio id="audio-playback-{{ $question->id }}" controls class="w-full"></audio>
                                                </div>

                                                {{-- Chỉ cho ghi âm trực tiếp: ô file được ẩn, chỉ dùng để gửi bản ghi âm lên máy chủ --}}
                                                <div class="hidden" aria-hidden="true">
                                                    <input type="file" name="answers_speaking[{{ $question->id }}]" id="speaking-file-{{ $question->id }}"
                                                        data-qid="{{ $question->id }}"
                                                        class="question-file w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" accept="audio/*">
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </x-card>
                @endforeach
            </div>

            {{-- Thanh điều hướng câu hỏi bên phải --}}
            <div class="lg:col-span-3 lg:sticky lg:top-36">
                <x-card title="BẢNG TIẾN ĐỘ CÂU HỎI">
                    <div class="flex flex-wrap gap-2 mb-4">
                        @foreach ($passages as $passage)
                            @foreach ($passage->questions as $question)
                                <a href="#q-box-{{ $question->id }}" id="nav-q-{{ $question->id }}"
                                    class="w-10 h-10 rounded-lg border border-slate-300 flex items-center justify-center text-sm font-semibold text-slate-700 hover:bg-slate-100 btn-nav-question">
                                    {{ $question->question_number }}
                                </a>
                            @endforeach
                        @endforeach
                    </div>

                    <hr class="border-slate-200 mb-4">

                    <x-button type="button" variant="primary" class="w-full" @click="confirmOpen = true">
                        Nộp bài
                    </x-button>
                </x-card>
            </div>
        </div>
    </form>

    {{-- Popup xác nhận nộp bài (HĐ12-HĐ13) --}}
    <div
        x-show="confirmOpen"
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50"
        style="display: none;"
        role="dialog"
        aria-modal="true"
    >
        <div @click.outside="confirmOpen = false" class="w-full max-w-md bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-800">Xác nhận nộp bài</h3>
                <button type="button" @click="confirmOpen = false" class="text-slate-400 hover:text-slate-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="px-6 py-5 text-sm text-slate-600">
                Bạn có chắc chắn muốn nộp bài làm hiện tại? Sau khi nộp sẽ không thể chỉnh sửa và bị trừ 01 lượt làm bài.
            </div>
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
                <x-button type="button" variant="outline" size="sm" @click="confirmOpen = false">
                    Chưa nộp
                </x-button>
                <x-button type="button" variant="primary" size="sm" onclick="submitExamManually()">
                    Đồng ý
                </x-button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
let isSubmittingExam = false;
let recorders = {};
let recordingChunks = {};
let recordingTimers = {};

function markActiveNav(qId) {
    const navBtn = document.getElementById('nav-q-' + qId);
    if (navBtn) {
        navBtn.classList.remove('border-slate-300', 'text-slate-700', 'hover:bg-slate-100');
        navBtn.classList.add('bg-slate-700', 'text-white', 'border-slate-700');
    }
}

function submitExamWithMethod(method, useBeacon = false) {
    if (isSubmittingExam) {
        return;
    }
    isSubmittingExam = true;

    const examForm = document.getElementById('exam-form');
    const methodInput = document.getElementById('submit-method-input');
    if (!examForm || !methodInput) {
        return;
    }
    methodInput.value = method;

    if (useBeacon && navigator.sendBeacon) {
        navigator.sendBeacon(examForm.action, new FormData(examForm));
        return;
    }

    examForm.submit();
}

function submitExamManually() {
    submitExamWithMethod(@json(\App\Services\StudentExamService::SUBMIT_MANUAL), false);
}

document.addEventListener('DOMContentLoaded', function () {
    const remainingInitial = @json($remainingSeconds);
    const timerDisplay = document.getElementById('countdown-timer');

    if (remainingInitial !== null && timerDisplay) {
        const endAt = Date.now() + Math.max(0, remainingInitial) * 1000;

        const formatTime = (totalSeconds) => {
            const hrs = Math.floor(totalSeconds / 3600);
            const mins = Math.floor((totalSeconds % 3600) / 60);
            const secs = totalSeconds % 60;
            const pad = (n) => (n < 10 ? '0' + n : '' + n);
            return hrs > 0
                ? `${pad(hrs)}:${pad(mins)}:${pad(secs)}`
                : `${pad(mins)}:${pad(secs)}`;
        };

        const tick = () => {
            const left = Math.max(0, Math.floor((endAt - Date.now()) / 1000));
            timerDisplay.textContent = formatTime(left);
            if (left <= 0) {
                clearInterval(intervalId);
                submitExamWithMethod(@json(\App\Services\StudentExamService::SUBMIT_TIMEOUT), false);
            }
        };

        tick();
        var intervalId = setInterval(tick, 1000);
    }

    document.querySelectorAll('.question-radio').forEach((radio) => {
        radio.addEventListener('change', function () {
            markActiveNav(this.getAttribute('data-qid'));
        });
    });

    document.querySelectorAll('.question-input').forEach((input) => {
        input.addEventListener('input', function () {
            markActiveNav(this.getAttribute('data-qid'));
        });
    });

    document.querySelectorAll('.question-textarea').forEach((textarea) => {
        textarea.addEventListener('input', function () {
            const qId = this.getAttribute('data-qid');
            markActiveNav(qId);
            const text = this.value.trim();
            const words = text ? text.split(/\s+/).length : 0;
            const counter = document.getElementById('word-count-' + qId);
            if (counter) {
                counter.textContent = words;
            }
        });
    });

    document.querySelectorAll('.question-file').forEach((fileInput) => {
        fileInput.addEventListener('change', function () {
            if (this.files.length > 0) {
                markActiveNav(this.getAttribute('data-qid'));
            }
        });
    });

    // Tự động nộp bài khi học viên chuyển tab / thoát màn hình làm bài
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'hidden' && !isSubmittingExam) {
            submitExamWithMethod(@json(\App\Services\StudentExamService::SUBMIT_EXIT), false);
        }
    });

    window.addEventListener('pagehide', function () {
        if (!isSubmittingExam) {
            submitExamWithMethod(@json(\App\Services\StudentExamService::SUBMIT_EXIT), true);
        }
    });
});

function startLiveRecording(qId, maxSeconds = 0) {
    navigator.mediaDevices.getUserMedia({ audio: true })
        .then((stream) => {
            recordingChunks[qId] = [];
            recorders[qId] = new MediaRecorder(stream);

            recorders[qId].addEventListener('dataavailable', (event) => {
                if (event.data.size > 0) {
                    recordingChunks[qId].push(event.data);
                }
            });

            recorders[qId].addEventListener('stop', () => {
                clearTimeout(recordingTimers[qId]);
                const audioBlob = new Blob(recordingChunks[qId], { type: 'audio/mp3' });
                const audioUrl = URL.createObjectURL(audioBlob);

                document.getElementById(`audio-playback-${qId}`).src = audioUrl;
                document.getElementById(`preview-container-${qId}`).classList.remove('hidden');

                const recordedFile = new File([audioBlob], `browser_record_${qId}.mp3`, { type: 'audio/mp3' });
                const container = new DataTransfer();
                container.items.add(recordedFile);
                document.getElementById(`speaking-file-${qId}`).files = container.files;

                markActiveNav(qId);
                stream.getTracks().forEach((track) => track.stop());
            });

            recorders[qId].start();
            document.getElementById(`btn-start-${qId}`).classList.add('hidden');
            document.getElementById(`btn-stop-${qId}`).classList.remove('hidden');
            document.getElementById(`status-recording-${qId}`).classList.remove('hidden');

            if (maxSeconds > 0) {
                recordingTimers[qId] = setTimeout(() => stopLiveRecording(qId), maxSeconds * 1000);
            }
        })
        .catch((err) => {
            alert('Lỗi truy cập Microphone trình duyệt: ' + err.message);
        });
}

function stopLiveRecording(qId) {
    if (recorders[qId] && recorders[qId].state !== 'inactive') {
        recorders[qId].stop();
        document.getElementById(`btn-start-${qId}`).classList.remove('hidden');
        document.getElementById(`btn-stop-${qId}`).classList.add('hidden');
        document.getElementById(`status-recording-${qId}`).classList.add('hidden');
    }
}
</script>
@endpush
@endsection
