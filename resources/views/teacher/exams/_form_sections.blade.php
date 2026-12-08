@php
    $skillsList = $skills ?? collect();
    $itemErrors = $itemErrors ?? [];
    $passagesList = array_values($passages ?? []);
    $questionsList = array_values($questions ?? []);
@endphp

<div class="space-y-6" @input="isDirty = true" @change="isDirty = true">
    {{-- Thông tin chung của bài tập --}}
    <x-card title="THÔNG TIN CHUNG BÀI TẬP" :accent="true">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
            <div class="md:col-span-4">
                <x-form-input
                    name="exam_code_display"
                    label="Mã bài tập"
                    :value="$examCode"
                    :disabled="true"
                />
            </div>
            <div class="md:col-span-8">
                <x-form-input
                    name="title"
                    label="Tên bài tập"
                    :value="$titleValue"
                    :required="true"
                />
            </div>
            <div class="md:col-span-12">
                <x-form-input
                    name="description"
                    type="textarea"
                    label="Mô tả bài tập"
                    rows="2"
                    :value="$descriptionValue"
                />
            </div>
        </div>
    </x-card>

    {{-- Lỗi tổng quát (nếu có) --}}
    @if (!empty($itemErrors['general']))
        <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($itemErrors['general'] as $msg)
                    <li>{{ $msg }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Danh sách Đoạn văn --}}
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-800">PHẦN 1: DANH SÁCH ĐOẠN VĂN / ĐỀ BÀI CHUNG</h3>
                <p class="text-xs text-slate-500">Mỗi đoạn văn dùng cho bài đọc, đoạn audio hoặc đề bài chung của nhóm câu hỏi.</p>
            </div>
            <x-button type="button" variant="outline-primary" size="sm" onclick="examEditorAddPassage()">
                + Thêm đoạn văn
            </x-button>
        </div>

        <div id="passages-container" class="space-y-4">
            @foreach ($passagesList as $pIdx => $passage)
                @php $pErrors = $itemErrors["passage.$pIdx"] ?? []; @endphp
                <div class="passage-item rounded-xl border {{ !empty($pErrors) ? 'border-2 border-red-500 bg-red-50/40' : 'border-slate-200 bg-white' }} shadow-sm overflow-hidden">
                    <div class="px-5 py-3 border-b {{ !empty($pErrors) ? 'border-red-200 bg-red-100/70' : 'border-slate-100 bg-slate-50' }} flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-bold text-slate-800">Đoạn văn #{{ $pIdx + 1 }}</span>
                            @if (!empty($pErrors))
                                <x-badge variant="danger">Có lỗi</x-badge>
                            @else
                                <x-badge variant="success">Hợp lệ</x-badge>
                            @endif
                        </div>
                        <button
                            type="button"
                            onclick="examEditorRemoveRow(this, '.passage-item')"
                            class="px-2.5 py-1 rounded-md border border-red-300 text-xs font-semibold text-red-600 hover:bg-red-50"
                        >
                            Xóa đoạn văn
                        </button>
                    </div>

                    <div class="p-5 space-y-4">
                        @if (!empty($pErrors))
                            <div class="rounded-lg border border-red-300 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                                <div class="font-bold mb-1">Lỗi đoạn văn:</div>
                                <ul class="list-disc pl-4 space-y-0.5">
                                    @foreach ($pErrors as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Mã đoạn <span class="text-red-600">*</span></label>
                                <input
                                    type="text"
                                    name="passages[{{ $pIdx }}][code]"
                                    value="{{ $passage['code'] ?? ('P' . ($pIdx + 1)) }}"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                    placeholder="VD: R1"
                                >
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kỹ năng <span class="text-red-600">*</span></label>
                                <select name="passages[{{ $pIdx }}][skill_id]" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">-- Chọn kỹ năng --</option>
                                    @foreach ($skillsList as $skill)
                                        <option value="{{ $skill->id }}" @selected((int) ($passage['skill_id'] ?? 0) === (int) $skill->id)>
                                            {{ $skill->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Phần thi <span class="text-red-600">*</span></label>
                                <input
                                    type="text"
                                    name="passages[{{ $pIdx }}][section]"
                                    value="{{ $passage['section'] ?? '' }}"
                                    list="section-suggestions"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                    placeholder="Passage 1 / Part 1 / Task 1 / Chung"
                                >
                            </div>
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tiêu đề</label>
                                <input
                                    type="text"
                                    name="passages[{{ $pIdx }}][title]"
                                    value="{{ $passage['title'] ?? '' }}"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                    placeholder="Tên bài đọc / chủ đề..."
                                >
                            </div>
                            <div class="md:col-span-12">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">File đính kèm (URL Audio Listening / Hình Writing Task 1)</label>
                                <input
                                    type="text"
                                    name="passages[{{ $pIdx }}][file_path]"
                                    value="{{ $passage['file_path'] ?? '' }}"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                    placeholder="https://..."
                                >
                            </div>
                            <div class="md:col-span-12">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nội dung đoạn văn / Transcript / Đề bài chung</label>
                                <textarea
                                    name="passages[{{ $pIdx }}][content]"
                                    rows="3"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                    placeholder="Bắt buộc nếu là bài Reading..."
                                >{{ $passage['content'] ?? '' }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <datalist id="section-suggestions">
        <option value="Part 1"></option>
        <option value="Part 2"></option>
        <option value="Part 3"></option>
        <option value="Part 4"></option>
        <option value="Passage 1"></option>
        <option value="Passage 2"></option>
        <option value="Passage 3"></option>
        <option value="Task 1"></option>
        <option value="Task 2"></option>
        <option value="Chung"></option>
    </datalist>

    {{-- Danh sách Câu hỏi --}}
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-800">PHẦN 2: DANH SÁCH CÂU HỎI</h3>
                <p class="text-xs text-slate-500">Kiểm tra hoặc chỉnh sửa trực tiếp từng câu hỏi và đáp án trước khi xác nhận lưu.</p>
            </div>
            <x-button type="button" variant="outline-primary" size="sm" onclick="examEditorAddQuestion()">
                + Thêm câu hỏi
            </x-button>
        </div>

        <div id="questions-container" class="space-y-4">
            @foreach ($questionsList as $qIdx => $question)
                @php
                    $qErrors = $itemErrors["question.$qIdx"] ?? [];
                    $qType = $question['type'] ?? 'trac_nghiem';
                    $qOptions = $question['options'] ?? ['A' => '', 'B' => '', 'C' => '', 'D' => ''];
                    $qKeywords = $question['keywords'] ?? [];
                @endphp
                <div
                    x-data="{ qType: @js($qType) }"
                    class="question-item rounded-xl border {{ !empty($qErrors) ? 'border-2 border-red-500 bg-red-50/40' : 'border-slate-200 bg-white' }} shadow-sm overflow-hidden"
                >
                    <div class="px-5 py-3 border-b {{ !empty($qErrors) ? 'border-red-200 bg-red-100/70' : 'border-slate-100 bg-slate-50' }} flex flex-wrap items-center justify-between gap-2">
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

                    <div class="p-5 space-y-4">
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
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                >
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Mã đoạn <span class="text-red-600">*</span></label>
                                <input
                                    type="text"
                                    name="questions[{{ $qIdx }}][passage_code]"
                                    value="{{ $question['passage_code'] ?? '' }}"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                    placeholder="VD: R1"
                                >
                            </div>
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Dạng câu hỏi <span class="text-red-600">*</span></label>
                                <select
                                    name="questions[{{ $qIdx }}][type]"
                                    x-model="qType"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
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
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                >
                            </div>
                            <div class="md:col-span-12">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nội dung câu hỏi <span class="text-red-600">*</span></label>
                                <textarea
                                    name="questions[{{ $qIdx }}][text]"
                                    rows="2"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                >{{ $question['text'] ?? '' }}</textarea>
                            </div>
                        </div>

                        {{-- Trắc nghiệm (đủ 4 phương án A-D, 1 đáp án đúng) --}}
                        <div x-show="qType === 'trac_nghiem'" class="rounded-lg border border-slate-200 bg-slate-50 p-4 space-y-2.5">
                            <div class="text-xs font-bold text-slate-700">4 phương án A, B, C, D và chọn đúng 1 đáp án đúng:</div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                @foreach (['A', 'B', 'C', 'D'] as $letter)
                                    <div class="flex items-center gap-2 bg-white rounded-lg border border-slate-200 px-3 py-2">
                                        <input
                                            type="radio"
                                            name="questions[{{ $qIdx }}][correct_mc]"
                                            value="{{ $letter }}"
                                            @checked(($question['correct'] ?? '') === $letter)
                                            class="text-[#990000] focus:ring-[#990000]"
                                        >
                                        <span class="font-bold text-xs text-slate-700 w-4">{{ $letter }}.</span>
                                        <input
                                            type="text"
                                            name="questions[{{ $qIdx }}][options][{{ $letter }}]"
                                            value="{{ $qOptions[$letter] ?? '' }}"
                                            class="flex-1 border-0 p-0 text-sm focus:ring-0"
                                            placeholder="Nội dung phương án {{ $letter }}"
                                        >
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- True/False --}}
                        <div x-show="qType === 'dung_sai'" class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                            <label class="block text-xs font-bold text-slate-700 mb-2">Answer (True / False):</label>
                            <div class="flex items-center gap-6 text-sm">
                                <label class="inline-flex items-center gap-2">
                                    <input
                                        type="radio"
                                        name="questions[{{ $qIdx }}][correct_tf]"
                                        value="True"
                                        @checked(in_array($question['correct'] ?? '', ['True', 'Đúng'], true))
                                        class="text-[#990000] focus:ring-[#990000]"
                                    >
                                    <span>True (A)</span>
                                </label>
                                <label class="inline-flex items-center gap-2">
                                    <input
                                        type="radio"
                                        name="questions[{{ $qIdx }}][correct_tf]"
                                        value="False"
                                        @checked(in_array($question['correct'] ?? '', ['False', 'Sai'], true))
                                        class="text-[#990000] focus:ring-[#990000]"
                                    >
                                    <span>False (B)</span>
                                </label>
                            </div>
                        </div>

                        {{-- Điền từ --}}
                        <div x-show="qType === 'dien_tu'" class="rounded-lg border border-slate-200 bg-slate-50 p-4 space-y-2.5">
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
                                    <div class="keyword-row flex flex-wrap items-center gap-2 bg-white border border-slate-200 rounded-lg px-3 py-1.5">
                                        <span class="text-xs font-semibold text-slate-600">Ô trống STT:</span>
                                        <input
                                            type="number"
                                            min="1"
                                            name="questions[{{ $qIdx }}][keywords][{{ $kwLoopIdx }}][blank_order]"
                                            value="{{ $blankOrder }}"
                                            class="w-20 rounded border border-slate-300 px-2 py-1 text-sm"
                                        >
                                        <span class="text-xs font-semibold text-slate-600">Từ khóa:</span>
                                        <input
                                            type="text"
                                            name="questions[{{ $qIdx }}][keywords][{{ $kwLoopIdx }}][correct_keyword]"
                                            value="{{ $keyword }}"
                                            class="flex-1 min-w-[160px] rounded border border-slate-300 px-2 py-1 text-sm"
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
                                    <div class="keyword-row flex flex-wrap items-center gap-2 bg-white border border-slate-200 rounded-lg px-3 py-1.5">
                                        <span class="text-xs font-semibold text-slate-600">Ô trống STT:</span>
                                        <input
                                            type="number"
                                            min="1"
                                            name="questions[{{ $qIdx }}][keywords][0][blank_order]"
                                            value="1"
                                            class="w-20 rounded border border-slate-300 px-2 py-1 text-sm"
                                        >
                                        <span class="text-xs font-semibold text-slate-600">Từ khóa:</span>
                                        <input
                                            type="text"
                                            name="questions[{{ $qIdx }}][keywords][0][correct_keyword]"
                                            value=""
                                            class="flex-1 min-w-[160px] rounded border border-slate-300 px-2 py-1 text-sm"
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
                        <div x-show="qType === 'speaking'" class="rounded-lg border border-slate-200 bg-slate-50 p-4">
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
                        <div x-show="qType === 'writing'" class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">
                            Câu hỏi tự luận viết (Writing) — giáo viên chấm điểm thủ công sau khi học viên nộp bài.
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

@push('scripts')
<script>
    let examNextPassageIdx = {{ count($passagesList) }};
    let examNextQuestionIdx = {{ count($questionsList) }};

    function examEditorRemoveRow(btn, selector) {
        const card = btn.closest(selector);
        if (card) {
            card.remove();
        }
    }

    function examEditorAddKeyword(qIdx) {
        const wrapper = document.getElementById('keywords-wrapper-' + qIdx);
        if (!wrapper) return;
        const kwIdx = wrapper.querySelectorAll('.keyword-row').length + Date.now();
        const nextOrder = wrapper.querySelectorAll('.keyword-row').length + 1;
        const html = `
            <div class="keyword-row flex flex-wrap items-center gap-2 bg-white border border-slate-200 rounded-lg px-3 py-1.5">
                <span class="text-xs font-semibold text-slate-600">Ô trống STT:</span>
                <input type="number" min="1" name="questions[${qIdx}][keywords][${kwIdx}][blank_order]" value="${nextOrder}" class="w-20 rounded border border-slate-300 px-2 py-1 text-sm">
                <span class="text-xs font-semibold text-slate-600">Từ khóa:</span>
                <input type="text" name="questions[${qIdx}][keywords][${kwIdx}][correct_keyword]" value="" class="flex-1 min-w-[160px] rounded border border-slate-300 px-2 py-1 text-sm" placeholder="Nhập từ khóa đáp án...">
                <button type="button" onclick="this.closest('.keyword-row').remove()" class="text-xs text-red-600 font-bold px-1.5">✕</button>
            </div>
        `;
        wrapper.insertAdjacentHTML('beforeend', html);
    }

    function examEditorAddPassage() {
        const idx = examNextPassageIdx++;
        const container = document.getElementById('passages-container');
        const skillOptions = `@foreach ($skillsList as $skill)<option value="{{ $skill->id }}">{{ $skill->name }}</option>@endforeach`;
        const html = `
            <div class="passage-item rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-100 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm font-bold text-slate-800">Đoạn văn mới</span>
                    <button type="button" onclick="examEditorRemoveRow(this, '.passage-item')" class="px-2.5 py-1 rounded-md border border-red-300 text-xs font-semibold text-red-600 hover:bg-red-50">Xóa đoạn văn</button>
                </div>
                <div class="p-5 grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mã đoạn *</label>
                        <input type="text" name="passages[${idx}][code]" value="P${idx + 1}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kỹ năng *</label>
                        <select name="passages[${idx}][skill_id]" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">-- Chọn kỹ năng --</option>
                            ${skillOptions}
                        </select>
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Phần thi *</label>
                        <input type="text" name="passages[${idx}][section]" value="Chung" list="section-suggestions" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="md:col-span-4">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tiêu đề</label>
                        <input type="text" name="passages[${idx}][title]" value="" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="md:col-span-12">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">File đính kèm</label>
                        <input type="text" name="passages[${idx}][file_path]" value="" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="md:col-span-12">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nội dung đoạn văn</label>
                        <textarea name="passages[${idx}][content]" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
    }

    function examEditorAddQuestion() {
        const idx = examNextQuestionIdx++;
        const container = document.getElementById('questions-container');
        const typeOptions = `@foreach ($questionTypes as $typeKey => $typeLabel)<option value="{{ $typeKey }}">{{ $typeLabel }}</option>@endforeach`;
        const optionRows = ['A', 'B', 'C', 'D'].map(letter => `
            <div class="flex items-center gap-2 bg-white rounded-lg border border-slate-200 px-3 py-2">
                <input type="radio" name="questions[${idx}][correct_mc]" value="${letter}" class="text-[#990000]">
                <span class="font-bold text-xs text-slate-700 w-4">${letter}.</span>
                <input type="text" name="questions[${idx}][options][${letter}]" value="" class="flex-1 border-0 p-0 text-sm focus:ring-0" placeholder="Nội dung phương án ${letter}">
            </div>
        `).join('');

        const html = `
            <div x-data="{ qType: 'trac_nghiem' }" class="question-item rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-100 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm font-bold text-slate-800">Câu hỏi mới #${idx + 1}</span>
                    <button type="button" onclick="examEditorRemoveRow(this, '.question-item')" class="px-2.5 py-1 rounded-md border border-red-300 text-xs font-semibold text-red-600 hover:bg-red-50">Xóa câu hỏi</button>
                </div>
                <div class="p-5 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">STT câu hỏi</label>
                            <input type="number" min="1" name="questions[${idx}][number]" value="${idx + 1}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Mã đoạn *</label>
                            <input type="text" name="questions[${idx}][passage_code]" value="P1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div class="md:col-span-4">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Dạng câu hỏi *</label>
                            <select name="questions[${idx}][type]" x-model="qType" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">${typeOptions}</select>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Điểm số *</label>
                            <input type="number" step="0.25" name="questions[${idx}][points]" value="1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div class="md:col-span-12">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nội dung câu hỏi *</label>
                            <textarea name="questions[${idx}][text]" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                        </div>
                    </div>
                    <div x-show="qType === 'trac_nghiem'" class="rounded-lg border border-slate-200 bg-slate-50 p-4 space-y-2.5">
                        <div class="text-xs font-bold text-slate-700">4 phương án A, B, C, D và chọn đúng 1 đáp án đúng:</div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">${optionRows}</div>
                    </div>
                    <div x-show="qType === 'dung_sai'" style="display: none;" class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <label class="block text-xs font-bold text-slate-700 mb-2">Answer (True / False):</label>
                        <div class="flex items-center gap-6 text-sm">
                            <label class="inline-flex items-center gap-2"><input type="radio" name="questions[${idx}][correct_tf]" value="True"><span>True (A)</span></label>
                            <label class="inline-flex items-center gap-2"><input type="radio" name="questions[${idx}][correct_tf]" value="False"><span>False (B)</span></label>
                        </div>
                    </div>
                    <div x-show="qType === 'dien_tu'" style="display: none;" class="rounded-lg border border-slate-200 bg-slate-50 p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-700">Từ khóa đáp án theo STT ô trống:</span>
                            <button type="button" onclick="examEditorAddKeyword(${idx})" class="px-2.5 py-1 rounded-md border border-emerald-400 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">+ Thêm ô trống</button>
                        </div>
                        <div id="keywords-wrapper-${idx}" class="space-y-2">
                            <div class="keyword-row flex flex-wrap items-center gap-2 bg-white border border-slate-200 rounded-lg px-3 py-1.5">
                                <span class="text-xs font-semibold text-slate-600">Ô trống STT:</span>
                                <input type="number" min="1" name="questions[${idx}][keywords][0][blank_order]" value="1" class="w-20 rounded border border-slate-300 px-2 py-1 text-sm">
                                <span class="text-xs font-semibold text-slate-600">Từ khóa:</span>
                                <input type="text" name="questions[${idx}][keywords][0][correct_keyword]" value="" class="flex-1 min-w-[160px] rounded border border-slate-300 px-2 py-1 text-sm">
                                <button type="button" onclick="this.closest('.keyword-row').remove()" class="text-xs text-red-600 font-bold px-1.5">✕</button>
                            </div>
                        </div>
                    </div>
                    <div x-show="qType === 'speaking'" style="display: none;" class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Giới hạn thời gian ghi âm (giây) *</label>
                        <input type="number" min="1" name="questions[${idx}][max_recording_time]" value="120" class="w-40 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                    </div>
                    <div x-show="qType === 'writing'" style="display: none;" class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">
                        Câu hỏi tự luận viết (Writing) — giáo viên chấm điểm thủ công sau khi học viên nộp bài.
                    </div>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
    }
</script>
@endpush
