@extends('layouts.app')

@section('title', 'Cập nhật cấu hình Đề thi')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div>
        <x-button :href="route('teacher.exams.index')" variant="outline" size="sm">
            ← Hủy và quay lại
        </x-button>
    </div>

    <form id="exam-form" action="{{ route('teacher.exams.update', $exam->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <x-card title="CẬP NHẬT CẤU HÌNH ĐỀ THI GỐC">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-8">
                    <x-form-input
                        name="title"
                        label="Tiêu đề đề thi"
                        :value="$exam->title"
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
                            <option value="{{ $type->id }}" {{ $exam->assignment_type_id == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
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
                    @if($exam->file_path)
                        <p class="text-xs font-medium text-emerald-600 mt-1">Đề thi hiện đang có file đính kèm lưu trên hệ thống.</p>
                    @endif
                </div>
                <div class="md:col-span-12">
                    <x-form-input
                        name="description"
                        type="textarea"
                        label="Hướng dẫn làm bài"
                        rows="2"
                        :value="$exam->description"
                    />
                </div>
            </div>
        </x-card>

        <h3 class="text-base font-bold text-slate-800">DANH SÁCH CÂU HỎI HIỆN TẠI</h3>
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs text-amber-800">
            Mẹo: Toàn bộ cấu trúc câu hỏi sẽ được ghi đè đồng bộ phiên bản mới nhất.
        </div>

        <div id="questions-container" class="space-y-4">
            @foreach($exam->questions as $index => $question)
                @php $qIndex = $index + 1; @endphp
                <x-card id="q-card-{{ $qIndex }}" class="question-card" :title="'Câu hỏi số #' . $qIndex">
                    <input type="hidden" name="questions[{{ $qIndex }}][question_number]" value="{{ $qIndex }}">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Dạng câu hỏi</label>
                            <select name="questions[{{ $qIndex }}][question_type]" readonly style="pointer-events: none;"
                                class="w-full rounded-lg border border-slate-300 bg-slate-100 px-3 py-2 text-sm">
                                <option value="trac_nghiem" {{ $question->question_type == 'trac_nghiem' ? 'selected' : '' }}>Trắc nghiệm</option>
                                <option value="dien_tu" {{ $question->question_type == 'dien_tu' ? 'selected' : '' }}>Điền từ vào ô trống</option>
                                <option value="writing" {{ $question->question_type == 'writing' ? 'selected' : '' }}>Writing</option>
                                <option value="speaking" {{ $question->question_type == 'speaking' ? 'selected' : '' }}>Speaking</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kỹ năng tương ứng</label>
                            <select name="questions[{{ $qIndex }}][skill_id]" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                @foreach($skills as $skill)
                                    <option value="{{ $skill->id }}" {{ $question->skill_id == $skill->id ? 'selected' : '' }}>{{ $skill->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <input type="hidden" name="questions[{{ $qIndex }}][points]" value="1">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nội dung câu hỏi / Yêu cầu đề</label>
                            <textarea name="questions[{{ $qIndex }}][question_text]" rows="2" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $question->question_text }}</textarea>
                        </div>
                    </div>

                    <div id="dynamic-content-{{ $qIndex }}">
                        @if($question->question_type === 'trac_nghiem')
                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg grid grid-cols-1 md:grid-cols-2 gap-3">
                                @foreach($question->options->sortBy('option_letter') as $oKey => $opt)
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-sm">{{ $opt->option_letter }}.</span>
                                        <input type="hidden" name="questions[{{ $qIndex }}][options][{{ $oKey }}][option_letter]" value="{{ $opt->option_letter }}">
                                        <input type="text" name="questions[{{ $qIndex }}][options][{{ $oKey }}][option_content]" value="{{ $opt->option_content }}" required
                                            class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                                        <label class="inline-flex items-center gap-1 text-xs">
                                            <input type="radio" name="questions[{{ $qIndex }}][correct_option]" value="{{ $opt->option_letter }}" {{ $opt->is_correct ? 'checked' : '' }} required class="text-[#990000]">
                                            <span>Đúng</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        @elseif($question->question_type === 'dien_tu')
                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg flex flex-wrap gap-2 items-center">
                                @foreach($question->keywords as $kKey => $keyword)
                                    <div class="flex items-center gap-1.5 border border-slate-300 px-2 py-1 rounded-lg bg-white">
                                        <x-badge variant="secondary">Ô số {{ $keyword->blank_order }}</x-badge>
                                        <input type="hidden" name="questions[{{ $qIndex }}][keywords][{{ $kKey }}][blank_order]" value="{{ $keyword->blank_order }}">
                                        <input type="text" name="questions[{{ $qIndex }}][keywords][{{ $kKey }}][correct_keyword]" value="{{ $keyword->correct_keyword }}" required
                                            class="w-36 border-0 text-sm focus:ring-0 p-1">
                                    </div>
                                @endforeach
                            </div>
                        @elseif($question->question_type === 'speaking')
                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg">
                                <label class="block text-xs font-bold text-red-700 mb-1">Giới hạn thời gian ghi âm (giây)</label>
                                <input type="number" name="questions[{{ $qIndex }}][max_recording_time]" value="{{ $question->max_recording_time ?? 120 }}"
                                    class="w-40 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                            </div>
                        @endif
                    </div>
                </x-card>
            @endforeach
        </div>

        <div class="flex justify-center pt-2">
            <x-button type="submit" variant="primary" size="lg">
                Lưu cập nhật đề thi
            </x-button>
        </div>
    </form>
</div>

<script>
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
