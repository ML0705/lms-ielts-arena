@php
    $skillsList = $skills ?? collect();
    $itemErrors = $itemErrors ?? [];
    $passagesList = array_values($passages ?? []);
    $questionsList = array_values($questions ?? []);

    // Nhóm câu hỏi theo từng đoạn văn (theo mã đoạn) để hiển thị xem trước nhóm theo đoạn văn
    $passageCodeToIdx = [];
    foreach ($passagesList as $pIdx => $p) {
        $codeKey = mb_strtolower(trim((string) ($p['code'] ?? '')));
        if ($codeKey !== '' && ! isset($passageCodeToIdx[$codeKey])) {
            $passageCodeToIdx[$codeKey] = $pIdx;
        }
    }

    $questionsByPassage = [];
    $orphanQuestionIndices = [];
    foreach ($questionsList as $qIdx => $q) {
        $qCodeKey = mb_strtolower(trim((string) ($q['passage_code'] ?? '')));
        if ($qCodeKey !== '' && isset($passageCodeToIdx[$qCodeKey])) {
            $questionsByPassage[$passageCodeToIdx[$qCodeKey]][] = $qIdx;
        } else {
            $orphanQuestionIndices[] = $qIdx;
        }
    }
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

    {{-- Danh sách Đoạn văn kèm các Câu hỏi thuộc đoạn văn đó --}}
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-800">NỘI DUNG BÀI TẬP (NHÓM THEO ĐOẠN VĂN)</h3>
                <p class="text-xs text-slate-500">Mỗi đoạn văn hiển thị kèm các câu hỏi thuộc đoạn văn đó. Các mục có lỗi được đánh dấu đỏ để sửa nhanh trực tiếp.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-button type="button" variant="outline-primary" size="sm" onclick="examEditorAddPassage()">
                    + Thêm đoạn văn
                </x-button>
                <x-button type="button" variant="outline" size="sm" onclick="examEditorAddQuestion('')">
                    + Thêm câu hỏi
                </x-button>
            </div>
        </div>

        <div id="passages-container" class="space-y-6">
            @foreach ($passagesList as $pIdx => $passage)
                @php
                    $pErrors = $itemErrors["passage.$pIdx"] ?? [];
                    $groupQuestionIndices = $questionsByPassage[$pIdx] ?? [];
                    $hasChildErrors = collect($groupQuestionIndices)->contains(fn ($qIdx) => ! empty($itemErrors["question.$qIdx"]));
                    $passageHasError = ! empty($pErrors);
                    $passageCode = $passage['code'] ?? ('P' . ($pIdx + 1));
                @endphp
                <div
                    id="passage-group-{{ $pIdx }}"
                    class="passage-item rounded-xl border {{ $passageHasError ? 'border-2 border-red-500 bg-red-50/30' : ($hasChildErrors ? 'border-amber-300 bg-white' : 'border-slate-200 bg-white') }} shadow-sm overflow-hidden"
                >
                    <div class="px-5 py-3 border-b {{ $passageHasError ? 'border-red-200 bg-red-100/70' : 'border-slate-200 bg-slate-50' }} flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-bold text-slate-800">
                                Đoạn văn #{{ $pIdx + 1 }} ({{ $passageCode }})
                            </span>
                            @if ($passageHasError)
                                <x-badge variant="danger">Đoạn văn có lỗi</x-badge>
                            @elseif ($hasChildErrors)
                                <x-badge variant="warning">Có câu hỏi lỗi</x-badge>
                            @else
                                <x-badge variant="success">Hợp lệ</x-badge>
                            @endif
                            <x-badge variant="info">{{ count($groupQuestionIndices) }} câu hỏi</x-badge>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                onclick="examEditorAddQuestionToPassage({{ $pIdx }})"
                                class="px-2.5 py-1 rounded-md border border-sky-300 text-xs font-semibold text-sky-700 hover:bg-sky-50"
                            >
                                + Thêm câu hỏi vào đoạn này
                            </button>
                            <button
                                type="button"
                                onclick="examEditorRemoveRow(this, '.passage-item')"
                                class="px-2.5 py-1 rounded-md border border-red-300 text-xs font-semibold text-red-600 hover:bg-red-50"
                            >
                                Xóa đoạn văn
                            </button>
                        </div>
                    </div>

                    <div class="p-5 space-y-5">
                        @if ($passageHasError)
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
                                    value="{{ $passageCode }}"
                                    class="passage-code-input w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                    placeholder="VD: R1"
                                >
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kỹ năng <span class="text-red-600">*</span></label>
                                <select name="passages[{{ $pIdx }}][skill_id]" class="passage-skill-select w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
                                <select
                                    name="passages[{{ $pIdx }}][section]"
                                    data-current="{{ $passage['section'] ?? '' }}"
                                    class="passage-section-select w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100 disabled:text-slate-400"
                                >
                                    @if (($passage['section'] ?? '') !== '')
                                        <option value="{{ $passage['section'] }}" selected>{{ $passage['section'] }}</option>
                                    @endif
                                </select>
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

                        {{-- Các câu hỏi thuộc đoạn văn này --}}
                        <div class="border-t border-slate-200 pt-4 space-y-3">
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-600">
                                Câu hỏi thuộc đoạn {{ $passageCode }}
                            </div>
                            <div id="passage-questions-{{ $pIdx }}" class="space-y-3">
                                @foreach ($groupQuestionIndices as $qIdx)
                                    @include('teacher.exams._question_card', [
                                        'qIdx'          => $qIdx,
                                        'question'      => $questionsList[$qIdx],
                                        'qErrors'       => $itemErrors["question.$qIdx"] ?? [],
                                        'questionTypes' => $questionTypes,
                                    ])
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Nhóm câu hỏi chưa tham chiếu tới đoạn văn hợp lệ nào (nếu có lỗi ở Excel) --}}
        <div
            id="orphan-questions-section"
            class="{{ empty($orphanQuestionIndices) ? 'hidden' : '' }} rounded-xl border-2 border-red-500 bg-red-50/40 p-5 space-y-3"
        >
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h4 class="text-sm font-bold text-red-800">CÂU HỎI CHƯA THUỘC ĐOẠN VĂN HỢP LỆ</h4>
                    <p class="text-xs text-red-700">Các câu hỏi dưới đây có Mã đoạn chưa khớp với đoạn văn nào ở trên. Vui lòng sửa lại Mã đoạn.</p>
                </div>
                <x-badge variant="danger">{{ count($orphanQuestionIndices) }} câu lỗi tham chiếu</x-badge>
            </div>
            <div id="orphan-questions-container" class="space-y-3">
                @foreach ($orphanQuestionIndices as $qIdx)
                    @include('teacher.exams._question_card', [
                        'qIdx'          => $qIdx,
                        'question'      => $questionsList[$qIdx],
                        'qErrors'       => $itemErrors["question.$qIdx"] ?? [],
                        'questionTypes' => $questionTypes,
                    ])
                @endforeach
            </div>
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
        const code = 'P' + (idx + 1);
        const container = document.getElementById('passages-container');
        const skillOptions = `@foreach ($skillsList as $skill)<option value="{{ $skill->id }}">{{ $skill->name }}</option>@endforeach`;
        const html = `
            <div id="passage-group-${idx}" class="passage-item rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm font-bold text-slate-800">Đoạn văn mới (${code})</span>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="examEditorAddQuestionToPassage(${idx})" class="px-2.5 py-1 rounded-md border border-sky-300 text-xs font-semibold text-sky-700 hover:bg-sky-50">+ Thêm câu hỏi vào đoạn này</button>
                        <button type="button" onclick="examEditorRemoveRow(this, '.passage-item')" class="px-2.5 py-1 rounded-md border border-red-300 text-xs font-semibold text-red-600 hover:bg-red-50">Xóa đoạn văn</button>
                    </div>
                </div>
                <div class="p-5 space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Mã đoạn *</label>
                            <input type="text" name="passages[${idx}][code]" value="${code}" class="passage-code-input w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kỹ năng *</label>
                            <select name="passages[${idx}][skill_id]" class="passage-skill-select w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">-- Chọn kỹ năng --</option>
                                ${skillOptions}
                            </select>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Phần thi *</label>
                            <select name="passages[${idx}][section]" data-current="Chung" class="passage-section-select w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100 disabled:text-slate-400"></select>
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
                    <div class="border-t border-slate-200 pt-4 space-y-3">
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-600">Câu hỏi thuộc đoạn ${code}</div>
                        <div id="passage-questions-${idx}" class="space-y-3"></div>
                    </div>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
        examEditorRefreshSection(document.getElementById(`passage-group-${idx}`));
    }

    function examEditorAddQuestionToPassage(pIdx) {
        const group = document.getElementById('passage-group-' + pIdx);
        const codeInput = group ? group.querySelector('.passage-code-input') : null;
        const passageCode = codeInput ? codeInput.value.trim() : ('P' + (pIdx + 1));
        const targetContainer = document.getElementById('passage-questions-' + pIdx);
        examEditorInsertQuestionCard(targetContainer, passageCode);
    }

    function examEditorAddQuestion(defaultCode) {
        const firstGroup = document.querySelector('.passage-item');
        if (firstGroup) {
            const codeInput = firstGroup.querySelector('.passage-code-input');
            const pIdxMatch = firstGroup.id.match(/^passage-group-(\d+)$/);
            const target = pIdxMatch ? document.getElementById('passage-questions-' + pIdxMatch[1]) : null;
            const code = defaultCode || (codeInput ? codeInput.value.trim() : 'P1');
            examEditorInsertQuestionCard(target, code);
            return;
        }
        const orphanSection = document.getElementById('orphan-questions-section');
        if (orphanSection) orphanSection.classList.remove('hidden');
        examEditorInsertQuestionCard(document.getElementById('orphan-questions-container'), defaultCode || 'P1');
    }

    function examEditorInsertQuestionCard(container, passageCode) {
        if (!container) return;
        const idx = examNextQuestionIdx++;
        const typeOptions = `@foreach ($questionTypes as $typeKey => $typeLabel)<option value="{{ $typeKey }}">{{ $typeLabel }}</option>@endforeach`;
        const optionRows = ['A', 'B', 'C', 'D'].map(letter => `
            <div class="flex items-center gap-2 bg-white rounded-lg border border-slate-200 px-3 py-2">
                <input type="radio" name="questions[${idx}][correct_mc]" value="${letter}" class="text-[#C8102E]">
                <span class="font-bold text-xs text-slate-700 w-4">${letter}.</span>
                <input type="text" name="questions[${idx}][options][${letter}]" value="" class="flex-1 border-0 p-0 text-sm focus:ring-0" placeholder="Nội dung phương án ${letter}">
            </div>
        `).join('');

        const html = `
            <div x-data="{ qType: 'trac_nghiem' }" class="question-item rounded-xl border border-slate-200 bg-slate-50/40 shadow-sm overflow-hidden">
                <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-100/70 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm font-bold text-slate-800">Câu hỏi mới #${idx + 1}</span>
                    <button type="button" onclick="examEditorRemoveRow(this, '.question-item')" class="px-2.5 py-1 rounded-md border border-red-300 text-xs font-semibold text-red-600 hover:bg-red-50">Xóa câu hỏi</button>
                </div>
                <div class="p-4 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">STT câu hỏi</label>
                            <input type="number" min="1" name="questions[${idx}][number]" value="${idx + 1}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Mã đoạn *</label>
                            <input type="text" name="questions[${idx}][passage_code]" value="${passageCode}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        </div>
                        <div class="md:col-span-4">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Dạng câu hỏi *</label>
                            <select name="questions[${idx}][type]" x-model="qType" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">${typeOptions}</select>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Điểm số *</label>
                            <input type="number" step="0.25" name="questions[${idx}][points]" value="1" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        </div>
                        <div class="md:col-span-12">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nội dung câu hỏi *</label>
                            <textarea name="questions[${idx}][text]" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white"></textarea>
                        </div>
                    </div>
                    <div x-show="qType === 'trac_nghiem'" class="rounded-lg border border-slate-200 bg-white p-4 space-y-2.5">
                        <div class="text-xs font-bold text-slate-700">4 phương án A, B, C, D và chọn đúng 1 đáp án đúng:</div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">${optionRows}</div>
                    </div>
                    <div x-show="qType === 'dung_sai'" style="display: none;" class="rounded-lg border border-slate-200 bg-white p-4">
                        <label class="block text-xs font-bold text-slate-700 mb-2">Answer (True / False):</label>
                        <div class="flex items-center gap-6 text-sm">
                            <label class="inline-flex items-center gap-2"><input type="radio" name="questions[${idx}][correct_tf]" value="True"><span>True (A)</span></label>
                            <label class="inline-flex items-center gap-2"><input type="radio" name="questions[${idx}][correct_tf]" value="False"><span>False (B)</span></label>
                        </div>
                    </div>
                    <div x-show="qType === 'dien_tu'" style="display: none;" class="rounded-lg border border-slate-200 bg-white p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-700">Từ khóa đáp án theo STT ô trống:</span>
                            <button type="button" onclick="examEditorAddKeyword(${idx})" class="px-2.5 py-1 rounded-md border border-emerald-400 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">+ Thêm ô trống</button>
                        </div>
                        <div id="keywords-wrapper-${idx}" class="space-y-2">
                            <div class="keyword-row flex flex-wrap items-center gap-2 bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5">
                                <span class="text-xs font-semibold text-slate-600">Ô trống STT:</span>
                                <input type="number" min="1" name="questions[${idx}][keywords][0][blank_order]" value="1" class="w-20 rounded border border-slate-300 px-2 py-1 text-sm bg-white">
                                <span class="text-xs font-semibold text-slate-600">Từ khóa:</span>
                                <input type="text" name="questions[${idx}][keywords][0][correct_keyword]" value="" class="flex-1 min-w-[160px] rounded border border-slate-300 px-2 py-1 text-sm bg-white">
                                <button type="button" onclick="this.closest('.keyword-row').remove()" class="text-xs text-red-600 font-bold px-1.5">✕</button>
                            </div>
                        </div>
                    </div>
                    <div x-show="qType === 'speaking'" style="display: none;" class="rounded-lg border border-slate-200 bg-white p-4">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Giới hạn thời gian ghi âm (giây) *</label>
                        <input type="number" min="1" name="questions[${idx}][max_recording_time]" value="120" class="w-40 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                    </div>
                    <div x-show="qType === 'writing'" style="display: none;" class="rounded-lg border border-slate-200 bg-white p-3 text-xs text-slate-600">
                        Câu hỏi tự luận viết (Writing) — giáo viên chấm điểm thủ công sau khi học viên nộp bài.
                    </div>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
    }

    // Phần thi theo kỹ năng: Listening Part 1–4, Reading Passage 1–3, Writing Task 1–2, Speaking Part 1–3, kèm "Chung"
    const examSectionBySkill = @js(\App\Services\QuestionImportService::SECTION_BY_SKILL);
    const examSkillNames = @js($skillsList->pluck('name', 'id'));

    function examEditorRefreshSection(group) {
        if (!group) return;
        const skillSelect = group.querySelector('.passage-skill-select');
        const sectionSelect = group.querySelector('.passage-section-select');
        if (!skillSelect || !sectionSelect) return;

        const skillName = examSkillNames[skillSelect.value] || '';
        const options = examSectionBySkill[skillName] || [];
        const current = (sectionSelect.dataset.current || '').trim();

        sectionSelect.innerHTML = '';
        if (options.length === 0) {
            sectionSelect.insertAdjacentHTML('beforeend', '<option value="">-- Chọn kỹ năng trước --</option>');
            sectionSelect.disabled = true;
            return;
        }

        sectionSelect.disabled = false;
        sectionSelect.insertAdjacentHTML('beforeend', '<option value="">-- Chọn phần thi --</option>');
        const matched = options.find(o => o.toLowerCase() === current.toLowerCase());
        options.forEach(o => {
            const opt = document.createElement('option');
            opt.value = o;
            opt.textContent = o;
            if (o === matched) opt.selected = true;
            sectionSelect.appendChild(opt);
        });
        sectionSelect.dataset.current = matched || '';
    }

    document.addEventListener('change', (event) => {
        const target = event.target;
        if (target.classList?.contains('passage-section-select')) {
            target.dataset.current = target.value;
        }
        if (target.classList?.contains('passage-skill-select')) {
            // Đổi kỹ năng thì danh sách phần thi đổi theo kỹ năng mới
            const group = target.closest('.passage-item');
            examEditorRefreshSection(group);
        }
    });

    document.querySelectorAll('.passage-item').forEach(examEditorRefreshSection);
</script>
@endpush
