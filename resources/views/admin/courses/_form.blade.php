@php
    $isEdit = isset($course) && $course !== null;
    $skillFields = [
        'listening' => ['field' => 'target_listening', 'label' => 'Listening'],
        'reading'   => ['field' => 'target_reading',   'label' => 'Reading'],
        'writing'   => ['field' => 'target_writing',   'label' => 'Writing'],
        'speaking'  => ['field' => 'target_speaking',  'label' => 'Speaking'],
    ];
@endphp

<div
    x-data="{
        name: @js((string) old('name', $course?->name ?? '')),
        description: @js((string) old('description', $course?->description ?? '')),
        duration: @js((string) old('duration', $course?->duration ?? '')),
        skills: {
            listening: @js(old('target_listening', $course?->target_listening) !== null && old('target_listening', $course?->target_listening) !== '' ? (string) old('target_listening', $course?->target_listening) : ''),
            reading: @js(old('target_reading', $course?->target_reading) !== null && old('target_reading', $course?->target_reading) !== '' ? (string) old('target_reading', $course?->target_reading) : ''),
            writing: @js(old('target_writing', $course?->target_writing) !== null && old('target_writing', $course?->target_writing) !== '' ? (string) old('target_writing', $course?->target_writing) : ''),
            speaking: @js(old('target_speaking', $course?->target_speaking) !== null && old('target_speaking', $course?->target_speaking) !== '' ? (string) old('target_speaking', $course?->target_speaking) : ''),
        },
        confirmOpen: false,
        confirmed: false,
        roundIelts(score) {
            const floor = Math.floor(score);
            const remainder = score - floor;
            if (remainder < 0.25) return floor;
            if (remainder < 0.75) return floor + 0.5;
            return floor + 1.0;
        },
        get computedOverall() {
            const vals = Object.values(this.skills)
                .map(v => String(v).trim())
                .filter(v => v !== '')
                .map(v => Number(v))
                .filter(n => Number.isFinite(n) && n >= 0 && n <= 9);
            if (vals.length === 0) return '—';
            const avg = vals.reduce((a, b) => a + b, 0) / vals.length;
            return this.roundIelts(avg).toFixed(1);
        },
        isFormValid() {
            if (this.name.trim() === '' || this.description.trim() === '') return false;
            const durStr = String(this.duration).trim();
            if (!/^\d+$/.test(durStr)) return false;
            const durNum = Number(durStr);
            if (!Number.isInteger(durNum) || durNum < 1 || durNum > 100) return false;
            const nonEmpty = Object.values(this.skills)
                .map(v => String(v).trim())
                .filter(v => v !== '');
            if (nonEmpty.length !== 4) return false;
            return nonEmpty.every(v => {
                const n = Number(v);
                return Number.isFinite(n) && n >= 0 && n <= 9 && Math.abs(n * 2 - Math.round(n * 2)) < 1e-9;
            });
        },
        handleSubmit() {
            if (this.confirmed) {
                this.$refs.courseForm.submit();
                return;
            }
            if (!this.isFormValid()) {
                this.$refs.courseForm.submit();
                return;
            }
            this.confirmOpen = true;
        },
        confirmSubmit() {
            this.confirmed = true;
            this.confirmOpen = false;
            this.$refs.courseForm.submit();
        }
    }"
    x-on:keydown.escape.window="confirmOpen = false"
>
    <form
        x-ref="courseForm"
        action="{{ $action }}"
        method="POST"
        @submit.prevent="handleSubmit()"
        class="space-y-5"
        novalidate
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <x-form-input
                name="course_code_display"
                label="Mã khóa học (tự sinh)"
                :value="$isEdit ? '#' . $course->id : 'Tự sinh (dự kiến #' . $nextCode . ')'"
                :disabled="true"
                help="Mã khóa học do hệ thống tự động cấp."
            />

            <x-form-input
                name="duration"
                type="text"
                inputmode="numeric"
                label="Thời lượng khóa học (giờ)"
                placeholder="Nhập số nguyên từ 1 đến 100"
                :value="$course?->duration"
                :required="true"
                x-model="duration"
                help="Chỉ nhập số nguyên dương từ 1 đến 100."
            />
        </div>

        <x-form-input
            name="name"
            label="Tên khóa học"
            placeholder="Ví dụ: Khóa luyện thi IELTS Chuyên Sâu 6.5+"
            :value="$course?->name"
            :required="true"
            x-model="name"
        />

        <x-form-input
            name="description"
            type="textarea"
            label="Mô tả khóa học"
            rows="4"
            placeholder="Ví dụ: Khóa học bứt tốc giúp học viên nắm vững kỹ năng xử lý cả 4 đề thi IELTS."
            :value="$course?->description"
            :required="true"
            x-model="description"
        />

        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">
                        Mục tiêu đầu ra theo kỹ năng <span class="text-red-600">*</span>
                    </h3>
                    <p class="text-xs text-slate-500">
                        Bắt buộc nhập đủ cả 4 kỹ năng (từ 0 đến 9, bước 0.5). Overall tự tính từ 4 kỹ năng.
                    </p>
                </div>
                <div class="rounded-lg border border-red-200 bg-white px-4 py-2 text-right">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        Mục tiêu Overall (tự tính)
                    </div>
                    <div class="text-xl font-extrabold text-[#C8102E]" x-text="computedOverall">
                        {{ $course?->output_overall !== null ? number_format((float) $course->output_overall, 1) : '—' }}
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach ($skillFields as $key => $info)
                    <x-form-input
                        :name="$info['field']"
                        type="number"
                        step="0.5"
                        min="0"
                        max="9"
                        :label="$info['label']"
                        placeholder="0.0 - 9.0"
                        :value="$course?->{$info['field']}"
                        :required="true"
                        x-model="skills.{{ $key }}"
                    />
                @endforeach
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
            <x-button :href="route('admin.courses.index')" variant="outline">Hủy</x-button>
            <x-button type="submit" variant="primary">{{ $submitLabel }}</x-button>
        </div>
    </form>

    {{-- Popup xác nhận tạo / sửa khóa học --}}
    <div
        x-show="confirmOpen"
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50"
        style="display: none;"
        role="dialog"
        aria-modal="true"
    >
        <div @click.outside="confirmOpen = false" class="w-full max-w-md bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden text-left">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-800">{{ $confirmTitle }}</h3>
                <button type="button" @click="confirmOpen = false" class="text-slate-400 hover:text-slate-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="px-6 py-5 text-sm text-slate-600">
                <p>{{ $confirmMessage }}</p>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
                <x-button type="button" variant="outline" size="sm" @click="confirmOpen = false">
                    Hủy
                </x-button>
                <x-button type="button" variant="primary" size="sm" @click="confirmSubmit()">
                    Đồng ý
                </x-button>
            </div>
        </div>
    </div>
</div>
