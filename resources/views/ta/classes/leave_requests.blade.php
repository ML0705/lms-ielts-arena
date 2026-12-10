@extends('layouts.app')

@section('title', 'Quản lý đơn xin nghỉ học - TA')

@section('content')
@php
    $requestedTab = session('tab', request()->query('tab', 'pending'));
    $initialTab = in_array($requestedTab, ['pending', 'approved', 'rejected'], true) ? $requestedTab : 'pending';
@endphp
<div
    class="space-y-6"
    x-data="{
        tab: @js($initialTab),
        rejectOpen: @js($errors->has('reject_reason') && old('_form_mode') === 'reject'),
        rejectAction: @js(old('_reject_action', '')),
        rejectStudent: @js(old('_reject_student', '')),
        rejectReason: @js(old('reject_reason', '')),
        openRejectModal(action, student) {
            this.rejectAction = action;
            this.rejectStudent = student;
            this.rejectReason = '';
            this.rejectOpen = true;
            this.$nextTick(() => this.$refs.rejectReasonInput?.focus());
        }
    }"
>
    <div>
        <x-button :href="route('ta.dashboard')" variant="outline" size="sm">
            ← Quay lại bảng điều khiển
        </x-button>
    </div>

    <x-card class="border-t-4 border-t-amber-500">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <x-badge variant="warning" class="mb-2">Phân hệ xét duyệt đơn</x-badge>
                <h2 class="text-lg font-bold text-slate-800">Danh sách đơn xin nghỉ học - {{ $class->class_name }}</h2>
                <p class="text-sm text-slate-500">Người phụ trách: <strong class="text-slate-700">{{ Auth::user()->name }} (TA)</strong></p>
            </div>
            <div class="text-right">
                <div class="text-xs font-semibold uppercase text-slate-500">Đơn chờ duyệt</div>
                <div class="text-2xl font-bold text-amber-600">{{ $pendingRequests->count() }} Đơn</div>
            </div>
        </div>
    </x-card>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-6 border-b border-slate-200">
        <button type="button" @click="tab = 'pending'"
            :class="tab === 'pending' ? 'border-b-2 border-amber-500 text-slate-900' : 'text-slate-500 hover:text-slate-700'"
            class="pb-2.5 text-sm font-bold transition-colors">
            Chờ duyệt ({{ $pendingRequests->count() }})
        </button>
        <button type="button" @click="tab = 'approved'"
            :class="tab === 'approved' ? 'border-b-2 border-amber-500 text-slate-900' : 'text-slate-500 hover:text-slate-700'"
            class="pb-2.5 text-sm font-bold transition-colors">
            Đã duyệt ({{ $approvedRequests->count() }})
        </button>
        <button type="button" @click="tab = 'rejected'"
            :class="tab === 'rejected' ? 'border-b-2 border-amber-500 text-slate-900' : 'text-slate-500 hover:text-slate-700'"
            class="pb-2.5 text-sm font-bold transition-colors">
            Đã từ chối ({{ $rejectedRequests->count() }})
        </button>
    </div>

    {{-- Tab: Chờ duyệt --}}
    <div x-show="tab === 'pending'">
        <x-table :headers="[
            ['label' => 'Mã SV', 'class' => 'text-center w-20'],
            ['label' => 'Họ tên', 'class' => 'text-left'],
            ['label' => 'Lớp', 'class' => 'text-center'],
            ['label' => 'Buổi xin nghỉ', 'class' => 'text-center'],
            ['label' => 'Ngày gửi đơn', 'class' => 'text-center'],
            ['label' => 'Lý do', 'class' => 'text-left'],
            ['label' => 'File đính kèm', 'class' => 'text-center'],
            ['label' => 'Hành động', 'class' => 'text-center'],
        ]">
            @forelse($pendingRequests as $req)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 text-center font-semibold text-slate-700">{{ $req->student->id }}</td>
                    <td class="px-4 py-3">
                        <div class="font-bold text-slate-800">{{ $req->student->name }}</div>
                        <div class="text-xs text-slate-500">{{ $req->student->email }}</div>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <x-badge variant="secondary">{{ $req->lessonSession->courseClass->class_name }}</x-badge>
                    </td>
                    <td class="px-4 py-3 text-center">{{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 text-center text-xs text-slate-500">
                        {{ $req->submitted_at ? $req->submitted_at->format('d/m/Y H:i') : $req->created_at->format('d/m/Y H:i') }}
                    </td>
                    <td class="px-4 py-3 max-w-sm whitespace-normal">
                        <div>{{ $req->reason }}</div>
                        @if(!empty($rejectReasons[$req->id]))
                            <div class="mt-1.5 rounded bg-red-50 px-2.5 py-1.5 text-xs text-red-700 border border-red-200">
                                <span class="font-semibold">Ghi chú từ chối:</span> {{ $rejectReasons[$req->id] }}
                            </div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        @if($req->attachment)
                            @php
                                $evidenceUrl = route('ta.classes.leave_requests.attachment', [$class->id, $req->id]);
                                $evidenceIsPdf = strtolower(pathinfo($req->attachment, PATHINFO_EXTENSION)) === 'pdf';
                            @endphp
                            <x-button
                                type="button"
                                variant="outline"
                                size="xs"
                                data-title="File minh chứng đơn xin nghỉ"
                                data-subtitle="{{ $req->student->name }} • Buổi {{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}"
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
                            <span class="text-xs text-slate-400">Không có</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        <div class="flex items-center justify-center gap-2">
                            <form action="{{ route('ta.leave_requests.update', $req->id) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="status" value="approved">
                                <x-button type="submit" variant="success" size="xs">Duyệt đơn</x-button>
                            </form>
                            <x-button
                                variant="danger"
                                size="xs"
                                data-action="{{ route('ta.leave_requests.update', $req->id) }}"
                                data-student="{{ $req->student->name }}"
                                @click="openRejectModal($el.dataset.action, $el.dataset.student)"
                            >Từ chối</x-button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-4 py-8 text-center text-slate-500">Không có đơn nào cần xử lý.</td>
                </tr>
            @endforelse
        </x-table>
    </div>

    {{-- Tab: Đã duyệt --}}
    <div x-show="tab === 'approved'" style="display: none;">
        <x-table :headers="[
            ['label' => 'Mã SV', 'class' => 'text-center w-20'],
            ['label' => 'Họ tên', 'class' => 'text-left'],
            ['label' => 'Lớp', 'class' => 'text-center'],
            ['label' => 'Buổi xin nghỉ', 'class' => 'text-center'],
            ['label' => 'Ngày gửi đơn', 'class' => 'text-center'],
            ['label' => 'Lý do', 'class' => 'text-left'],
            ['label' => 'File đính kèm', 'class' => 'text-center'],
            ['label' => 'Hành động', 'class' => 'text-center'],
        ]">
            @forelse($approvedRequests as $req)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 text-center font-semibold text-slate-700">{{ $req->student->id }}</td>
                    <td class="px-4 py-3 font-bold text-slate-800">{{ $req->student->name }}</td>
                    <td class="px-4 py-3 text-center">{{ $req->lessonSession->courseClass->class_name }}</td>
                    <td class="px-4 py-3 text-center">{{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 text-center text-xs text-slate-500">
                        {{ $req->submitted_at ? $req->submitted_at->format('d/m/Y H:i') : $req->created_at->format('d/m/Y H:i') }}
                    </td>
                    <td class="px-4 py-3 max-w-sm whitespace-normal">
                        <div>{{ $req->reason }}</div>
                        @if(!empty($rejectReasons[$req->id]))
                            <div class="mt-1.5 rounded bg-red-50 px-2.5 py-1.5 text-xs text-red-700 border border-red-200">
                                <span class="font-semibold">Ghi chú từ chối:</span> {{ $rejectReasons[$req->id] }}
                            </div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        @if($req->attachment)
                            @php
                                $evidenceUrl = route('ta.classes.leave_requests.attachment', [$class->id, $req->id]);
                                $evidenceIsPdf = strtolower(pathinfo($req->attachment, PATHINFO_EXTENSION)) === 'pdf';
                            @endphp
                            <x-button
                                type="button"
                                variant="outline"
                                size="xs"
                                data-title="File minh chứng đơn xin nghỉ"
                                data-subtitle="{{ $req->student->name }} • Buổi {{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}"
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
                            <span class="text-xs text-slate-400">Không có</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        <div class="inline-flex items-center gap-2">
                            <x-badge status="Đã duyệt" />
                            <x-button
                                variant="outline-warning"
                                size="xs"
                                data-action="{{ route('ta.leave_requests.revert', $req->id) }}"
                                data-student="{{ $req->student->name }}"
                                @click="$dispatch('open-confirm-modal', {
                                    name: 'revert-leave',
                                    action: $el.dataset.action,
                                    method: 'PATCH',
                                    title: 'Xác nhận hoàn tác đơn',
                                    message: 'Bạn có chắc muốn hoàn tác đơn của học viên ' + $el.dataset.student + ' về trạng thái Chờ duyệt? Trạng thái điểm danh của buổi học sẽ trở về chưa chọn.',
                                    confirmText: 'Đồng ý'
                                })"
                            >Hoàn tác</x-button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-4 py-8 text-center text-slate-500">Chưa có dữ liệu đơn đã duyệt.</td>
                </tr>
            @endforelse
        </x-table>
    </div>

    {{-- Tab: Đã từ chối --}}
    <div x-show="tab === 'rejected'" style="display: none;">
        <x-table :headers="[
            ['label' => 'Mã SV', 'class' => 'text-center w-20'],
            ['label' => 'Họ tên', 'class' => 'text-left'],
            ['label' => 'Lớp', 'class' => 'text-center'],
            ['label' => 'Buổi xin nghỉ', 'class' => 'text-center'],
            ['label' => 'Ngày gửi đơn', 'class' => 'text-center'],
            ['label' => 'Lý do', 'class' => 'text-left'],
            ['label' => 'File đính kèm', 'class' => 'text-center'],
            ['label' => 'Hành động', 'class' => 'text-center'],
        ]">
            @forelse($rejectedRequests as $req)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 text-center font-semibold text-slate-700">{{ $req->student->id }}</td>
                    <td class="px-4 py-3 font-bold text-slate-800">{{ $req->student->name }}</td>
                    <td class="px-4 py-3 text-center">{{ $req->lessonSession->courseClass->class_name }}</td>
                    <td class="px-4 py-3 text-center">{{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 text-center text-xs text-slate-500">
                        {{ $req->submitted_at ? $req->submitted_at->format('d/m/Y H:i') : $req->created_at->format('d/m/Y H:i') }}
                    </td>
                    <td class="px-4 py-3 max-w-sm whitespace-normal">
                        <div>{{ $req->reason }}</div>
                        @if(!empty($rejectReasons[$req->id]))
                            <div class="mt-1.5 rounded bg-red-50 px-2.5 py-1.5 text-xs text-red-700 border border-red-200">
                                <span class="font-semibold">Ghi chú từ chối:</span> {{ $rejectReasons[$req->id] }}
                            </div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        @if($req->attachment)
                            @php
                                $evidenceUrl = route('ta.classes.leave_requests.attachment', [$class->id, $req->id]);
                                $evidenceIsPdf = strtolower(pathinfo($req->attachment, PATHINFO_EXTENSION)) === 'pdf';
                            @endphp
                            <x-button
                                type="button"
                                variant="outline"
                                size="xs"
                                data-title="File minh chứng đơn xin nghỉ"
                                data-subtitle="{{ $req->student->name }} • Buổi {{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}"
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
                            <span class="text-xs text-slate-400">Không có</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        <div class="inline-flex items-center gap-2">
                            <x-badge status="Từ chối">Đã từ chối</x-badge>
                            <x-button
                                variant="outline-warning"
                                size="xs"
                                data-action="{{ route('ta.leave_requests.revert', $req->id) }}"
                                data-student="{{ $req->student->name }}"
                                @click="$dispatch('open-confirm-modal', {
                                    name: 'revert-leave',
                                    action: $el.dataset.action,
                                    method: 'PATCH',
                                    title: 'Xác nhận hoàn tác đơn',
                                    message: 'Bạn có chắc muốn hoàn tác đơn của học viên ' + $el.dataset.student + ' về trạng thái Chờ duyệt? Trạng thái điểm danh của buổi học sẽ trở về chưa chọn.',
                                    confirmText: 'Đồng ý'
                                })"
                            >Hoàn tác</x-button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-4 py-8 text-center text-slate-500">Chưa có dữ liệu đơn bị từ chối.</td>
                </tr>
            @endforelse
        </x-table>
    </div>
    {{-- Modal: Từ chối đơn (bắt buộc nhập lý do) --}}
    <div x-show="rejectOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50" style="display: none;">
        <div @click.outside="rejectOpen = false" class="w-full max-w-md bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden">
            <div class="bg-[#A00D25] text-white px-6 py-4 flex items-center justify-between">
                <h3 class="text-base font-bold">Xác nhận từ chối đơn xin nghỉ</h3>
                <button type="button" @click="rejectOpen = false" class="text-white/80 hover:text-white">✕</button>
            </div>
            <form :action="rejectAction" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="status" value="rejected">
                <input type="hidden" name="_form_mode" value="reject">
                <input type="hidden" name="_reject_action" :value="rejectAction">
                <input type="hidden" name="_reject_student" :value="rejectStudent">
                <div class="p-6 space-y-4">
                    <p class="text-sm text-slate-600">
                        Bạn đang từ chối đơn xin nghỉ học của học viên <strong class="text-slate-900" x-text="rejectStudent"></strong>.
                    </p>
                    <div>
                        <label for="ta_reject_reason" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Lý do từ chối <span class="text-red-600">*</span>
                        </label>
                        <textarea
                            id="ta_reject_reason"
                            name="reject_reason"
                            x-ref="rejectReasonInput"
                            x-model="rejectReason"
                            rows="3"
                            required
                            maxlength="1000"
                            placeholder="Nhập lý do từ chối đơn (hiển thị cho học viên)..."
                            class="w-full rounded-lg border px-3 py-2 text-sm text-slate-800 focus:outline-none focus:ring-2 {{ $errors->has('reject_reason') ? 'border-red-500 focus:ring-red-500/20' : 'border-slate-300 focus:border-red-800 focus:ring-red-800/20' }}"
                        ></textarea>
                        @error('reject_reason')
                            <p class="mt-1 text-xs text-red-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                    <x-button type="button" variant="outline" @click="rejectOpen = false">Hủy</x-button>
                    <x-button type="submit" variant="danger">Xác nhận từ chối</x-button>
                </div>
            </form>
        </div>
    </div>
</div>

<x-confirm-modal name="revert-leave" method="PATCH" variant="warning" cancel-text="Hủy" />
<x-evidence-modal title="File minh chứng đơn xin nghỉ" />
@endsection
