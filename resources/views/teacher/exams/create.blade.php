@extends('layouts.app')

@section('title', 'Tạo bài tập mới')

@section('content')
<div
    class="max-w-4xl mx-auto space-y-6"
    x-data="{
        dragging: false,
        checking: false,
        fileValid: false,
        selectedFileName: '',
        selectedFileSize: '',
        validSummary: '',
        clientError: '',
        maxBytes: {{ $maxSizeMb * 1024 * 1024 }},
        maxMb: {{ $maxSizeMb }},
        checkUrl: @js(route('teacher.exams.check_file')),
        csrfToken: document.querySelector('meta[name=csrf-token]')?.getAttribute('content') ?? '',
        formatBytes(bytes) {
            if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
            return Math.max(bytes / 1024, 0.01).toFixed(2) + ' KB';
        },
        async validateAndSetFile(file) {
            this.clientError = '';
            this.validSummary = '';
            this.fileValid = false;

            if (!file) {
                this.clearFile();
                return false;
            }

            const parts = file.name.split('.');
            const ext = parts.length > 1 ? parts.pop().toLowerCase() : '';
            if (ext !== 'xlsx') {
                this.clearFile();
                this.clientError = 'File không đúng định dạng (Chỉ hỗ trợ tệp Excel .xlsx). Vui lòng tải lại file khác.';
                return false;
            }

            if (file.size > this.maxBytes) {
                this.clearFile();
                this.clientError = 'File vượt quá dung lượng cho phép (Tối đa ' + this.maxMb + 'MB). Vui lòng tải lại file khác.';
                return false;
            }

            this.selectedFileName = file.name;
            this.selectedFileSize = this.formatBytes(file.size);
            this.checking = true;

            try {
                const formData = new FormData();
                formData.append('excel_file', file);

                const response = await fetch(this.checkUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                const data = await response.json();
                if (!response.ok || !data.valid) {
                    this.clearFile();
                    this.clientError = data.message || 'File tải lên sai định dạng cột mẫu, vui lòng tải lại file đúng mẫu.';
                    return false;
                }

                this.fileValid = true;
                this.validSummary = data.message || 'File và cấu trúc cột hợp lệ, sẵn sàng tải lên.';
                return true;
            } catch (e) {
                this.clearFile();
                this.clientError = 'Không thể kiểm tra tệp Excel. Vui lòng thử lại.';
                return false;
            } finally {
                this.checking = false;
            }
        },
        async handleFileSelect(event) {
            const file = event.target.files[0] ?? null;
            await this.validateAndSetFile(file);
        },
        async handleDrop(event) {
            this.dragging = false;
            const file = event.dataTransfer.files[0] ?? null;
            if (!file) return;
            const ok = await this.validateAndSetFile(file);
            if (ok && this.$refs.fileInput) {
                const dt = new DataTransfer();
                dt.items.add(file);
                this.$refs.fileInput.files = dt.files;
            }
        },
        clearFile() {
            this.selectedFileName = '';
            this.selectedFileSize = '';
            this.validSummary = '';
            this.fileValid = false;
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        },
        handleSubmit(event) {
            if (this.checking) {
                event.preventDefault();
                return;
            }
            if (!this.$refs.fileInput?.files?.length || !this.fileValid) {
                event.preventDefault();
                if (!this.clientError) {
                    this.clientError = 'Vui lòng chọn file Excel (.xlsx) hợp lệ theo mẫu trước khi nhấn Tải lên.';
                }
            }
        }
    }"
>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-button :href="route('teacher.exams.index')" variant="outline" size="sm">
            ← Quay lại Ngân hàng đề
        </x-button>
        <x-button :href="route('teacher.exams.sample')" variant="outline-primary" size="sm">
            Tải file Excel mẫu (.xlsx)
        </x-button>
    </div>

    <x-card
        title="TẠO BÀI TẬP MỚI TỪ FILE EXCEL"
        subtitle="Tải lên tệp Excel (.xlsx) theo mẫu gồm 2 sheet: Đoạn văn và Câu hỏi để trích xuất và kiểm tra trước khi lưu."
        :accent="true"
    >
        <form action="{{ route('teacher.exams.preview') }}" method="POST" enctype="multipart/form-data" class="space-y-5" @submit="handleSubmit($event)">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-4">
                    <x-form-input
                        name="exam_code_preview"
                        label="Mã bài tập (tự động sinh)"
                        :value="$suggestedCode"
                        :disabled="true"
                        help="Hệ thống tự động cấp mã chính thức khi lưu."
                    />
                </div>
                <div class="md:col-span-8">
                    <x-form-input
                        name="title"
                        label="Tên bài tập"
                        placeholder="Ví dụ: IELTS Reading & Listening Practice 01"
                        :required="true"
                    />
                </div>
                <div class="md:col-span-12">
                    <x-form-input
                        name="description"
                        type="textarea"
                        label="Mô tả bài tập"
                        rows="3"
                        placeholder="Nhập hướng dẫn hoặc mô tả ngắn gọn cho bài tập..."
                    />
                </div>

                <div class="md:col-span-12">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Tệp Excel câu hỏi (.xlsx) <span class="text-red-600">*</span>
                    </label>

                    <input
                        type="file"
                        name="excel_file"
                        x-ref="fileInput"
                        accept=".xlsx"
                        class="hidden"
                        @change="handleFileSelect($event)"
                    >

                    <div
                        @dragover.prevent="dragging = true"
                        @dragleave.prevent="dragging = false"
                        @drop.prevent="handleDrop($event)"
                        :class="{
                            'border-emerald-500 bg-emerald-50': fileValid && !clientError,
                            'border-red-500 bg-red-50': dragging || clientError || {{ $errors->has('excel_file') ? 'true' : 'false' }},
                            'border-slate-300 bg-slate-50 hover:border-slate-400': !fileValid && !dragging && !clientError && !{{ $errors->has('excel_file') ? 'true' : 'false' }}
                        }"
                        class="rounded-xl border-2 border-dashed p-6 text-center transition-colors"
                    >
                        <template x-if="!selectedFileName">
                            <div class="space-y-3">
                                <p class="text-sm font-medium text-slate-700">
                                    Kéo thả file Excel (.xlsx) vào đây hoặc nhấn nút bên dưới để chọn tệp
                                </p>
                                <x-button type="button" variant="outline-primary" size="sm" @click="$refs.fileInput.click()">
                                    Chọn tệp Excel (.xlsx)
                                </x-button>
                                <p class="text-xs text-slate-500">
                                    Chỉ hỗ trợ file .xlsx (tối đa {{ $maxSizeMb }}MB) gồm 2 sheet 'Đoạn văn' và 'Câu hỏi'.
                                </p>
                            </div>
                        </template>

                        <template x-if="selectedFileName">
                            <div class="flex flex-wrap items-center justify-between gap-3 text-left">
                                <div class="min-w-0">
                                    <div class="text-sm font-bold text-slate-800 truncate" x-text="selectedFileName"></div>
                                    <div x-show="checking" class="text-xs text-amber-700 mt-0.5">
                                        Dung lượng: <span x-text="selectedFileSize"></span> — Đang kiểm tra định dạng file và cấu trúc cột mẫu...
                                    </div>
                                    <div x-show="!checking && fileValid" class="text-xs font-medium text-emerald-700 mt-0.5">
                                        Dung lượng: <span x-text="selectedFileSize"></span> — <span x-text="validSummary"></span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-button type="button" variant="outline" size="xs" @click="$refs.fileInput.click()">
                                        Đổi tệp
                                    </x-button>
                                    <x-button type="button" variant="outline-danger" size="xs" @click="clearFile()">
                                        Xóa tệp
                                    </x-button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div
                        x-show="clientError"
                        style="display: none;"
                        class="mt-2 rounded-lg border border-red-300 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700"
                        x-text="clientError"
                    ></div>

                    @error('excel_file')
                        <div class="mt-2 rounded-lg border border-red-300 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                            {{ $message }}
                        </div>
                    @enderror
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600 space-y-2">
                <div class="font-bold text-slate-800">Các dạng câu hỏi &amp; cấu trúc file Excel được hỗ trợ:</div>
                <ul class="list-disc pl-5 space-y-1">
                    <li><strong>Sheet 1 – "Đoạn văn"</strong>: Mã đoạn, Kỹ năng (Listening / Reading / Writing / Speaking), Phần thi (Part 1–4 / Passage 1–3 / Task 1–2 / Chung), Tiêu đề, Nội dung, File đính kèm.</li>
                    <li><strong>Sheet 2 – "Câu hỏi"</strong>: hỗ trợ 5 dạng <strong>Trắc nghiệm</strong> (đủ 4 phương án A–D, đúng 1 đáp án đúng), <strong>True/False</strong> (True/False), <strong>Điền từ</strong> (STT Ô trống &amp; Từ khóa đáp án), <strong>Viết</strong> (Tự luận) và <strong>Nói</strong> (Giới hạn TG ghi âm).</li>
                    <li>Điểm số của mỗi câu hỏi bắt buộc phải là số dương (&gt; 0).</li>
                </ul>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <x-button :href="route('teacher.exams.index')" variant="outline">Hủy</x-button>
                <x-button type="submit" variant="primary" size="md" x-bind:disabled="checking">
                    <span x-show="!checking">Tải lên</span>
                    <span x-show="checking" style="display: none;">Đang kiểm tra...</span>
                </x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
