@extends('layouts.app')

@section('title', 'Đang làm bài tập / Đề thi')

@section('content')
<div class="space-y-6">
    {{-- Thanh tiêu đề đầu bài & Bộ đếm thời gian cố định --}}
    <div class="sticky top-16 z-10 bg-white rounded-xl border border-slate-200 shadow-sm px-6 py-3 flex flex-wrap items-center justify-between gap-4">
        <div>
            <x-badge variant="danger" class="mb-1">EXAM WORKING WORKSPACE</x-badge>
            <h2 class="text-lg font-bold text-slate-800">{{ $distribution->assignment->title }}</h2>
        </div>
        @if($distribution->duration_minutes)
            <div class="text-right">
                <div class="text-xs font-semibold text-slate-500">THỜI GIAN CÒN LẠI</div>
                <div id="countdown-timer" class="text-2xl font-extrabold text-red-600 font-mono">--:--</div>
            </div>
        @endif
    </div>

    {{-- Form làm bài --}}
    <form id="exam-form" action="{{ route('student.classes.assignments.submit', [$class->id, $distribution->id]) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

        @if($distribution->assignment->file_path)
            <x-card class="bg-slate-50">
                <div class="flex flex-wrap items-center gap-4">
                    <span class="text-sm font-bold text-slate-800">FILE ÂM THANH BÀI THI:</span>
                    <audio controls class="flex-1 min-w-[240px]">
                        <source src="{{ asset('storage/' . $distribution->assignment->file_path) }}" type="audio/mpeg">
                        Trình duyệt không hỗ trợ nghe Audio.
                    </audio>
                </div>
            </x-card>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Danh sách câu hỏi bên trái --}}
            <div class="lg:col-span-9 space-y-5">
                @foreach($distribution->assignment->questions as $index => $question)
                    <x-card id="q-box-{{ $question->id }}" class="card-question">
                        <div class="flex items-center gap-2 mb-3">
                            <x-badge variant="gray">Câu {{ $question->question_number }}</x-badge>
                            <span class="text-xs font-bold">
                                @if($question->skill_id == 1) <span class="text-sky-600">[Listening]</span>
                                @elseif($question->skill_id == 2) <span class="text-emerald-600">[Reading]</span>
                                @elseif($question->skill_id == 3) <span class="text-indigo-600">[Writing]</span>
                                @elseif($question->skill_id == 4) <span class="text-amber-600">[Speaking]</span>
                                @endif
                            </span>
                        </div>

                        <div class="text-slate-800 mb-4 text-sm leading-relaxed">
                            {!! nl2br(e($question->question_text)) !!}
                        </div>

                        <hr class="border-slate-200 mb-4">

                        @if($question->question_type === 'trac_nghiem')
                            <div class="space-y-2">
                                @foreach($question->options as $option)
                                    <label class="flex items-center gap-3 p-3 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 cursor-pointer transition-colors text-sm">
                                        <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option->id }}" class="question-radio text-[#990000] focus:ring-[#990000]" data-qid="{{ $question->id }}">
                                        <span><strong>{{ $option->option_letter }}.</strong> {{ $option->option_content }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @elseif($question->question_type === 'dien_tu')
                            <div class="bg-slate-50 p-4 rounded-lg border border-slate-200 space-y-3">
                                <p class="text-xs font-semibold text-slate-600">Nhập từ khóa tương ứng với các ô trống:</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                    @foreach($question->keywords as $keyword)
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
                        @elseif($question->question_type === 'writing')
                            <div>
                                <textarea name="answers_writing[{{ $question->id }}]" rows="10"
                                    class="question-textarea w-full rounded-lg border border-slate-300 p-3 text-sm focus:border-[#990000] focus:ring-[#990000]"
                                    data-qid="{{ $question->id }}"
                                    placeholder="Viết bài luận của bạn tại đây..."></textarea>
                                <div class="text-right text-xs text-slate-500 mt-1.5 font-medium">
                                    Số từ tạm tính: <span id="word-count-{{ $question->id }}">0</span> từ
                                </div>
                            </div>
                        @elseif($question->question_type === 'speaking')
                            <div class="speaking-container bg-slate-50 p-4 rounded-lg border border-slate-200 space-y-3" data-qid="{{ $question->id }}">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-button type="button" variant="outline-danger" size="sm" id="btn-start-{{ $question->id }}" onclick="startLiveRecording({{ $question->id }})">
                                        Bắt đầu ghi âm trực tiếp
                                    </x-button>
                                    <x-button type="button" variant="danger" size="sm" class="hidden" id="btn-stop-{{ $question->id }}" onclick="stopLiveRecording({{ $question->id }})">
                                        Dừng và Lưu đoạn ghi
                                    </x-button>
                                    <span class="text-xs font-bold text-red-600 hidden" id="status-recording-{{ $question->id }}">
                                        ● Đang thu âm...
                                    </span>
                                </div>

                                <div class="hidden" id="preview-container-{{ $question->id }}">
                                    <div class="text-xs font-semibold text-emerald-700 mb-1">Bản nghe thử của bạn:</div>
                                    <audio id="audio-playback-{{ $question->id }}" controls class="w-full"></audio>
                                </div>

                                <div>
                                    <label class="block text-xs text-slate-500 mb-1">Hoặc chọn File âm thanh từ thiết bị của bạn:</label>
                                    <input type="file" name="answers_speaking[{{ $question->id }}]" id="speaking-file-{{ $question->id }}"
                                        data-qid="{{ $question->id }}"
                                        class="question-file w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" accept="audio/*">
                                </div>
                            </div>
                        @endif
                    </x-card>
                @endforeach
            </div>

            {{-- Thanh điều hướng câu hỏi bên phải --}}
            <div class="lg:col-span-3 lg:sticky lg:top-36">
                <x-card title="BẢNG TIẾN ĐỘ CÂU HỎI">
                    <div class="flex flex-wrap gap-2 mb-4">
                        @foreach($distribution->assignment->questions as $question)
                            <a href="#q-box-{{ $question->id }}" id="nav-q-{{ $question->id }}"
                                class="w-10 h-10 rounded-lg border border-slate-300 flex items-center justify-center text-sm font-semibold text-slate-700 hover:bg-slate-100 btn-nav-question">
                                {{ $question->question_number }}
                            </a>
                        @endforeach
                    </div>

                    <hr class="border-slate-200 mb-4">

                    <x-button type="submit" variant="primary" class="w-full">Nộp bài</x-button>
                </x-card>
            </div>
        </div>
    </form>
</div>

<style>
    .btn-nav-active { background-color: #475569 !important; color: #fff !important; border-color: #475569 !important; }
</style>

<script>
function markActiveNav(qId) {
    const navBtn = document.getElementById('nav-q-' + qId);
    if (navBtn) navBtn.classList.add('btn-nav-active');
}

document.addEventListener("DOMContentLoaded", function() {
    @if($distribution->duration_minutes)
        let durationSeconds = {{ $distribution->duration_minutes * 60 }};
        const timerDisplay = document.getElementById('countdown-timer');
        const examForm = document.getElementById('exam-form');

        const timer = setInterval(function() {
            let minutes = Math.floor(durationSeconds / 60);
            let seconds = durationSeconds % 60;

            minutes = minutes < 10 ? '0' + minutes : minutes;
            seconds = seconds < 10 ? '0' + seconds : seconds;

            timerDisplay.textContent = minutes + ':' + seconds;

            if (durationSeconds <= 0) {
                clearInterval(timer);
                alert('Hết giờ làm bài! Hệ thống tự động nộp bài của bạn.');
                examForm.submit();
            }
            durationSeconds--;
        }, 1000);
    @endif

    document.querySelectorAll('.question-radio').forEach(function(radio) {
        radio.addEventListener('change', function() {
            markActiveNav(this.getAttribute('data-qid'));
        });
    });

    document.querySelectorAll('.question-input').forEach(function(input) {
        input.addEventListener('input', function() {
            markActiveNav(this.getAttribute('data-qid'));
        });
    });

    document.querySelectorAll('.question-textarea').forEach(function(textarea) {
        textarea.addEventListener('input', function() {
            const qId = this.getAttribute('data-qid');
            markActiveNav(qId);
            const text = this.value.trim();
            const words = text ? text.split(/\s+/).length : 0;
            document.getElementById('word-count-' + qId).textContent = words;
        });
    });

    document.querySelectorAll('.question-file').forEach(function(fileInput) {
        fileInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                markActiveNav(this.getAttribute('data-qid'));
            }
        });
    });
});

let recorders = {};
let recordingChunks = {};

function startLiveRecording(qId) {
    navigator.mediaDevices.getUserMedia({ audio: true })
        .then(stream => {
            recordingChunks[qId] = [];
            recorders[qId] = new MediaRecorder(stream);

            recorders[qId].addEventListener("dataavailable", event => {
                if (event.data.size > 0) recordingChunks[qId].push(event.data);
            });

            recorders[qId].addEventListener("stop", () => {
                const audioBlob = new Blob(recordingChunks[qId], { type: 'audio/mp3' });
                const audioUrl = URL.createObjectURL(audioBlob);

                document.getElementById(`audio-playback-${qId}`).src = audioUrl;
                document.getElementById(`preview-container-${qId}`).classList.remove('hidden');

                const recordedFile = new File([audioBlob], `browser_record_${qId}.mp3`, { type: "audio/mp3" });
                const container = new DataTransfer();
                container.items.add(recordedFile);
                document.getElementById(`speaking-file-${qId}`).files = container.files;

                markActiveNav(qId);
                stream.getTracks().forEach(track => track.stop());
            });

            recorders[qId].start();
            document.getElementById(`btn-start-${qId}`).classList.add('hidden');
            document.getElementById(`btn-stop-${qId}`).classList.remove('hidden');
            document.getElementById(`status-recording-${qId}`).classList.remove('hidden');
        })
        .catch(err => {
            alert('Lỗi truy cập Microphone trình duyệt: ' + err.message);
        });
}

function stopLiveRecording(qId) {
    if (recorders[qId] && recorders[qId].state !== "inactive") {
        recorders[qId].stop();
        document.getElementById(`btn-start-${qId}`).classList.remove('hidden');
        document.getElementById(`btn-stop-${qId}`).classList.add('hidden');
        document.getElementById(`status-recording-${qId}`).classList.add('hidden');
    }
}
</script>
@endsection
