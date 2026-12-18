@extends('layouts.app')

@section('title', 'Giao bài tập cho lớp học')

@section('content')
@php
    $examCode = 'BT' . str_pad((string) $exam->id, 4, '0', STR_PAD_LEFT);
    $sessionsData = $selectedClass
        ? $selectedClass->lessonSessions->map(fn ($s, $idx) => [
            'id'    => (string) $s->id,
            'label' => 'Buổi ' . ($idx + 1) . ' - Ngày ' . \Carbon\Carbon::parse($s->lesson_date)->format('d/m/Y'),
        ])->values()->all()
        : [];
    $typesData = $assignmentTypes->mapWithKeys(fn ($t) => [(string) $t->id => $t->name])->all();
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-button :href="route('teacher.exams.index')" variant="outline" size="sm">
            ← Quay lại ngân hàng đề
        </x-button>
        <x-badge variant="primary">{{ $examCode }}</x-badge>
    </div>

    <x-card :accent="true">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Đang chọn bài tập trong Ngân hàng đề</div>
                <h2 class="text-xl font-bold text-slate-800 mt-1">{{ $exam->title }}</h2>
                @if ($exam->description)
                    <p class="text-sm text-slate-500 mt-1">{{ $exam->description }}</p>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-badge variant="secondary">{{ $exam->passages_count }} đoạn văn</x-badge>
                <x-badge variant="info">{{ $exam->questions_count }} câu hỏi</x-badge>
            </div>
        </div>
    </x-card>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-5">
            @if (! $selectedClass)
                {{-- HĐ6 - HĐ7: Chọn lớp học cần giao -> Tiếp tục --}}
                <x-card title="BƯỚC 1: CHỌN LỚP HỌC CẦN GIAO" subtitle="Chỉ hiển thị các lớp đang diễn ra mà bạn phụ trách">
                    @if ($step1Error)
                        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-700">
                            {{ $step1Error }}
                        </div>
                    @endif

                    @if ($classes->isEmpty())
                        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-800">
                            Bạn chưa được phân công lớp học nào đang diễn ra để giao bài tập.
                        </div>
                    @else
                        <form action="{{ route('teacher.assignments.assign', $exam->id) }}" method="GET" class="space-y-4">
                            <input type="hidden" name="step1_submit" value="1">

                            <x-form-input
                                name="course_class_id"
                                type="select"
                                label="Lớp học cần giao"
                                :required="true"
                            >
                                <option value="">-- Chọn lớp học cần giao --</option>
                                @foreach ($classes as $classItem)
                                    <option value="{{ $classItem->id }}" @selected(request('course_class_id') == $classItem->id)>
                                        {{ $classItem->class_name }} ({{ $classItem->course->name ?? 'Khóa học' }})
                                    </option>
                                @endforeach
                            </x-form-input>

                            <x-button type="submit" variant="primary" size="lg" class="w-full">
                                Tiếp tục →
                            </x-button>
                        </form>
                    @endif
                </x-card>
            @else
                {{-- HĐ8 - HĐ12: Form cấu hình giao bài + Kiểm tra hợp lệ + Popup xác nhận --}}
                <div
                    x-data="{
                        examTitle: @js($exam->title),
                        className: @js($selectedClass->class_name),
                        validateUrl: @js(route('teacher.assignments.assign.validate', $exam->id)),
                        csrfToken: document.querySelector('meta[name=csrf-token]')?.getAttribute('content') ?? '',
                        typeNames: @js($typesData),
                        sessionNames: @js(collect($sessionsData)->pluck('label', 'id')->all()),
                        assignmentTypeId: @js((string) old('assignment_type_id', '')),
                        lessonSessionId: @js((string) old('lesson_session_id', '')),
                        openTime: @js((string) old('open_time', '')),
                        closeTime: @js((string) old('close_time', '')),
                        durationMinutes: @js((string) old('duration_minutes', '')),
                        isUnlimited: @js((bool) old('is_unlimited', false)),
                        maxAttempts: @js((string) old('max_attempts', '1')),
                        checking: false,
                        confirmOpen: false,
                        nowMin: '',
                        refreshNowMin() {
                            // Giá trị nhỏ nhất cho ô ngày giờ = thời điểm hiện tại (không cho chọn quá khứ)
                            const d = new Date();
                            const pad = (n) => String(n).padStart(2, '0');
                            this.nowMin = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
                        },
                        get closeMin() {
                            return this.openTime && this.openTime > this.nowMin ? this.openTime : this.nowMin;
                        },
                        checkPastTimes() {
                            this.refreshNowMin();
                            const errors = {};
                            if (this.openTime && this.openTime < this.nowMin) {
                                errors.open_time = ['Thời gian mở bài không được ở trong quá khứ.'];
                            }
                            if (this.closeTime && this.closeTime < this.nowMin) {
                                errors.close_time = ['Thời gian đóng bài không được ở trong quá khứ.'];
                            }
                            return errors;
                        },
                        clientErrors: {},
                        errorList: [],
                        formatDateTime(val) {
                            if (!val) return '---';
                            const d = new Date(val);
                            if (Number.isNaN(d.getTime())) return val;
                            const pad = (n) => String(n).padStart(2, '0');
                            return `${pad(d.getHours())}:${pad(d.getMinutes())} ${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()}`;
                        },
                        firstError(field) {
                            return this.clientErrors[field]?.[0] ?? null;
                        },
                        async validateAndConfirm() {
                            this.clientErrors = {};
                            this.errorList = [];

                            const pastErrors = this.checkPastTimes();
                            if (Object.keys(pastErrors).length > 0) {
                                this.clientErrors = pastErrors;
                                this.errorList = Object.values(pastErrors).flat();
                                return;
                            }

                            this.checking = true;

                            try {
                                const formData = new FormData(this.$refs.assignForm);
                                const response = await fetch(this.validateUrl, {
                                    method: 'POST',
                                    headers: {
                                        'X-CSRF-TOKEN': this.csrfToken,
                                        'Accept': 'application/json',
                                    },
                                    body: formData,
                                });

                                const data = await response.json();
                                if (!response.ok) {
                                    this.clientErrors = data.errors || {};
                                    this.errorList = Object.values(this.clientErrors).flat();
                                    if (this.errorList.length === 0) {
                                        this.errorList = [data.message || 'Thông tin giao bài chưa hợp lệ, vui lòng kiểm tra lại.'];
                                    }
                                    return;
                                }

                                this.confirmOpen = true;
                            } catch (e) {
                                this.errorList = ['Không thể kiểm tra dữ liệu cấu hình. Vui lòng thử lại.'];
                            } finally {
                                this.checking = false;
                            }
                        },
                        submitConfirmed() {
                            this.confirmOpen = false;
                            this.$refs.assignForm.submit();
                        }
                    }"
                    x-on:keydown.escape.window="confirmOpen = false"
                    x-init="refreshNowMin()"
                >
                    <x-card title="BƯỚC 2: CẤU HÌNH GIAO BÀI">
                        <x-slot:actions>
                            <x-button :href="route('teacher.assignments.assign', $exam->id)" variant="outline" size="xs">
                                Đổi lớp khác
                            </x-button>
                        </x-slot:actions>

                        <template x-if="errorList.length > 0">
                            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                                <div class="font-semibold mb-1">Thông tin cấu hình chưa hợp lệ:</div>
                                <ul class="list-disc pl-5 space-y-0.5 text-xs">
                                    <template x-for="(msg, idx) in errorList" :key="idx">
                                        <li x-text="msg"></li>
                                    </template>
                                </ul>
                            </div>
                        </template>

                        <form
                            x-ref="assignForm"
                            action="{{ route('teacher.assignments.assign.store', $exam->id) }}"
                            method="POST"
                            class="space-y-4"
                            @submit.prevent="validateAndConfirm"
                        >
                            @csrf
                            <input type="hidden" name="course_class_id" value="{{ $selectedClass->id }}">

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tên bài tập</label>
                                <input
                                    type="text"
                                    value="{{ $exam->title }}"
                                    readonly
                                    disabled
                                    class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-600 cursor-not-allowed"
                                >
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">Lớp học</label>
                                <input
                                    type="text"
                                    value="{{ $selectedClass->class_name }}"
                                    readonly
                                    disabled
                                    class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-600 cursor-not-allowed"
                                >
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                                    Loại bài tập <span class="text-red-600">*</span>
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    @foreach ($assignmentTypes as $type)
                                        <label
                                            class="flex items-center gap-2.5 rounded-lg border px-3 py-2.5 text-sm font-medium cursor-pointer transition-colors"
                                            :class="assignmentTypeId === '{{ $type->id }}' ? 'border-[#C8102E] bg-red-50 text-[#C8102E]' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                                        >
                                            <input
                                                type="radio"
                                                name="assignment_type_id"
                                                value="{{ $type->id }}"
                                                x-model="assignmentTypeId"
                                                class="text-[#C8102E] focus:ring-[#C8102E]"
                                            >
                                            <span>{{ $type->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('assignment_type_id')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                                <p x-show="firstError('assignment_type_id')" x-text="firstError('assignment_type_id')" style="display: none;" class="mt-1 text-xs font-medium text-red-600"></p>
                            </div>

                            <div>
                                <label for="lesson_session_id" class="block text-sm font-semibold text-slate-700 mb-1.5">
                                    Buổi học <span class="text-red-600">*</span>
                                </label>
                                <select
                                    id="lesson_session_id"
                                    name="lesson_session_id"
                                    x-model="lessonSessionId"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm focus:border-[#C8102E] focus:outline-none focus:ring-2 focus:ring-red-100"
                                >
                                    <option value="">-- Chọn buổi học của lớp --</option>
                                    @foreach ($sessionsData as $session)
                                        <option value="{{ $session['id'] }}" @selected(old('lesson_session_id') == $session['id'])>
                                            {{ $session['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @if (empty($sessionsData))
                                    <p class="mt-1 text-xs font-medium text-amber-700">Lớp học này chưa có buổi học nào.</p>
                                @endif
                                @error('lesson_session_id')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                                <p x-show="firstError('lesson_session_id')" x-text="firstError('lesson_session_id')" style="display: none;" class="mt-1 text-xs font-medium text-red-600"></p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="open_time" class="block text-sm font-semibold text-slate-700 mb-1.5">
                                        Thời gian mở bài <span class="text-red-600">*</span>
                                    </label>
                                    <input
                                        id="open_time"
                                        type="datetime-local"
                                        name="open_time"
                                        x-model="openTime"
                                        :min="nowMin"
                                        @focus="refreshNowMin()"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm focus:border-[#C8102E] focus:outline-none focus:ring-2 focus:ring-red-100"
                                    >
                                    <p class="mt-1 text-[11px] text-slate-500">Không được chọn thời điểm trong quá khứ. Chọn đúng thời điểm hiện tại thì bài tập mở ngay sau khi giao.</p>
                                    @error('open_time')
                                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                    <p x-show="firstError('open_time')" x-text="firstError('open_time')" style="display: none;" class="mt-1 text-xs font-medium text-red-600"></p>
                                </div>

                                <div>
                                    <label for="close_time" class="block text-sm font-semibold text-slate-700 mb-1.5">
                                        Thời gian đóng bài <span class="text-red-600">*</span>
                                    </label>
                                    <input
                                        id="close_time"
                                        type="datetime-local"
                                        name="close_time"
                                        x-model="closeTime"
                                        :min="closeMin"
                                        @focus="refreshNowMin()"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm focus:border-[#C8102E] focus:outline-none focus:ring-2 focus:ring-red-100"
                                    >
                                    @error('close_time')
                                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                    <p x-show="firstError('close_time')" x-text="firstError('close_time')" style="display: none;" class="mt-1 text-xs font-medium text-red-600"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                                <div>
                                    <label for="duration_minutes" class="block text-sm font-semibold text-slate-700 mb-1.5">
                                        Thời gian làm bài (phút) <span class="text-red-600">*</span>
                                    </label>
                                    <input
                                        id="duration_minutes"
                                        type="number"
                                        name="duration_minutes"
                                        min="1"
                                        max="480"
                                        placeholder="VD: 45, 60..."
                                        x-model="durationMinutes"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm focus:border-[#C8102E] focus:outline-none focus:ring-2 focus:ring-red-100"
                                    >
                                    @error('duration_minutes')
                                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                    <p x-show="firstError('duration_minutes')" x-text="firstError('duration_minutes')" style="display: none;" class="mt-1 text-xs font-medium text-red-600"></p>
                                </div>

                                <div>
                                    <label for="max_attempts" class="block text-sm font-semibold text-slate-700 mb-1.5">
                                        Số lần làm lại <span class="text-red-600">*</span>
                                    </label>
                                    <input
                                        id="max_attempts"
                                        type="number"
                                        name="max_attempts"
                                        min="1"
                                        max="100"
                                        x-model="maxAttempts"
                                        :disabled="isUnlimited"
                                        :class="isUnlimited ? 'bg-slate-100 text-slate-400 cursor-not-allowed' : 'bg-white text-slate-800'"
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-[#C8102E] focus:outline-none focus:ring-2 focus:ring-red-100"
                                    >
                                    <label class="mt-2 inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            name="is_unlimited"
                                            value="1"
                                            x-model="isUnlimited"
                                            class="rounded border-slate-300 text-[#C8102E] focus:ring-[#C8102E]"
                                        >
                                        <span>Không giới hạn số lần làm lại</span>
                                    </label>
                                    @error('max_attempts')
                                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                    <p x-show="firstError('max_attempts')" x-text="firstError('max_attempts')" style="display: none;" class="mt-1 text-xs font-medium text-red-600"></p>
                                </div>
                            </div>

                            <div class="pt-2">
                                <x-button type="submit" variant="primary" size="lg" class="w-full" x-bind:disabled="checking">
                                    <span x-show="!checking">Giao bài</span>
                                    <span x-show="checking" style="display: none;">Đang kiểm tra cấu hình...</span>
                                </x-button>
                            </div>
                        </form>
                    </x-card>

                    {{-- HĐ11 - HĐ12: Popup xác nhận giao bài --}}
                    <div
                        x-show="confirmOpen"
                        x-transition.opacity
                        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50"
                        style="display: none;"
                        role="dialog"
                        aria-modal="true"
                    >
                        <div @click.outside="confirmOpen = false" class="w-full max-w-lg bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden text-left">
                            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-[#FFFDF0]">
                                <h3 class="text-base font-bold text-[#C8102E]">Xác nhận giao bài tập</h3>
                                <button type="button" @click="confirmOpen = false" class="text-slate-400 hover:text-slate-600">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>

                            <div class="px-6 py-5 space-y-3 text-sm text-slate-700">
                                <p class="text-slate-600">Vui lòng kiểm tra lại thông tin cấu hình trước khi xác nhận giao bài:</p>
                                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 space-y-2 text-xs sm:text-sm">
                                    <div class="flex justify-between gap-3">
                                        <span class="text-slate-500">Tên bài tập:</span>
                                        <strong class="text-slate-800 text-right" x-text="examTitle"></strong>
                                    </div>
                                    <div class="flex justify-between gap-3">
                                        <span class="text-slate-500">Lớp học:</span>
                                        <strong class="text-slate-800 text-right" x-text="className"></strong>
                                    </div>
                                    <div class="flex justify-between gap-3">
                                        <span class="text-slate-500">Loại bài tập:</span>
                                        <strong class="text-slate-800 text-right" x-text="typeNames[assignmentTypeId] || '---'"></strong>
                                    </div>
                                    <div class="flex justify-between gap-3">
                                        <span class="text-slate-500">Buổi học:</span>
                                        <strong class="text-slate-800 text-right" x-text="sessionNames[lessonSessionId] || '---'"></strong>
                                    </div>
                                    <div class="flex justify-between gap-3">
                                        <span class="text-slate-500">Thời gian mở bài:</span>
                                        <strong class="text-slate-800 text-right" x-text="formatDateTime(openTime)"></strong>
                                    </div>
                                    <div class="flex justify-between gap-3">
                                        <span class="text-slate-500">Thời gian đóng bài:</span>
                                        <strong class="text-slate-800 text-right" x-text="formatDateTime(closeTime)"></strong>
                                    </div>
                                    <div class="flex justify-between gap-3">
                                        <span class="text-slate-500">Thời gian làm bài:</span>
                                        <strong class="text-slate-800 text-right" x-text="(durationMinutes || 0) + ' phút'"></strong>
                                    </div>
                                    <div class="flex justify-between gap-3">
                                        <span class="text-slate-500">Số lần làm lại:</span>
                                        <strong class="text-slate-800 text-right" x-text="isUnlimited ? 'Không giới hạn' : (maxAttempts + ' lần')"></strong>
                                    </div>
                                </div>
                            </div>

                            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
                                <x-button type="button" variant="outline" size="sm" @click="confirmOpen = false">
                                    Hủy
                                </x-button>
                                <x-button type="button" variant="primary" size="sm" @click="submitConfirmed">
                                    Đồng ý
                                </x-button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="lg:col-span-7">
            <x-card title="DANH SÁCH LƯỢT ĐÃ GIAO ĐỀ NÀY" :padding="false">
                <x-table :headers="[
                    ['label' => 'STT', 'class' => 'text-center w-14'],
                    ['label' => 'Lớp / Buổi học', 'class' => 'text-left'],
                    ['label' => 'Loại bài tập', 'class' => 'text-center'],
                    ['label' => 'Mở / Đóng bài', 'class' => 'text-center'],
                    ['label' => 'Làm bài / Lượt', 'class' => 'text-center'],
                    ['label' => 'Trạng thái', 'class' => 'text-center'],
                    ['label' => 'Hành động', 'class' => 'text-center'],
                ]">
                    @forelse ($distributions as $dist)
                        @php
                            $effectiveStatus = $dist->effectiveStatus();
                            $statusVariant = match ($effectiveStatus) {
                                \App\Models\AssignmentDistribution::STATUS_OPEN => 'success',
                                \App\Models\AssignmentDistribution::STATUS_NOT_OPEN => 'warning',
                                default => 'secondary',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-3 text-center">{{ $loop->iteration }}</td>
                            <td class="px-3 py-3">
                                <div class="font-bold text-slate-800">
                                    {{ $dist->lessonSession?->courseClass?->class_name ?? 'Không rõ lớp' }}
                                </div>
                                <div class="text-xs text-slate-500">
                                    @if ($dist->lessonSession)
                                        Buổi ngày: {{ \Carbon\Carbon::parse($dist->lessonSession->lesson_date)->format('d/m/Y') }}
                                    @else
                                        Chưa chỉ định buổi học
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-3 text-center">
                                <x-badge variant="info">{{ $dist->type?->name ?? 'Chưa phân loại' }}</x-badge>
                            </td>
                            <td class="px-3 py-3 text-center text-xs text-slate-600">
                                <div>Mở: {{ $dist->open_time ? $dist->open_time->format('H:i d/m/Y') : '---' }}</div>
                                <div class="text-red-600 font-medium">Đóng: {{ $dist->close_time ? $dist->close_time->format('H:i d/m/Y') : '---' }}</div>
                            </td>
                            <td class="px-3 py-3 text-center text-xs text-slate-700">
                                <div>{{ $dist->duration_minutes }} phút</div>
                                <div class="text-slate-500">
                                    {{ $dist->isUnlimitedAttempts() ? 'Không giới hạn' : $dist->max_attempts . ' lần' }}
                                </div>
                            </td>
                            <td class="px-3 py-3 text-center">
                                <x-badge :variant="$statusVariant">{{ $effectiveStatus }}</x-badge>
                            </td>
                            <td class="px-3 py-3 text-center">
                                @if ($dist->submissions_count === 0)
                                    <x-confirm-modal
                                        :action="route('teacher.assignments.destroy', $dist->id)"
                                        method="DELETE"
                                        title="Xác nhận hủy giao bài"
                                        message="Bạn có chắc chắn muốn hủy giao bài tập này?"
                                        confirm-text="Hủy giao"
                                        variant="danger"
                                    >
                                        <x-slot:trigger>
                                            <x-button variant="outline-danger" size="xs">Hủy giao</x-button>
                                        </x-slot:trigger>
                                    </x-confirm-modal>
                                @else
                                    <x-button type="button" variant="outline-danger" size="xs" disabled title="Đã có học viên nộp bài, không thể hủy giao">
                                        Hủy giao
                                    </x-button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">Đề thi này chưa được giao cho lớp học nào.</td>
                        </tr>
                    @endforelse
                </x-table>
            </x-card>
        </div>
    </div>
</div>
@endsection
