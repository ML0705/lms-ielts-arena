@php
    $qType = $question['type'] ?? 'trac_nghiem';
    $qOptions = $question['options'] ?? ['A' => '', 'B' => '', 'C' => '', 'D' => ''];
    $qKeywords = $question['keywords'] ?? [];
@endphp

<div
    x-data="{ qType: @js($qType) }"
    class="question-item rounded-xl border {{ !empty($qErrors) ? 'border-2 border-red-500 bg-red-50/50' : 'border-slate-200 bg-slate-50/40' }} shadow-sm overflow-hidden"
>
    <div class="px-4 py-2.5 border-b {{ !empty($qErrors) ? 'border-red-200 bg-red-100/70' : 'border-slate-200 bg-slate-100/70' }} flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="text-sm font-bold text-slate-800">
                Câu hỏi {{ !empty($question['number']) ? '#' . $question['number'] : ('dòng #' . ($qIdx + 1)) }}
            </span>
            @if (!empty($qErrors))
                <x-badge variant="danger">Có lỗi</x-badge>
            @else
                <x-badge variant="success">Hợp lệ</x-badge>
            @endif
        </div>
        <button
            type="button"
            onclick="examEditorRemoveRow(this, '.question-item')"
            class="px-2.5 py-1 rounded-md border border-red-300 text-xs font-semibold text-red-600 hover:bg-red-50"
        >
            Xóa câu hỏi
        </button>
    </div>

    <div class="p-4 space-y-4">
        @if (!empty($qErrors))
            <div class="rounded-lg border border-red-300 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                <div class="font-bold mb-1">Lỗi câu hỏi:</div>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($qErrors as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">STT câu hỏi</label>
                <input
                    type="number"
                    min="1"
                    name="questions[{{ $qIdx }}][number]"
                    value="{{ $question['number'] ?? ($qIdx + 1) }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white"
                >
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Mã đoạn <span class="text-red-600">*</span></label>
                <input
                    type="text"
                    name="questions[{{ $qIdx }}][passage_code]"
                    value="{{ $question['passage_code'] ?? '' }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white"
                    placeholder="VD: R1"
                >
            </div>
            <div class="md:col-span-4">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Dạng câu hỏi <span class="text-red-600">*</span></label>
                <select
                    name="questions[{{ $qIdx }}][type]"
                    x-model="qType"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white"
                >
                    @foreach ($questionTypes as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}" @selected($qType === $typeKey)>{{ $typeLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Điểm số <span class="text-red-600">*</span></label>
                <input
                    type="number"
                    step="0.25"
                    name="questions[{{ $qIdx }}][points]"
                    value="{{ $question['points'] ?? 1 }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white"
                >
            </div>
            <div class="md:col-span-12">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nội dung câu hỏi <span class="text-red-600">*</span></label>
                <textarea
                    name="questions[{{ $qIdx }}][text]"
                    rows="2"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white"
                >{{ $question['text'] ?? '' }}</textarea>
            </div>
        </div>

        {{-- Trắc nghiệm (đủ 4 phương án A-D, 1 đáp án đúng) --}}
        <div x-show="qType === 'trac_nghiem'" class="rounded-lg border border-slate-200 bg-white p-4 space-y-2.5">
            <div class="text-xs font-bold text-slate-700">4 phương án A, B, C, D và chọn đúng 1 đáp án đúng:</div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach (['A', 'B', 'C', 'D'] as $letter)
                    <div class="flex items-center gap-2 bg-slate-50 rounded-lg border border-slate-200 px-3 py-2">
                        <input
                            type="radio"
                            name="questions[{{ $qIdx }}][correct_mc]"
                            value="{{ $letter }}"
                            @checked(($question['correct'] ?? '') === $letter)
                            class="text-[#C8102E] focus:ring-[#C8102E]"
                        >
                        <span class="font-bold text-xs text-slate-700 w-4">{{ $letter }}.</span>
                        <input
                            type="text"
                            name="questions[{{ $qIdx }}][options][{{ $letter }}]"
                            value="{{ $qOptions[$letter] ?? '' }}"
                            class="flex-1 bg-transparent border-0 p-0 text-sm focus:ring-0"
                            placeholder="Nội dung phương án {{ $letter }}"
                        >
                    </div>
                @endforeach
            </div>
        </div>

        {{-- True/False --}}
        <div x-show="qType === 'dung_sai'" class="rounded-lg border border-slate-200 bg-white p-4">
            <label class="block text-xs font-bold text-slate-700 mb-2">Answer (True / False):</label>
            <div class="flex items-center gap-6 text-sm">
                <label class="inline-flex items-center gap-2">
                    <input
                        type="radio"
                        name="questions[{{ $qIdx }}][correct_tf]"
                        value="True"
                        @checked(in_array($question['correct'] ?? '', ['True', 'Đúng'], true))
                        class="text-[#C8102E] focus:ring-[#C8102E]"
                    >
                    <span>True (A)</span>
                </label>
                <label class="inline-flex items-center gap-2">
                    <input
                        type="radio"
                        name="questions[{{ $qIdx }}][correct_tf]"
                        value="False"
                        @checked(in_array($question['correct'] ?? '', ['False', 'Sai'], true))
                        class="text-[#C8102E] focus:ring-[#C8102E]"
                    >
                    <span>False (B)</span>
                </label>
            </div>
        </div>

        {{-- Điền từ --}}
        <div x-show="qType === 'dien_tu'" class="rounded-lg border border-slate-200 bg-white p-4 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-slate-700">Từ khóa đáp án theo STT ô trống:</span>
                <button
                    type="button"
                    onclick="examEditorAddKeyword({{ $qIdx }})"
                    class="px-2.5 py-1 rounded-md border border-emerald-400 text-xs font-semibold text-emerald-700 hover:bg-emerald-50"
                >
                    + Thêm ô trống
                </button>
            </div>
            <div id="keywords-wrapper-{{ $qIdx }}" class="space-y-2">
                @forelse ($qKeywords as $blankOrder => $keyword)
                    @php $kwLoopIdx = $loop->index; @endphp
                    <div class="keyword-row flex flex-wrap items-center gap-2 bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5">
                        <span class="text-xs font-semibold text-slate-600">Ô trống STT:</span>
                        <input
                            type="number"
                            min="1"
                            name="questions[{{ $qIdx }}][keywords][{{ $kwLoopIdx }}][blank_order]"
                            value="{{ $blankOrder }}"
                            class="w-20 rounded border border-slate-300 px-2 py-1 text-sm bg-white"
                        >
                        <span class="text-xs font-semibold text-slate-600">Từ khóa:</span>
                        <input
                            type="text"
                            name="questions[{{ $qIdx }}][keywords][{{ $kwLoopIdx }}][correct_keyword]"
                            value="{{ $keyword }}"
                            class="flex-1 min-w-[160px] rounded border border-slate-300 px-2 py-1 text-sm bg-white"
                        >
                        <button
                            type="button"
                            onclick="this.closest('.keyword-row').remove()"
                            class="text-xs text-red-600 font-bold px-1.5"
                        >
                            ✕
                        </button>
                    </div>
                @empty
                    <div class="keyword-row flex flex-wrap items-center gap-2 bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5">
                        <span class="text-xs font-semibold text-slate-600">Ô trống STT:</span>
                        <input
                            type="number"
                            min="1"
                            name="questions[{{ $qIdx }}][keywords][0][blank_order]"
                            value="1"
                            class="w-20 rounded border border-slate-300 px-2 py-1 text-sm bg-white"
                        >
                        <span class="text-xs font-semibold text-slate-600">Từ khóa:</span>
                        <input
                            type="text"
                            name="questions[{{ $qIdx }}][keywords][0][correct_keyword]"
                            value=""
                            class="flex-1 min-w-[160px] rounded border border-slate-300 px-2 py-1 text-sm bg-white"
                            placeholder="Nhập từ khóa đáp án..."
                        >
                        <button
                            type="button"
                            onclick="this.closest('.keyword-row').remove()"
                            class="text-xs text-red-600 font-bold px-1.5"
                        >
                            ✕
                        </button>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Speaking --}}
        <div x-show="qType === 'speaking'" class="rounded-lg border border-slate-200 bg-white p-4">
            <label class="block text-xs font-bold text-slate-700 mb-1">Giới hạn thời gian ghi âm (giây) <span class="text-red-600">*</span></label>
            <input
                type="number"
                min="1"
                name="questions[{{ $qIdx }}][max_recording_time]"
                value="{{ $question['max_recording_time'] ?? 120 }}"
                class="w-40 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white"
            >
        </div>

        {{-- Writing --}}
        <div x-show="qType === 'writing'" class="rounded-lg border border-slate-200 bg-white p-3 text-xs text-slate-600">
            Câu hỏi tự luận viết (Writing) — giáo viên chấm điểm thủ công sau khi học viên nộp bài.
        </div>
    </div>
</div>
