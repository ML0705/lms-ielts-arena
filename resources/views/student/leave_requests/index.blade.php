@extends('layouts.app')

@section('title', 'Học viên - Đơn xin nghỉ học')

@section('content')
@php
    $reopenCreate = $errors->any() && old('_form_mode') === 'create';
    $reopenEdit = $errors->any() && old('_form_mode') === 'edit';
    $requestedTab = session('tab', request()->query('tab', 'draft'));
    $initialTab = in_array($requestedTab, ['draft', 'pending', 'approved', 'rejected'], true) ? $requestedTab : 'draft';
@endphp

<div
    class="space-y-6"
    x-data="{
        tab: @js($initialTab),
        classOptions: @js($classOptions),
        isAccountLocked: @js($isAccountLocked),
        createOpen: @js($reopenCreate),
        createClassId: @js((string) old('course_class_id', '')),
        createSessionId: @js((string) old('lesson_session_id', '')),
        editOpen: @js($reopenEdit),
        editAction: @js(old('_edit_action', '')),
        editClassId: @js((string) old('course_class_id', '')),
        editSessionId: @js((string) old('lesson_session_id', '')),
        editReason: @js((string) old('reason', '')),
        editAttachmentUrl: @js((string) old('_edit_attachment_url', '')),
        editAttachmentIsPdf: @js(old('_edit_attachment_is_pdf') === '1'),
        findClass(id) {
            return this.classOptions.find(c => String(c.id) === String(id)) || null;
        },
        openEdit(d) {
            this.editAction = `/student/leave-requests/${d.id}/update`;
            this.editClassId = String(d.classId || '');
            this.editReason = d.reason || '';
            this.editAttachmentUrl = d.attachmentUrl || '';
            this.editAttachmentIsPdf = d.attachmentIsPdf === '1';
            this.editOpen = true;
            this.$nextTick(() => {
                this.editSessionId = String(d.sessionId || '');
            });
        }
    }"
    x-on:keydown.escape.window="createOpen = false; editOpen = false"
>
    @if ($isAccountLocked)
        <div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900">
            Tài khoản của bạn đang bị khóa. Bạn không thể tạo hoặc gửi đơn xin nghỉ học.
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-800">Quản lý đơn xin nghỉ học</h2>
            <p class="text-sm text-slate-500">Tạo, theo dõi trạng thái và quản lý lịch sử xin nghỉ học của bạn.</p>
        </div>
        <x-button type="button" variant="primary" @click="createOpen = true">
            + Thêm mới
        </x-button>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-6 border-b border-slate-200">
        <button type="button" @click="tab = 'draft'"
            :class="tab === 'draft' ? 'border-b-2 border-[#A00D25] text-[#A00D25]' : 'text-slate-500 hover:text-slate-700'"
            class="pb-2.5 text-sm font-bold transition-colors">
            Đơn nháp ({{ $draftRequests->count() }})
        </button>
        <button type="button" @click="tab = 'pending'"
            :class="tab === 'pending' ? 'border-b-2 border-[#A00D25] text-[#A00D25]' : 'text-slate-500 hover:text-slate-700'"
            class="pb-2.5 text-sm font-bold transition-colors">
            Chờ duyệt ({{ $pendingRequests->count() }})
        </button>
        <button type="button" @click="tab = 'approved'"
            :class="tab === 'approved' ? 'border-b-2 border-[#A00D25] text-[#A00D25]' : 'text-slate-500 hover:text-slate-700'"
            class="pb-2.5 text-sm font-bold transition-colors">
            Đã duyệt ({{ $approvedRequests->count() }})
        </button>
        <button type="button" @click="tab = 'rejected'"
            :class="tab === 'rejected' ? 'border-b-2 border-[#A00D25] text-[#A00D25]' : 'text-slate-500 hover:text-slate-700'"
            class="pb-2.5 text-sm font-bold transition-colors">
            Đã từ chối ({{ $rejectedRequests->count() }})
        </button>
    </div>

    {{-- Tab: Đơn nháp --}}
    <div x-show="tab === 'draft'">
        <x-table :headers="[
            ['label' => 'STT', 'class' => 'text-center w-16'],
            ['label' => 'Lớp học', 'class' => 'text-center'],
            ['label' => 'Buổi học', 'class' => 'text-center'],
            ['label' => 'Lý do', 'class' => 'text-left'],
            ['label' => 'Minh chứng', 'class' => 'text-center'],
            ['label' => 'Hành động', 'class' => 'text-center'],
        ]">
            @forelse($draftRequests as $index => $req)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 text-center">{{ $loop->iteration }}</td>
                    <td class="px-4 py-3 text-center"><x-badge variant="secondary">{{ $req->lessonSession->courseClass->class_name }}</x-badge></td>
                    <td class="px-4 py-3 text-center">{{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 max-w-sm whitespace-normal">{{ $req->reason }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($req->attachment)
                            @php
                                $evidenceUrl = route('student.leave_requests.attachment', $req->id);
                                $evidenceIsPdf = strtolower(pathinfo($req->attachment, PATHINFO_EXTENSION)) === 'pdf';
                            @endphp
                            <x-button
                                type="button"
                                variant="outline"
                                size="xs"
                                data-title="File minh chứng đơn xin nghỉ"
                                data-subtitle="{{ $req->lessonSession->courseClass->class_name }} • Buổi {{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}"
                                data-url="{{ $evidenceUrl }}"
                                data-download-url="{{ $evidenceUrl }}?download=1"
                                data-is-pdf="{{ $evidenceIsPdf ? '1' : '0' }}"
                                @click="$dispatch('open-evidence-modal', {
                                    title: $el.dataset.title,
                                    subtitle: $el.dataset.subtitle,
                                    url: $el.dataset.url,
                                    downloadUrl: $el.dataset.downloadUrl,
                                    isPdf: $el.dataset.isPdf === '1'
                                })"
                            >Xem</x-button>
                        @else
                            <span class="text-xs text-slate-400">Trống</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        <div class="inline-flex items-center gap-2">
                            <x-button
                                type="button"
                                variant="outline-warning"
                                size="xs"
                                data-id="{{ $req->id }}"
                                data-class-id="{{ $req->lessonSession->course_class_id }}"
                                data-session-id="{{ $req->lesson_session_id }}"
                                data-reason="{{ $req->reason }}"
                                data-attachment-url="{{ $req->attachment ? route('student.leave_requests.attachment', $req->id) : '' }}"
                                data-attachment-is-pdf="{{ $req->attachment && strtolower(pathinfo($req->attachment, PATHINFO_EXTENSION)) === 'pdf' ? '1' : '0' }}"
                                @click="openEdit($el.dataset)"
                            >Chỉnh sửa</x-button>

                            <form action="{{ route('student.leave_requests.submit', $req->id) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" variant="outline-success" size="xs">Gửi đơn</x-button>
                            </form>

                            <x-confirm-modal
                                :action="route('student.leave_requests.destroy', $req->id)"
                                method="DELETE"
                                title="Xác nhận xóa đơn"
                                message="Bạn có chắc chắn muốn xóa đơn xin nghỉ học này?"
                                confirm-text="Đồng ý"
                                cancel-text="Hủy"
                                variant="danger"
                            >
                                <x-slot:trigger>
                                    <x-button variant="outline-danger" size="xs">Xóa</x-button>
                                </x-slot:trigger>
                            </x-confirm-modal>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Không có đơn nháp nào.</td></tr>
            @endforelse
        </x-table>
    </div>

    {{-- Tab: Chờ duyệt --}}
    <div x-show="tab === 'pending'" style="display: none;">
        <x-table :headers="[
            ['label' => 'STT', 'class' => 'text-center w-16'],
            ['label' => 'Lớp học', 'class' => 'text-center'],
            ['label' => 'Buổi xin nghỉ', 'class' => 'text-center'],
            ['label' => 'Ngày gửi đơn', 'class' => 'text-center'],
            ['label' => 'Lý do', 'class' => 'text-left'],
            ['label' => 'Minh chứng', 'class' => 'text-center'],
            ['label' => 'Hành động', 'class' => 'text-center'],
        ]">
            @forelse($pendingRequests as $index => $req)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 text-center">{{ $loop->iteration }}</td>
                    <td class="px-4 py-3 text-center"><x-badge variant="secondary">{{ $req->lessonSession->courseClass->class_name }}</x-badge></td>
                    <td class="px-4 py-3 text-center">{{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 text-center text-xs">{{ $req->submitted_at ? $req->submitted_at->format('d/m/Y H:i') : $req->created_at->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3 max-w-sm whitespace-normal">{{ $req->reason }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($req->attachment)
                            @php
                                $evidenceUrl = route('student.leave_requests.attachment', $req->id);
                                $evidenceIsPdf = strtolower(pathinfo($req->attachment, PATHINFO_EXTENSION)) === 'pdf';
                            @endphp
                            <x-button
                                type="button"
                                variant="outline"
                                size="xs"
                                data-title="File minh chứng đơn xin nghỉ"
                                data-subtitle="{{ $req->lessonSession->courseClass->class_name }} • Buổi {{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}"
                                data-url="{{ $evidenceUrl }}"
                                data-download-url="{{ $evidenceUrl }}?download=1"
                                data-is-pdf="{{ $evidenceIsPdf ? '1' : '0' }}"
                                @click="$dispatch('open-evidence-modal', {
                                    title: $el.dataset.title,
                                    subtitle: $el.dataset.subtitle,
                                    url: $el.dataset.url,
                                    downloadUrl: $el.dataset.downloadUrl,
                                    isPdf: $el.dataset.isPdf === '1'
                                })"
                            >Xem</x-button>
                        @else
                            <span class="text-xs text-slate-400">Trống</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        <div class="inline-flex items-center gap-2">
                            <x-confirm-modal
                                :action="route('student.leave_requests.withdraw', $req->id)"
                                method="PATCH"
                                title="Xác nhận thu hồi đơn"
                                message="Bạn có chắc chắn muốn thu hồi đơn xin nghỉ học này về trạng thái Nháp?"
                                confirm-text="Đồng ý"
                                cancel-text="Hủy"
                                variant="warning"
                            >
                                <x-slot:trigger>
                                    <x-button variant="warning" size="xs">Thu hồi</x-button>
                                </x-slot:trigger>
                            </x-confirm-modal>

                            <x-confirm-modal
                                :action="route('student.leave_requests.destroy', $req->id)"
                                method="DELETE"
                                title="Xác nhận xóa đơn"
                                message="Bạn có chắc chắn muốn xóa hoàn toàn đơn đang chờ duyệt này?"
                                confirm-text="Đồng ý"
                                cancel-text="Hủy"
                                variant="danger"
                            >
                                <x-slot:trigger>
                                    <x-button variant="danger" size="xs">Xóa</x-button>
                                </x-slot:trigger>
                            </x-confirm-modal>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Không có đơn nào đang chờ duyệt.</td></tr>
            @endforelse
        </x-table>
    </div>

    {{-- Tab: Đã duyệt --}}
    <div x-show="tab === 'approved'" style="display: none;">
        <x-table :headers="[
            ['label' => 'STT', 'class' => 'text-center w-16'],
            ['label' => 'Lớp học', 'class' => 'text-center'],
            ['label' => 'Buổi xin nghỉ', 'class' => 'text-center'],
            ['label' => 'Lý do', 'class' => 'text-left'],
            ['label' => 'Minh chứng', 'class' => 'text-center'],
            ['label' => 'Người duyệt', 'class' => 'text-center'],
            ['label' => 'Trạng thái', 'class' => 'text-center'],
        ]">
            @forelse($approvedRequests as $index => $req)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 text-center">{{ $loop->iteration }}</td>
                    <td class="px-4 py-3 text-center">{{ $req->lessonSession->courseClass->class_name }}</td>
                    <td class="px-4 py-3 text-center">{{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 max-w-sm whitespace-normal">{{ $req->reason }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($req->attachment)
                            @php
                                $evidenceUrl = route('student.leave_requests.attachment', $req->id);
                                $evidenceIsPdf = strtolower(pathinfo($req->attachment, PATHINFO_EXTENSION)) === 'pdf';
                            @endphp
                            <x-button
                                type="button"
                                variant="outline"
                                size="xs"
                                data-title="File minh chứng đơn xin nghỉ"
                                data-subtitle="{{ $req->lessonSession->courseClass->class_name }} • Buổi {{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}"
                                data-url="{{ $evidenceUrl }}"
                                data-download-url="{{ $evidenceUrl }}?download=1"
                                data-is-pdf="{{ $evidenceIsPdf ? '1' : '0' }}"
                                @click="$dispatch('open-evidence-modal', {
                                    title: $el.dataset.title,
                                    subtitle: $el.dataset.subtitle,
                                    url: $el.dataset.url,
                                    downloadUrl: $el.dataset.downloadUrl,
                                    isPdf: $el.dataset.isPdf === '1'
                                })"
                            >Xem</x-button>
                        @else
                            <span class="text-xs text-slate-400">Trống</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center text-xs font-bold text-emerald-700">{{ $req->approver->name ?? 'Hệ thống' }}</td>
                    <td class="px-4 py-3 text-center"><x-badge status="Đã duyệt" /></td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Chưa có đơn nào được duyệt.</td></tr>
            @endforelse
        </x-table>
    </div>

    {{-- Tab: Đã từ chối --}}
    <div x-show="tab === 'rejected'" style="display: none;">
        <x-table :headers="[
            ['label' => 'STT', 'class' => 'text-center w-16'],
            ['label' => 'Lớp học', 'class' => 'text-center'],
            ['label' => 'Buổi xin nghỉ', 'class' => 'text-center'],
            ['label' => 'Lý do nghỉ', 'class' => 'text-left'],
            ['label' => 'Ghi chú từ chối', 'class' => 'text-left'],
            ['label' => 'Minh chứng', 'class' => 'text-center'],
            ['label' => 'Người từ chối', 'class' => 'text-center'],
            ['label' => 'Trạng thái', 'class' => 'text-center'],
        ]">
            @forelse($rejectedRequests as $index => $req)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 text-center">{{ $loop->iteration }}</td>
                    <td class="px-4 py-3 text-center">{{ $req->lessonSession->courseClass->class_name }}</td>
                    <td class="px-4 py-3 text-center">{{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 max-w-sm whitespace-normal">{{ $req->reason }}</td>
                    <td class="px-4 py-3 max-w-sm whitespace-normal">
                        @if(!empty($rejectReasons[$req->id]))
                            <span class="text-xs font-medium text-red-700">{{ $rejectReasons[$req->id] }}</span>
                        @else
                            <span class="text-xs text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        @if($req->attachment)
                            @php
                                $evidenceUrl = route('student.leave_requests.attachment', $req->id);
                                $evidenceIsPdf = strtolower(pathinfo($req->attachment, PATHINFO_EXTENSION)) === 'pdf';
                            @endphp
                            <x-button
                                type="button"
                                variant="outline"
                                size="xs"
                                data-title="File minh chứng đơn xin nghỉ"
                                data-subtitle="{{ $req->lessonSession->courseClass->class_name }} • Buổi {{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}"
                                data-url="{{ $evidenceUrl }}"
                                data-download-url="{{ $evidenceUrl }}?download=1"
                                data-is-pdf="{{ $evidenceIsPdf ? '1' : '0' }}"
                                @click="$dispatch('open-evidence-modal', {
                                    title: $el.dataset.title,
                                    subtitle: $el.dataset.subtitle,
                                    url: $el.dataset.url,
                                    downloadUrl: $el.dataset.downloadUrl,
                                    isPdf: $el.dataset.isPdf === '1'
                                })"
                            >Xem</x-button>
                        @else
                            <span class="text-xs text-slate-400">Trống</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center text-xs font-bold text-red-700">{{ $req->approver->name ?? 'Hệ thống' }}</td>
                    <td class="px-4 py-3 text-center"><x-badge status="Từ chối" /></td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">Không có dữ liệu đơn bị từ chối.</td></tr>
            @endforelse
        </x-table>
    </div>

    {{-- Modal: Tạo đơn mới --}}
    <div x-show="createOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50" style="display: none;">
        <div @click.outside="createOpen = false" class="w-full max-w-2xl bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden">
            <div class="bg-[#A00D25] text-white px-6 py-4 flex items-center justify-between">
                <h3 class="text-base font-bold">Tạo đơn xin nghỉ học</h3>
                <button type="button" @click="createOpen = false" class="text-white/80 hover:text-white">✕</button>
            </div>
            <form action="{{ route('student.leave_requests.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_form_mode" value="create">
                <div class="p-6 space-y-4">
                    <div>
                        <label for="create_course_class_id" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Lớp học <span class="text-red-600">*</span>
                        </label>
                        <select
                            id="create_course_class_id"
                            name="course_class_id"
                            x-model="createClassId"
                            @change="createSessionId = ''"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#C8102E] focus:ring-[#C8102E]"
                        >
                            <option value="">-- Chọn lớp học --</option>
                            <template x-for="cls in classOptions" :key="cls.id">
                                <option :value="cls.id" x-text="cls.class_name + (cls.member_status ? ' (' + cls.member_status + ')' : '')"></option>
                            </template>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Khóa học</label>
                            <input
                                type="text"
                                readonly
                                :value="findClass(createClassId)?.course_name || '— Chọn lớp học để hiển thị —'"
                                class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-700"
                            >
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Họ tên học viên</label>
                            <input
                                type="text"
                                readonly
                                value="{{ Auth::user()->name }}"
                                class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-700"
                            >
                        </div>
                    </div>

                    <template x-if="findClass(createClassId)?.blocked_message">
                        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"
                             x-text="findClass(createClassId).blocked_message"></div>
                    </template>

                    <div>
                        <label for="create_lesson_session_id" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Buổi học cần xin nghỉ <span class="text-red-600">*</span>
                        </label>
                        <select
                            id="create_lesson_session_id"
                            name="lesson_session_id"
                            x-model="createSessionId"
                            :disabled="!findClass(createClassId) || !findClass(createClassId).can_submit"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#C8102E] focus:ring-[#C8102E] disabled:bg-slate-100 disabled:text-slate-400"
                        >
                            <option value="">-- Chọn buổi học --</option>
                            <template x-for="s in (findClass(createClassId)?.sessions || [])" :key="s.id">
                                <option :value="s.id" x-text="s.label"></option>
                            </template>
                        </select>
                        @error('lesson_session_id')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-form-input
                        name="reason"
                        type="textarea"
                        label="Lý do xin nghỉ học"
                        rows="4"
                        placeholder="Ghi rõ lý do vắng mặt (Ví dụ: Trùng lịch thi quân sự, bị ốm nằm viện kèm minh chứng...)"
                        :required="true"
                    />

                    <x-form-input
                        name="attachment"
                        type="file"
                        label="Tệp đính kèm / Minh chứng chứng thực (Nếu có)"
                        accept=".pdf,.jpg,.jpeg,.png"
                        help="Định dạng hỗ trợ: PDF, JPG, JPEG, PNG (tối đa 2MB)."
                    />
                </div>
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                    <x-button type="button" variant="outline" @click="createOpen = false">Hủy bỏ</x-button>
                    <x-button
                        type="submit"
                        name="action"
                        value="save_draft"
                        variant="secondary"
                        x-bind:disabled="isAccountLocked || !findClass(createClassId) || !findClass(createClassId).can_submit"
                    >Lưu đơn</x-button>
                    <x-button
                        type="submit"
                        name="action"
                        value="submit_now"
                        variant="primary"
                        x-bind:disabled="isAccountLocked || !findClass(createClassId) || !findClass(createClassId).can_submit"
                    >Gửi phê duyệt</x-button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Sửa đơn nháp --}}
    <div x-show="editOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50" style="display: none;">
        <div @click.outside="editOpen = false" class="w-full max-w-2xl bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden">
            <div class="bg-amber-400 text-slate-900 px-6 py-4 flex items-center justify-between">
                <h3 class="text-base font-bold">Chỉnh sửa đơn xin nghỉ học (Bản nháp)</h3>
                <button type="button" @click="editOpen = false" class="text-slate-700 hover:text-slate-900">✕</button>
            </div>
            <form :action="editAction" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" name="_form_mode" value="edit">
                <input type="hidden" name="_edit_action" :value="editAction">
                <input type="hidden" name="_edit_attachment_url" :value="editAttachmentUrl">
                <input type="hidden" name="_edit_attachment_is_pdf" :value="editAttachmentIsPdf ? '1' : '0'">
                <input type="hidden" name="course_class_id" :value="editClassId">
                <div class="p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Lớp học</label>
                            <input
                                type="text"
                                readonly
                                :value="findClass(editClassId)?.class_name || ''"
                                class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-700"
                            >
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Khóa học</label>
                            <input
                                type="text"
                                readonly
                                :value="findClass(editClassId)?.course_name || ''"
                                class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-700"
                            >
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Họ tên học viên</label>
                            <input
                                type="text"
                                readonly
                                value="{{ Auth::user()->name }}"
                                class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-700"
                            >
                        </div>
                    </div>

                    <template x-if="findClass(editClassId)?.blocked_message">
                        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"
                             x-text="findClass(editClassId).blocked_message"></div>
                    </template>

                    <div>
                        <label for="edit_lesson_session_id" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Buổi học áp dụng <span class="text-red-600">*</span>
                        </label>
                        <select
                            id="edit_lesson_session_id"
                            name="lesson_session_id"
                            x-model="editSessionId"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#C8102E] focus:ring-[#C8102E]"
                        >
                            <template x-for="s in (findClass(editClassId)?.sessions || [])" :key="s.id">
                                <option :value="s.id" :selected="String(s.id) === String(editSessionId)" x-text="s.label"></option>
                            </template>
                        </select>
                        @error('lesson_session_id')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="edit_reason" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Lý do xin nghỉ học <span class="text-red-600">*</span>
                        </label>
                        <textarea id="edit_reason" name="reason" x-model="editReason" rows="4" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#C8102E] focus:ring-[#C8102E]"></textarea>
                        @error('reason')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <template x-if="editAttachmentUrl">
                            <div class="text-xs text-slate-600 flex items-center gap-2">
                                <span>Minh chứng hiện tại:</span>
                                <x-button
                                    type="button"
                                    variant="outline"
                                    size="xs"
                                    @click="$dispatch('open-evidence-modal', {
                                        title: 'File minh chứng đơn xin nghỉ',
                                        subtitle: findClass(editClassId)?.class_name || '',
                                        url: editAttachmentUrl,
                                        downloadUrl: editAttachmentUrl + '?download=1',
                                        isPdf: editAttachmentIsPdf
                                    })"
                                >Xem</x-button>
                            </div>
                        </template>
                        <x-form-input
                            name="attachment"
                            type="file"
                            label="Thay tệp đính kèm mới (Để trống nếu giữ nguyên tệp cũ)"
                            accept=".pdf,.jpg,.jpeg,.png"
                            help="Định dạng hỗ trợ: PDF, JPG, JPEG, PNG (tối đa 2MB)."
                        />
                    </div>
                </div>
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                    <x-button type="button" variant="outline" @click="editOpen = false">Hủy</x-button>
                    <x-button
                        type="submit"
                        variant="warning"
                        x-bind:disabled="isAccountLocked || !findClass(editClassId) || !findClass(editClassId).can_submit"
                    >Lưu cập nhật</x-button>
                </div>
            </form>
        </div>
    </div>

    <x-evidence-modal title="File minh chứng đơn xin nghỉ" />
</div>
@endsection
