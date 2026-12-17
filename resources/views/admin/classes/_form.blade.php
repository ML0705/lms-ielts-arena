@php
    $isEdit = isset($class) && $class !== null;
    $backUrl = $isEdit
        ? route('admin.classes.index', ['course_id' => $class->course_id])
        : route('admin.classes.index', array_filter(['course_id' => $selectedCourseId ?? null]));
    $initialCourseId = (string) old('course_id', $class?->course_id ?? $selectedCourseId ?? '');
    $initialStartDate = (string) old('start_date', $class?->start_date?->format('Y-m-d') ?? '');
    $initialEndDate = (string) old('end_date', $class?->end_date?->format('Y-m-d') ?? '');
    $initialStudyDays = array_map('strval', (array) old('study_days', $class?->studyDayList() ?? []));
    $initialStartTime = (string) old('start_time', $class?->start_time ? substr((string) $class->start_time, 0, 5) : '');
    $originalStartDate = $class?->start_date?->format('Y-m-d') ?? '';
    $dayLabels = \App\Models\CourseClass::DAY_LABELS;
    $wasEndDateExtended = old('end_date') !== null
        || ($isEdit && $class?->end_date !== null && isset($calculatedEndDate) && $class->end_date->format('Y-m-d') !== $calculatedEndDate);
@endphp

<div
    x-data="{
        isEdit: @js($isEdit),
        today: @js(today()->format('Y-m-d')),
        courses: @js($courseMetadata),
        courseId: @js($initialCourseId),
        fixedClassCode: @js($isEdit ? ($class->class_code ?? '#' . $class->id) : ''),
        fixedClassName: @js($isEdit ? $class->class_name : ''),
        studyDays: @js($initialStudyDays),
        startTime: @js($initialStartTime),
        originalStartDate: @js($originalStartDate),
        dayLabels: @js($dayLabels),
        startDate: @js($initialStartDate),
        endDate: @js($initialEndDate),
        endDateEdited: @js($wasEndDateExtended),
        confirmOpen: false,
        confirmed: false,
        get selectedCourse() {
            return this.courseId && this.courses[this.courseId] ? this.courses[this.courseId] : null;
        },
        get generatedCode() {
            if (this.isEdit) return this.fixedClassCode;
            return this.selectedCourse ? this.selectedCourse.next_class_code : 'Chọn khóa học để tự sinh';
        },
        get generatedName() {
            if (this.isEdit) return this.fixedClassName;
            return this.selectedCourse ? this.selectedCourse.next_class_name : 'Chọn khóa học để tự sinh';
        },
        get sortedDays() {
            return this.studyDays.map(Number).filter(d => d >= 1 && d <= 7).sort((a, b) => a - b);
        },
        get sessionsPerWeek() {
            return this.sortedDays.length;
        },
        get scheduleSummary() {
            if (this.sortedDays.length === 0) return 'Chưa chọn thứ học';
            return this.sortedDays.map(d => this.dayLabels[d]).join(', ') + ' (' + this.sortedDays.length + ' buổi/tuần)';
        },
        formatStartTime(event) {
            // Người dùng gõ số, tự chèn dấu ':' theo định dạng 24 giờ HH:MM
            const digits = event.target.value.replace(/\D/g, '').slice(0, 4);
            this.startTime = digits.length > 2 ? digits.slice(0, 2) + ':' + digits.slice(2) : digits;
            event.target.value = this.startTime;
        },
        isValidStartTime(value) {
            return /^([01]\d|2[0-3]):[0-5]\d$/.test(value) && value <= '22:00';
        },
        get endTime() {
            if (!this.isValidStartTime(this.startTime)) return '';
            const [h, m] = this.startTime.split(':').map(Number);
            return String(h + 2).padStart(2, '0') + ':' + String(m).padStart(2, '0');
        },
        get courseDurationInfo() {
            if (!this.selectedCourse) return 'Chưa chọn khóa học';
            return this.selectedCourse.duration_hours + ' giờ (' + this.selectedCourse.total_sessions + ' buổi học)';
        },
        get calculatedEndDate() {
            // Ngày kết thúc dự kiến = ngày của buổi học cuối cùng theo các thứ đã chọn
            if (!this.selectedCourse || !this.startDate) return '';
            const totalSessions = Number(this.selectedCourse.total_sessions);
            const days = this.sortedDays;
            if (!Number.isFinite(totalSessions) || totalSessions <= 0 || days.length === 0) return '';
            const parts = this.startDate.split('-').map(Number);
            if (parts.length !== 3 || parts.some(isNaN)) return '';
            let utc = Date.UTC(parts[0], parts[1] - 1, parts[2]);
            let count = 0;
            let last = null;
            for (let i = 0; i < 3660 && count < totalSessions; i++, utc += 86400000) {
                const iso = new Date(utc).getUTCDay() || 7;
                if (days.includes(iso)) {
                    count++;
                    last = utc;
                }
            }
            if (last === null) return '';
            const dt = new Date(last);
            const y = dt.getUTCFullYear();
            const m = String(dt.getUTCMonth() + 1).padStart(2, '0');
            const d = String(dt.getUTCDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        },
        formatDisplayDate(iso) {
            if (!iso) return '—';
            const parts = iso.split('-');
            return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : iso;
        },
        syncEndDate() {
            const calc = this.calculatedEndDate;
            if (!calc) {
                if (!this.endDateEdited) this.endDate = '';
                return;
            }
            if (!this.endDateEdited || !this.endDate || this.endDate < calc) {
                this.endDate = calc;
                this.endDateEdited = false;
            }
        },
        onEndDateInput() {
            this.endDateEdited = true;
        },
        isFormValid() {
            if (!this.isEdit && !this.courseId) return false;
            if (this.sessionsPerWeek < 1) return false;
            if (!this.isValidStartTime(this.startTime)) return false;
            if (!this.startDate) return false;
            if (this.startDate < this.today && !(this.isEdit && this.startDate === this.originalStartDate)) return false;
            const calc = this.calculatedEndDate;
            if (!calc || !this.endDate || this.endDate < calc) return false;
            return true;
        },
        handleSubmit() {
            if (this.confirmed) {
                this.$refs.classForm.submit();
                return;
            }
            if (!this.isFormValid()) {
                this.$refs.classForm.submit();
                return;
            }
            this.confirmOpen = true;
        },
        confirmSubmit() {
            this.confirmed = true;
            this.confirmOpen = false;
            this.$refs.classForm.submit();
        }
    }"
    x-init="syncEndDate()"
    x-on:keydown.escape.window="confirmOpen = false"
>
    <form
        x-ref="classForm"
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
            <div>
                <label for="class_code_display" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Mã lớp học (tự sinh)
                </label>
                <input
                    id="class_code_display"
                    type="text"
                    :value="generatedCode"
                    disabled
                    class="w-full rounded-lg border border-slate-300 bg-slate-100 px-3 py-2 text-sm font-bold text-slate-700 cursor-not-allowed shadow-sm"
                >
                <p class="mt-1 text-xs text-slate-500">
                    Tự sinh theo chữ cái đầu của khóa học và số thứ tự lớp trong khóa.
                </p>
            </div>

            @if ($isEdit)
                <x-form-input
                    name="course_id_display"
                    label="Khóa học"
                    :value="$class->course?->name ?? '—'"
                    :disabled="true"
                    help="Không thể đổi khóa học sau khi tạo lớp."
                />
            @else
                <x-form-input
                    name="course_id"
                    type="select"
                    label="Khóa học"
                    :required="true"
                    x-model="courseId"
                    @change="endDateEdited = false; syncEndDate()"
                >
                    <option value="">-- Chọn khóa học --</option>
                    @foreach($courses as $course)
                        <option value="{{ $course->id }}" @selected($initialCourseId == (string) $course->id)>
                            {{ $course->name }} ({{ $course->duration }} giờ)
                        </option>
                    @endforeach
                </x-form-input>
            @endif
        </div>

        <div>
            <label for="class_name_display" class="block text-sm font-semibold text-slate-700 mb-1.5">
                Tên lớp học (tự sinh)
            </label>
            <input
                id="class_name_display"
                type="text"
                :value="generatedName"
                disabled
                class="w-full rounded-lg border border-slate-300 bg-slate-100 px-3 py-2 text-sm font-bold text-slate-700 cursor-not-allowed shadow-sm"
            >
            <p class="mt-1 text-xs text-slate-500">
                Tên lớp = Tên khóa học - KX (X là số thứ tự lớp trong khóa, ví dụ: IELTS Chuyên Sâu 6.5+ - K20).
            </p>
        </div>

        {{-- Lịch học: các thứ trong tuần + khung giờ (mỗi buổi đúng 2 tiếng) --}}
        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-4">
            <div>
                <p class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Thứ học trong tuần <span class="text-red-600">*</span>
                </p>
                <div class="flex flex-wrap sm:flex-nowrap gap-2">
                    @foreach ($dayLabels as $dayValue => $dayLabel)
                        <label class="flex flex-1 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border px-2 py-1.5 text-sm cursor-pointer select-none transition-colors"
                               :class="studyDays.includes('{{ $dayValue }}') ? 'border-[#C8102E] bg-red-50 text-[#C8102E] font-semibold' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'">
                            <input
                                type="checkbox"
                                name="study_days[]"
                                value="{{ $dayValue }}"
                                x-model="studyDays"
                                @change="syncEndDate()"
                                class="rounded border-slate-300 text-[#C8102E] focus:ring-[#C8102E]"
                            >
                            {{ $dayLabel }}
                        </label>
                    @endforeach
                </div>
                <p class="mt-1 text-xs text-slate-500">
                    Số buổi học trong tuần = số thứ đã chọn:
                    <span class="font-semibold text-[#C8102E]" x-text="scheduleSummary"></span>
                </p>
                @error('study_days')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
                @error('study_days.*')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="start_time" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Giờ bắt đầu <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="start_time"
                        type="text"
                        name="start_time"
                        inputmode="numeric"
                        maxlength="5"
                        placeholder="--:--"
                        autocomplete="off"
                        x-model="startTime"
                        @input="formatStartTime($event)"
                        value="{{ $initialStartTime }}"
                        class="w-full rounded-lg border px-3 py-2 text-sm shadow-sm tracking-wider focus:ring-[#C8102E] {{ $errors->has('start_time') ? 'border-red-500' : 'border-slate-300 focus:border-[#C8102E]' }}"
                    >
                    <p class="mt-1 text-xs"
                       :class="startTime.length === 5 && !isValidStartTime(startTime) ? 'text-red-600 font-medium' : 'text-slate-500'"
                       x-text="startTime.length === 5 && !isValidStartTime(startTime) ? 'Giờ không hợp lệ: nhập dạng 24 giờ từ 00:00 đến 22:00.' : 'Nhập dạng 24 giờ (VD: 20:00), muộn nhất 22:00.'">Nhập dạng 24 giờ (VD: 20:00), muộn nhất 22:00.</p>
                    @error('start_time')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="end_time_display" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Giờ kết thúc (tự tính)
                    </label>
                    <input
                        id="end_time_display"
                        type="text"
                        :value="endTime || '—'"
                        disabled
                        class="w-full rounded-lg border border-slate-300 bg-slate-100 px-3 py-2 text-sm font-bold text-slate-700 cursor-not-allowed shadow-sm"
                    >
                    <p class="mt-1 text-xs text-slate-500">Mỗi buổi học đúng 2 tiếng (ví dụ: 20:00 - 22:00).</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

            <x-form-input
                name="start_date"
                type="date"
                label="Thời gian mở lớp học"
                :value="$initialStartDate"
                :required="true"
                x-model="startDate"
                @change="syncEndDate()"
            />

            <div>
                <x-form-input
                    name="end_date"
                    type="date"
                    label="Thời gian kết thúc lớp học"
                    :value="$initialEndDate"
                    :required="true"
                    x-model="endDate"
                    x-bind:min="calculatedEndDate || null"
                    @input="onEndDateInput()"
                />
                <p class="mt-1 text-xs text-slate-500">
                    Dự kiến tự tính:
                    <span class="font-semibold text-[#C8102E]" x-text="formatDisplayDate(calculatedEndDate)">—</span>
                    (chỉ được gia hạn lớn hơn ngày dự kiến).
                </p>
            </div>
        </div>

        <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600 flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="font-semibold text-slate-700">Quy đổi thời lượng khóa học:</span>
                <span x-text="courseDurationInfo"></span>
            </div>
            <div>
                <span class="font-semibold text-slate-700">Trạng thái lớp mặc định:</span>
                <x-badge :status="$class?->status ?? config('lms.class_status_running')" />
            </div>
        </div>

        <x-form-input
            name="room"
            label="Phòng học / Địa điểm"
            placeholder="Ví dụ: Phòng 402-A2 (không bắt buộc)"
            :value="$class?->room"
        />

        <x-form-input
            name="description"
            type="textarea"
            label="Thông tin mô tả chung"
            rows="4"
            placeholder="Nhập thông tin mô tả chung về lớp học, lịch học hoặc ghi chú..."
            :value="$class?->description"
        />

        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
            <x-button :href="$backUrl" variant="outline">Hủy</x-button>
            <x-button type="submit" variant="primary">{{ $submitLabel }}</x-button>
        </div>
    </form>

    {{-- Popup xác nhận tạo / sửa lớp học --}}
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
