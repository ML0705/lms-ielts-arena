@extends('layouts.app')

@section('title', 'Quản lý đơn xin nghỉ học - TA')

@section('content')
<div class="space-y-6" x-data="{ tab: 'pending' }">
    <div>
        <x-button :href="route('ta.dashboard')" variant="outline" size="sm">
            ← Quay lại bảng điều khiển
        </x-button>
    </div>

    <x-card class="border-t-4 border-t-amber-500">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <x-badge variant="warning" class="mb-2">Phân hệ xét duyệt đơn</x-badge>
                <h2 class="text-lg font-bold text-slate-800">Danh sách đơn xin nghỉ học</h2>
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
            Chờ xử lý ({{ $pendingRequests->count() }})
        </button>
        <button type="button" @click="tab = 'approved'"
            :class="tab === 'approved' ? 'border-b-2 border-amber-500 text-slate-900' : 'text-slate-500 hover:text-slate-700'"
            class="pb-2.5 text-sm font-bold transition-colors">
            Đã chấp nhận ({{ $approvedRequests->count() }})
        </button>
        <button type="button" @click="tab = 'rejected'"
            :class="tab === 'rejected' ? 'border-b-2 border-amber-500 text-slate-900' : 'text-slate-500 hover:text-slate-700'"
            class="pb-2.5 text-sm font-bold transition-colors">
            Đã từ chối ({{ $rejectedRequests->count() }})
        </button>
    </div>

    {{-- Tab Pending --}}
    <div x-show="tab === 'pending'">
        <x-table :headers="[
            ['label' => 'Học viên', 'class' => 'text-left'],
            ['label' => 'Lớp học', 'class' => 'text-center'],
            ['label' => 'Buổi học / Ngày nghỉ', 'class' => 'text-center'],
            ['label' => 'Lý do xin nghỉ', 'class' => 'text-left'],
            ['label' => 'Minh chứng', 'class' => 'text-center'],
            ['label' => 'Hành động', 'class' => 'text-center'],
        ]">
            @forelse($pendingRequests as $req)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3">
                        <div class="font-bold text-slate-800">{{ $req->student->name }}</div>
                        <div class="text-xs text-slate-500">{{ $req->student->email }}</div>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <x-badge variant="secondary">{{ $req->lessonSession->courseClass->class_name }}</x-badge>
                    </td>
                    <td class="px-4 py-3 text-center">Buổi ngày: {{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 max-w-md whitespace-normal">{{ $req->reason }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($req->attachment)
                            <x-button :href="asset('storage/' . $req->attachment)" target="_blank" variant="outline" size="xs">Xem tệp</x-button>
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
                                <x-button type="submit" variant="success" size="xs">Duyệt</x-button>
                            </form>
                            <x-button
                                variant="danger"
                                size="xs"
                                @click="$dispatch('open-confirm-modal', {
                                    name: 'reject-leave',
                                    action: '/ta/leave-requests/{{ $req->id }}',
                                    method: 'PUT',
                                    title: 'Xác nhận từ chối đơn xin nghỉ',
                                    message: 'Bạn chắc chắn muốn từ chối đơn xin nghỉ học của học viên {{ addslashes($req->student->name) }} không?',
                                    confirmText: 'Từ chối đơn'
                                })"
                            >Từ chối</x-button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-slate-500">Không có đơn nào cần xử lý.</td>
                </tr>
            @endforelse
        </x-table>
    </div>

    {{-- Tab Approved --}}
    <div x-show="tab === 'approved'" style="display: none;">
        <x-table :headers="[
            ['label' => 'Học viên', 'class' => 'text-left'],
            ['label' => 'Lớp học', 'class' => 'text-center'],
            ['label' => 'Buổi học', 'class' => 'text-center'],
            ['label' => 'Lý do', 'class' => 'text-left'],
            ['label' => 'Người duyệt', 'class' => 'text-center'],
            ['label' => 'Trạng thái', 'class' => 'text-center'],
        ]">
            @forelse($approvedRequests as $req)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-bold text-slate-800">{{ $req->student->name }}</td>
                    <td class="px-4 py-3 text-center">{{ $req->lessonSession->courseClass->class_name }}</td>
                    <td class="px-4 py-3 text-center">{{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 max-w-md whitespace-normal">{{ $req->reason }}</td>
                    <td class="px-4 py-3 text-center text-xs font-bold text-emerald-700">{{ $req->approver->name ?? 'Hệ thống' }}</td>
                    <td class="px-4 py-3 text-center"><x-badge variant="success">Đã chấp thuận</x-badge></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-slate-500">Chưa có dữ liệu đơn chấp thuận.</td>
                </tr>
            @endforelse
        </x-table>
    </div>

    {{-- Tab Rejected --}}
    <div x-show="tab === 'rejected'" style="display: none;">
        <x-table :headers="[
            ['label' => 'Học viên', 'class' => 'text-left'],
            ['label' => 'Lớp học', 'class' => 'text-center'],
            ['label' => 'Buổi học', 'class' => 'text-center'],
            ['label' => 'Lý do', 'class' => 'text-left'],
            ['label' => 'Người từ chối', 'class' => 'text-center'],
            ['label' => 'Trạng thái', 'class' => 'text-center'],
        ]">
            @forelse($rejectedRequests as $req)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 font-bold text-slate-800">{{ $req->student->name }}</td>
                    <td class="px-4 py-3 text-center">{{ $req->lessonSession->courseClass->class_name }}</td>
                    <td class="px-4 py-3 text-center">{{ \Carbon\Carbon::parse($req->lessonSession->lesson_date)->format('d/m/Y') }}</td>
                    <td class="px-4 py-3 max-w-md whitespace-normal">{{ $req->reason }}</td>
                    <td class="px-4 py-3 text-center text-xs font-bold text-red-700">{{ $req->approver->name ?? 'Hệ thống' }}</td>
                    <td class="px-4 py-3 text-center"><x-badge variant="danger">Từ chối</x-badge></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-slate-500">Chưa có dữ liệu đơn bị từ chối.</td>
                </tr>
            @endforelse
        </x-table>
    </div>
</div>

<x-confirm-modal name="reject-leave" method="PUT" variant="danger">
    <x-slot:hidden>
        <input type="hidden" name="status" value="rejected">
    </x-slot:hidden>
</x-confirm-modal>
@endsection
