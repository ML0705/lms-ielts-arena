@extends('layouts.app')

@section('title', 'Học viên - Đơn xin nghỉ học')

@section('content')
<div
    class="space-y-6"
    x-data="{
        tab: 'draft',
        createOpen: false,
        editOpen: false,
        editAction: '',
        editSession: '',
        editReason: '',
        openEdit(id, sessionId, reason) {
            this.editAction = `/student/leave-requests/${id}/update`;
            this.editSession = sessionId;
            this.editReason = reason;
            this.editOpen = true;
        }
    }"
    x-on:keydown.escape.window="createOpen = false; editOpen = false"
>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-800">Quản lý đơn xin nghỉ học</h2>
            <p class="text-sm text-slate-500">Tạo, theo dõi trạng thái và quản lý lịch sử xin nghỉ học của bạn.</p>
        </div>
        <x-button type="button" variant="primary" @click="createOpen = true">
            + Thêm đơn mới
        </x-button>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-6 border-b border-slate-200">
        <button type="button" @click="tab = 'draft'"
            :class="tab === 'draft' ? 'border-b-2 border-[#7A0C0C] text-[#7A0C0C]' : 'text-slate-500 hover:text-slate-700'"
            class="pb-2.5 text-sm font-bold transition-colors">
            Đơn nháp ({{ $draftRequests->count() }})
        </button>
        <button type="button" @click="tab = 'pending'"
            :class="tab === 'pending' ? 'border-b-2 border-[#7A0C0C] text-[#7A0C0C]' : 'text-slate-500 hover:text-slate-700'"
            class="pb-2.5 text-sm font-bold transition-colors">
            Chờ xử lý ({{ $pendingRequests->count() }})
        </button>
        <button type="button" @click="tab = 'approved'"
            :class="tab === 'approved' ? 'border-b-2 border-[#7A0C0C] text-[#7A0C0C]' : 'text-slate-500 hover:text-slate-700'"
            class="pb-2.5 text-sm font-bold transition-colors">
            Đã chấp nhận ({{ $approvedRequests->count() }})
        </button>
        <button type="button" @click="tab = 'rejected'"
            :class="tab === 'rejected' ? 'border-b-2 border-[#7A0C0C] text-[#7A0C0C]' : 'text-slate-500 hover:text-slate-700'"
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
                    <td class="px-4 py-3 text-center">{{ $index + 1 }}</td>
                    <td class="px-4 py-3 text-center"><x-badge variant="secondary">{{ $req->lessonSession->courseClass->class_name }}</x-badge></td>
                    <td class="px-4 py-3 text-center">{{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 max-w-sm whitespace-normal">{{ $req->reason }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($req->attachment)
                            <x-button :href="asset('storage/' . $req->attachment)" target="_blank" variant="outline" size="xs">Xem</x-button>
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
                                @click="openEdit({{ $req->id }}, '{{ $req->lesson_session_id }}', @js($req->reason))"
                            >Sửa</x-button>

                            <form action="{{ route('student.leave_requests.submit', $req->id) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" variant="outline-success" size="xs">Gửi đơn</x-button>
                            </form>

                            <x-confirm-modal
                                :action="route('student.leave_requests.destroy', $req->id)"
                                method="DELETE"
                                title="Xác nhận xóa đơn nháp"
                                message="Bạn có chắc chắn muốn xóa đơn nháp này?"
                                confirm-text="Xóa"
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

    {{-- Tab: Chờ xử lý --}}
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
                    <td class="px-4 py-3 text-center">{{ $index + 1 }}</td>
                    <td class="px-4 py-3 text-center"><x-badge variant="secondary">{{ $req->lessonSession->courseClass->class_name }}</x-badge></td>
                    <td class="px-4 py-3 text-center">{{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 text-center text-xs">{{ $req->submitted_at ? $req->submitted_at->format('d/m/Y H:i') : $req->created_at->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3 max-w-sm whitespace-normal">{{ $req->reason }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($req->attachment)
                            <x-button :href="asset('storage/' . $req->attachment)" target="_blank" variant="outline" size="xs">Xem</x-button>
                        @else
                            <span class="text-xs text-slate-400">Trống</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        <div class="inline-flex items-center gap-2">
                            <form action="{{ route('student.leave_requests.withdraw', $req->id) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" variant="warning" size="xs">Thu hồi</x-button>
                            </form>

                            <x-confirm-modal
                                :action="route('student.leave_requests.destroy', $req->id)"
                                method="DELETE"
                                title="Xác nhận xóa đơn"
                                message="Bạn muốn xóa hoàn toàn đơn đang chờ duyệt này?"
                                confirm-text="Xóa"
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

    {{-- Tab: Đã chấp nhận --}}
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
                    <td class="px-4 py-3 text-center">{{ $index + 1 }}</td>
                    <td class="px-4 py-3 text-center">{{ $req->lessonSession->courseClass->class_name }}</td>
                    <td class="px-4 py-3 text-center">{{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 max-w-sm whitespace-normal">{{ $req->reason }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($req->attachment)
                            <x-button :href="asset('storage/' . $req->attachment)" target="_blank" variant="outline" size="xs">Xem</x-button>
                        @else
                            <span class="text-xs text-slate-400">Trống</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center text-xs font-bold text-emerald-700">{{ $req->approver->name ?? 'Hệ thống' }}</td>
                    <td class="px-4 py-3 text-center"><x-badge variant="success">Đã chấp thuận</x-badge></td>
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
            ['label' => 'Minh chứng', 'class' => 'text-center'],
            ['label' => 'Người từ chối', 'class' => 'text-center'],
            ['label' => 'Trạng thái', 'class' => 'text-center'],
        ]">
            @forelse($rejectedRequests as $index => $req)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 text-center">{{ $index + 1 }}</td>
                    <td class="px-4 py-3 text-center">{{ $req->lessonSession->courseClass->class_name }}</td>
                    <td class="px-4 py-3 text-center">{{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 max-w-sm whitespace-normal">{{ $req->reason }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($req->attachment)
                            <x-button :href="asset('storage/' . $req->attachment)" target="_blank" variant="outline" size="xs">Xem</x-button>
                        @else
                            <span class="text-xs text-slate-400">Trống</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center text-xs font-bold text-red-700">{{ $req->approver->name ?? 'Hệ thống' }}</td>
                    <td class="px-4 py-3 text-center"><x-badge variant="danger">Từ chối</x-badge></td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Không có dữ liệu đơn bị từ chối.</td></tr>
            @endforelse
        </x-table>
    </div>

    {{-- Modal: Tạo đơn mới --}}
    <div x-show="createOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50" style="display: none;">
        <div @click.outside="createOpen = false" class="w-full max-w-2xl bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden">
            <div class="bg-[#7A0C0C] text-white px-6 py-4 flex items-center justify-between">
                <h3 class="text-base font-bold">Tạo đơn xin nghỉ học</h3>
                <button type="button" @click="createOpen = false" class="text-white/80 hover:text-white">✕</button>
            </div>
            <form action="{{ route('student.leave_requests.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="p-6 space-y-4">
                    <x-form-input name="lesson_session_id" type="select" label="Chọn lớp học & Buổi cần xin nghỉ" :required="true">
                        <option value="" disabled selected>-- Chọn lớp học và ngày nghỉ cụ thể --</option>
                        @foreach($lessonSessions as $session)
                            <option value="{{ $session->id }}">
                                Lớp: {{ $session->courseClass->class_name }} — (Ngày: {{ \Carbon\Carbon::parse($session->lesson_date)->format('d/m/Y') }})
                            </option>
                        @endforeach
                    </x-form-input>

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
                        help="Hệ thống nhận định dạng: PDF, JPG, PNG (Tối đa 2MB)."
                    />
                </div>
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                    <x-button type="button" variant="outline" @click="createOpen = false">Hủy bỏ</x-button>
                    <x-button type="submit" name="action" value="save_draft" variant="secondary">Lưu bản nháp</x-button>
                    <x-button type="submit" name="action" value="submit_now" variant="primary">Gửi phê duyệt</x-button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Sửa đơn nháp --}}
    <div x-show="editOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50" style="display: none;">
        <div @click.outside="editOpen = false" class="w-full max-w-2xl bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden">
            <div class="bg-amber-400 text-slate-900 px-6 py-4 flex items-center justify-between">
                <h3 class="text-base font-bold">Cập nhật đơn xin nghỉ (Bản nháp)</h3>
                <button type="button" @click="editOpen = false" class="text-slate-700 hover:text-slate-900">✕</button>
            </div>
            <form :action="editAction" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Lớp học &amp; Buổi học áp dụng <span class="text-red-600">*</span>
                        </label>
                        <select name="lesson_session_id" x-model="editSession" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#990000] focus:ring-[#990000]">
                            @foreach($lessonSessions as $session)
                                <option value="{{ $session->id }}">
                                    Lớp: {{ $session->courseClass->class_name }} — (Ngày: {{ \Carbon\Carbon::parse($session->lesson_date)->format('d/m/Y') }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Lý do xin nghỉ học <span class="text-red-600">*</span>
                        </label>
                        <textarea name="reason" x-model="editReason" rows="4" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#990000] focus:ring-[#990000]"></textarea>
                    </div>

                    <x-form-input
                        name="attachment"
                        type="file"
                        label="Thay tệp đính kèm mới (Để trống nếu giữ nguyên tệp cũ)"
                        accept=".pdf,.jpg,.jpeg,.png"
                    />
                </div>
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                    <x-button type="button" variant="outline" @click="editOpen = false">Hủy</x-button>
                    <x-button type="submit" variant="warning">Cập nhật thay đổi</x-button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
