@extends('layouts.app')

@section('title', 'Thiết lập Đề thi Mới')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div>
        <x-button :href="route('teacher.exams.index')" variant="outline" size="sm">
            ← Quay lại
        </x-button>
    </div>

    <form id="exam-form" action="{{ route('teacher.exams.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <x-card title="THIẾT LẬP THÔNG TIN ĐỀ THI GỐC">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-8">
                    <x-form-input
                        name="title"
                        label="Tiêu đề đề thi / Bài kiểm tra"
                        placeholder="Ví dụ: IELTS Mock Test Oct 2026"
                        :required="true"
                    />
                </div>
                <div class="md:col-span-4">
                    <x-form-input
                        name="assignment_type_id"
                        type="select"
                        label="Phân loại Đề"
                        :required="true"
                    >
                        @foreach($types as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </x-form-input>
                </div>
                <div class="md:col-span-12">
                    <x-form-input
                        name="file_path"
                        type="file"
                        label="Tệp âm thanh đính kèm (Dành cho bài Listening)"
                        accept="audio/*"
                        help="Hệ thống chỉ chấp nhận định dạng âm thanh (.mp3, .wav, .m4a, .wma) phục vụ làm bài thi nghe."
                    />
                </div>
                <div class="md:col-span-12">
                    <x-form-input
                        name="description"
                        type="textarea"
                        label="Hướng dẫn làm bài / Mô tả tổng quan"
                        rows="2"
                    />
                </div>
            </div>
        </x-card>

        <div class="flex items-center justify-between gap-4">
            <h3 class="text-base font-bold text-slate-800">DANH SÁCH CÂU HỎI CHI TIẾT</h3>
            <x-button type="button" id="add-question-btn" variant="primary" size="sm">
                + Thêm câu hỏi
            </x-button>
        </div>

        <div id="questions-container" class="space-y-4"></div>

        <div class="flex justify-center pt-2">
            <x-button type="submit" variant="primary" size="lg">
                Lưu đề thi vào ngân hàng
            </x-button>
        </div>
    </form>
</div>

<script>
let questionCount = 0;

function addQuestion() {
    questionCount++;
    const wrapper = document.getElementById('questions-container');

    const cardHtml = `
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden question-card" id="question-card-${questionCount}">
            <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <span class="font-bold text-slate-800 text-sm">Câu hỏi số <span class="q-number">${questionCount}</span></span>
                <input type="hidden" name="questions[${questionCount}][question_number]" value="${questionCount}" class="q-number-input">
                <button type="button" class="px-2.5 py-1 rounded-md border border-red-300 text-xs font-semibold text-red-600 hover:bg-red-50" onclick="removeQuestion(${questionCount})">
                    Xóa câu hỏi
                </button>
            </div>
            <div class="p-5 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Loại câu hỏi</label>
                        <select class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" name="questions[${questionCount}][question_type]" onchange="handleQuestionTypeChange(${questionCount}, this.value)">
                            <option value="trac_nghiem">Trắc nghiệm (Linh hoạt số đáp án)</option>
                            <option value="dien_tu">Điền từ vào ô trống</option>
                            <option value="writing">Writing (Tự luận viết)</option>
                            <option value="speaking">Speaking (Ghi âm nói)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kỹ năng tương ứng</label>
                        <select class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm skill-select-field" name="questions[${questionCount}][skill_id]" id="skill-select-${questionCount}">
                            @foreach($skills as $skill)
                                <option value="{{ $skill->id }}">{{ $skill->name }}</option>
                            @endforeach
                        </select>
                        <div id="hidden-skill-container-${questionCount}"></div>
                    </div>
                    <input type="hidden" name="questions[${questionCount}][points]" value="1">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nội dung câu hỏi / Yêu cầu đề bài</label>
                    <textarea class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" name="questions[${questionCount}][question_text]" rows="2" placeholder="Nhập nội dung đề bài tại đây..." required></textarea>
                </div>

                <div id="dynamic-content-${questionCount}" class="p-4 bg-slate-50 rounded-lg border border-dashed border-slate-300">
                    ${generateMultipleChoiceTemplate(questionCount)}
                </div>
            </div>
        </div>
    `;

    wrapper.insertAdjacentHTML('beforeend', cardHtml);
    updateGlobalQuestionNumbers();
}

function removeQuestion(id) {
    const card = document.getElementById(`question-card-${id}`);
    if (card) {
        card.remove();
        updateGlobalQuestionNumbers();
    }
}

function updateGlobalQuestionNumbers() {
    const cards = document.querySelectorAll('.question-card');
    cards.forEach((card, idx) => {
        const currentNum = idx + 1;
        card.querySelector('.q-number').textContent = currentNum;
        card.querySelector('.q-number-input').value = currentNum;
    });
}

function handleQuestionTypeChange(qId, typeValue) {
    const container = document.getElementById(`dynamic-content-${qId}`);
    const skillSelect = document.getElementById(`skill-select-${qId}`);
    const hiddenContainer = document.getElementById(`hidden-skill-container-${qId}`);

    if (!container || !skillSelect) return;
    hiddenContainer.innerHTML = '';

    if (typeValue === 'writing') {
        for (let option of skillSelect.options) {
            if (option.text.toLowerCase().includes('viết') || option.text.toLowerCase().includes('writing')) {
                skillSelect.value = option.value;
                break;
            }
        }
        skillSelect.disabled = true;
        skillSelect.removeAttribute('name');
        hiddenContainer.innerHTML = `<input type="hidden" name="questions[${qId}][skill_id]" value="${skillSelect.value}">`;
        container.innerHTML = `<div class="text-slate-500 text-xs">Định dạng tự luận viết (Writing). Học viên sẽ được cung cấp một ô soạn thảo văn bản lớn để làm bài.</div>`;
    } else if (typeValue === 'speaking') {
        for (let option of skillSelect.options) {
            if (option.text.toLowerCase().includes('nói') || option.text.toLowerCase().includes('speaking')) {
                skillSelect.value = option.value;
                break;
            }
        }
        skillSelect.disabled = true;
        skillSelect.removeAttribute('name');
        hiddenContainer.innerHTML = `<input type="hidden" name="questions[${qId}][skill_id]" value="${skillSelect.value}">`;
        container.innerHTML = `
            <div class="flex flex-wrap items-center gap-3">
                <label class="text-xs font-bold text-red-700">Thời gian ghi âm tối đa (giây):</label>
                <input type="number" name="questions[${qId}][max_recording_time]" class="w-28 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm" value="120" min="10" required>
            </div>
        `;
    } else {
        skillSelect.disabled = false;
        skillSelect.setAttribute('name', `questions[${qId}][skill_id]`);

        if (typeValue === 'trac_nghiem') {
            container.innerHTML = generateMultipleChoiceTemplate(qId);
        } else if (typeValue === 'dien_tu') {
            container.innerHTML = generateFillBlankTemplate(qId);
        }
    }
}

function generateMultipleChoiceTemplate(qId) {
    return `
        <div class="mb-2 font-semibold text-xs text-slate-600">Thiết lập các phương án đáp án:</div>
        <div id="options-wrapper-${qId}" class="space-y-2 mb-3">
            ${renderOptionRow(qId, 0, 'A')}
            ${renderOptionRow(qId, 1, 'B')}
            ${renderOptionRow(qId, 2, 'C')}
            ${renderOptionRow(qId, 3, 'D')}
        </div>
        <button type="button" class="px-3 py-1.5 rounded-md border border-sky-400 text-xs font-semibold text-sky-700 hover:bg-sky-50" onclick="addOptionField(${qId})">
            + Thêm đáp án lựa chọn
        </button>
    `;
}

function renderOptionRow(qId, oIdx, letter) {
    return `
        <div class="flex items-center gap-2 option-row-${qId}">
            <input class="text-[#990000] focus:ring-[#990000] question-radio-${qId}" type="radio" name="questions[${qId}][correct_option]" value="${letter}" required>
            <span class="font-bold text-slate-800 font-mono w-5 option-letter-${qId}">${letter}</span>
            <input type="hidden" name="questions[${qId}][options][${oIdx}][option_letter]" value="${letter}" class="option-letter-hidden-${qId}">
            <input type="text" name="questions[${qId}][options][${oIdx}][option_content]" class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm" placeholder="Nhập đáp án..." required>
            <button type="button" class="px-2 py-1 rounded-md border border-red-300 text-xs text-red-600 hover:bg-red-50 btn-delete-option-${qId}" onclick="removeOptionField(this, ${qId})">
                Xóa
            </button>
        </div>
    `;
}

function addOptionField(qId) {
    const wrapper = document.getElementById(`options-wrapper-${qId}`);
    const currentRows = wrapper.getElementsByClassName(`option-row-${qId}`).length;
    if (currentRows >= 26) return;
    const letter = String.fromCharCode(65 + currentRows);

    const div = document.createElement('div');
    div.innerHTML = renderOptionRow(qId, currentRows, letter);
    wrapper.appendChild(div.firstElementChild);
    updateOptionIndexes(qId);
}

function removeOptionField(btn, qId) {
    const row = btn.closest(`.option-row-${qId}`);
    if (row) {
        row.remove();
        updateOptionIndexes(qId);
    }
}

function updateOptionIndexes(qId) {
    const wrapper = document.getElementById(`options-wrapper-${qId}`);
    if (!wrapper) return;
    const rows = wrapper.getElementsByClassName(`option-row-${qId}`);

    Array.from(rows).forEach((row, idx) => {
        const letter = String.fromCharCode(65 + idx);
        row.querySelector(`.option-letter-${qId}`).textContent = letter;

        const hiddenLetter = row.querySelector(`.option-letter-hidden-${qId}`);
        hiddenLetter.value = letter;
        hiddenLetter.name = `questions[${qId}][options][${idx}][option_letter]`;

        const contentInput = row.querySelector('input[type="text"]');
        contentInput.name = `questions[${qId}][options][${idx}][option_content]`;

        const radioInput = row.querySelector(`.question-radio-${qId}`);
        radioInput.name = `questions[${qId}][correct_option]`;

        const oldChecked = radioInput.checked;
        radioInput.value = letter;
        if (oldChecked) radioInput.checked = true;

        const deleteBtn = row.querySelector(`.btn-delete-option-${qId}`);
        deleteBtn.style.display = rows.length <= 2 ? 'none' : 'inline-block';
    });
}

function generateFillBlankTemplate(id) {
    return `
        <div class="mb-2 font-semibold text-xs text-slate-600">Thiết lập từ khóa cho các ô trống (Theo thứ tự từ trái qua phải):</div>
        <div class="flex flex-wrap gap-2 items-center" id="blank-wrapper-${id}">
            <div class="blank-item flex items-center gap-1.5 border border-slate-300 px-2 py-1 rounded-lg bg-white">
                <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700 text-xs font-semibold blank-badge">Ô số 1</span>
                <input type="hidden" name="questions[${id}][keywords][0][blank_order]" value="1">
                <input type="text" name="questions[${id}][keywords][0][correct_keyword]" class="w-36 border-0 text-sm focus:ring-0 p-1" placeholder="Từ khóa đúng" required>
            </div>
            <button type="button" class="px-3 py-1.5 rounded-md border border-emerald-400 text-xs font-semibold text-emerald-700 hover:bg-emerald-50" onclick="addBlankField(${id})">+ Thêm ô trống tiếp theo</button>
        </div>
    `;
}

function addBlankField(id) {
    const wrapper = document.getElementById(`blank-wrapper-${id}`);
    const btn = wrapper.querySelector('button[onclick^="addBlankField"]');
    const currentBlanks = wrapper.getElementsByClassName('blank-item').length;
    const nextOrder = currentBlanks + 1;

    const fieldHtml = `
        <div class="blank-item flex items-center gap-1.5 border border-slate-300 px-2 py-1 rounded-lg bg-white">
            <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700 text-xs font-semibold blank-badge">Ô số ${nextOrder}</span>
            <input type="hidden" name="questions[${id}][keywords][${currentBlanks}][blank_order]" value="${nextOrder}">
            <input type="text" name="questions[${id}][keywords][${currentBlanks}][correct_keyword]" class="w-36 border-0 text-sm focus:ring-0 p-1" placeholder="Từ khóa đúng" required>
            <button type="button" class="text-slate-400 hover:text-red-600 text-xs font-bold px-1" onclick="this.parentElement.remove(); reindexBlankFields(${id});">✕</button>
        </div>
    `;
    btn.insertAdjacentHTML('beforebegin', fieldHtml);
}

function reindexBlankFields(id) {
    const wrapper = document.getElementById(`blank-wrapper-${id}`);
    const items = wrapper.querySelectorAll('.blank-item');
    items.forEach((item, idx) => {
        const nextOrder = idx + 1;
        item.querySelector('.blank-badge').textContent = `Ô số ${nextOrder}`;
        item.querySelector('input[type="hidden"]').value = nextOrder;
        item.querySelector('input[type="hidden"]').name = `questions[${id}][keywords][${idx}][blank_order]`;
        item.querySelector('input[type="text"]').name = `questions[${id}][keywords][${idx}][correct_keyword]`;
    });
}

document.getElementById('add-question-btn').addEventListener('click', addQuestion);

document.addEventListener("DOMContentLoaded", function() {
    if (questionCount === 0) {
        addQuestion();
    }
});

document.getElementById('exam-form').addEventListener('submit', function(event) {
    const selectedSkillIds = new Set(
        Array.from(this.querySelectorAll('[name$="[skill_id]"]'))
            .map((input) => input.value)
            .filter(Boolean)
    );

    if (selectedSkillIds.size < 4) {
        const confirmed = confirm('Đề thi này chưa đủ 4 kỹ năng. Hệ thống sẽ chỉ chấm điểm và tính overall trên các kỹ năng có trong đề. Bạn có muốn tiếp tục lưu không?');
        if (!confirmed) {
            event.preventDefault();
        }
    }
});
</script>
@endsection
