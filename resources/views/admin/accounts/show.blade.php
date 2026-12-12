@extends('layouts.app')

@section('title', 'Chi tiết tài khoản')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <x-button :href="route('admin.accounts.index')" variant="outline" size="sm">
            ← Quay lại danh sách tài khoản
        </x-button>

        <div class="flex flex-wrap items-center gap-2">
            @if($actionState['canShowLock'])
                @if($actionState['lockBlockedMessage'])
                    <span
                        class="inline-block cursor-not-allowed"
                        title="{{ $actionState['lockBlockedMessage'] }}"
                    >
                        <x-button type="button" variant="outline-warning" size="sm" disabled>Khóa</x-button>
                    </span>
                @else
                    <x-button
                        variant="outline-warning"
                        size="sm"
                        @click="$dispatch('open-confirm-modal', {
                            name: 'status-account',
                            action: '{{ route('admin.accounts.toggleStatus', $account->id) }}',
                            method: 'PATCH',
                            title: 'Xác nhận khóa tài khoản',
                            message: 'Bạn có chắc chắn muốn khóa tài khoản {{ addslashes($account->name) }} không?',
                            confirmText: 'Đồng ý'
                        })"
                    >Khóa</x-button>
                @endif
            @endif

            @if($actionState['canShowUnlock'])
                <x-button
                    variant="outline-primary"
                    size="sm"
                    @click="$dispatch('open-confirm-modal', {
                        name: 'status-account',
                        action: '{{ route('admin.accounts.toggleStatus', $account->id) }}',
                        method: 'PATCH',
                        title: 'Xác nhận mở khóa tài khoản',
                        message: 'Bạn có chắc chắn muốn mở khóa tài khoản {{ addslashes($account->name) }} không?',
                        confirmText: 'Đồng ý'
                    })"
                >Mở khóa</x-button>
            @endif

            @if($actionState['canDelete'])
                <x-button
                    variant="outline-danger"
                    size="sm"
                    @click="$dispatch('open-confirm-modal', {
                        name: 'delete-account',
                        action: '{{ route('admin.accounts.destroy', $account->id) }}',
                        method: 'DELETE',
                        title: 'Xác nhận xóa tài khoản',
                        message: 'Bạn có chắc chắn muốn xóa tài khoản {{ addslashes($account->name) }} không?',
                        confirmText: 'Đồng ý'
                    })"
                >Xóa</x-button>
            @endif
        </div>
    </div>

    @if($actionState['lockBlockedMessage'])
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">
            {{ $actionState['lockBlockedMessage'] }}
        </div>
    @endif

    <x-card title="Thông tin tài khoản" :accent="true">
        <x-slot:actions>
            <div class="flex items-center gap-2">
                @if($account->role === 'admin')
                    <x-badge variant="danger">Admin</x-badge>
                @elseif($account->role === 'teacher')
                    <x-badge variant="info">Giáo viên</x-badge>
                @elseif($account->role === 'ta')
                    <x-badge variant="warning">Trợ lý lớp học</x-badge>
                @else
                    <x-badge variant="secondary">Học viên</x-badge>
                @endif

                @if($account->status === \App\Models\User::STATUS_ACTIVE)
                    <x-badge status="active">Hoạt động</x-badge>
                @else
                    <x-badge status="inactive">Đã khóa</x-badge>
                @endif
            </div>
        </x-slot:actions>

        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-4 text-sm">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Mã người dùng</dt>
                <dd class="mt-1 font-bold text-slate-900">#{{ $account->id }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Họ và tên</dt>
                <dd class="mt-1 font-semibold text-slate-900">{{ $account->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email (Tên đăng nhập)</dt>
                <dd class="mt-1 text-slate-700">{{ $account->email }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Số điện thoại</dt>
                <dd class="mt-1 text-slate-700">{{ $account->phone ?: 'Chưa cập nhật' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Giới tính</dt>
                <dd class="mt-1 text-slate-700">{{ $account->gender ?: 'Chưa cập nhật' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ngày sinh</dt>
                <dd class="mt-1 text-slate-700">{{ $account->dob ? $account->dob->format('d/m/Y') : 'Chưa cập nhật' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ngày tạo tài khoản</dt>
                <dd class="mt-1 text-slate-700">{{ $account->created_at ? $account->created_at->format('d/m/Y H:i') : '—' }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card
        :padding="false"
        title="Lớp học đã đăng ký / tham gia"
        subtitle="Thông tin các lớp học và trạng thái học tập của tài khoản"
    >
        <x-table :headers="[
            ['label' => 'STT', 'class' => 'text-center w-14'],
            ['label' => 'Mã lớp', 'class' => 'text-center whitespace-nowrap'],
            ['label' => 'Lớp học', 'class' => 'text-left'],
            ['label' => 'Khóa học', 'class' => 'text-left'],
            ['label' => 'Thời gian', 'class' => 'text-center whitespace-nowrap'],
            ['label' => 'Trạng thái lớp', 'class' => 'text-center whitespace-nowrap'],
            ['label' => 'Trạng thái trong lớp', 'class' => 'text-center whitespace-nowrap'],
        ]">
            @forelse($account->courseClasses as $class)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 text-center">{{ $loop->iteration }}</td>
                    <td class="px-4 py-3 text-center font-mono text-xs text-slate-600 whitespace-nowrap">
                        {{ $class->class_code ?: '—' }}
                    </td>
                    <td class="px-4 py-3 font-semibold text-slate-800">
                        <a href="{{ route('admin.classes.members', $class->id) }}" class="hover:text-[#C8102E] hover:underline">
                            {{ $class->class_name }}
                        </a>
                    </td>
                    <td class="px-4 py-3 text-slate-600">
                        {{ $class->course?->name ?: '—' }}
                    </td>
                    <td class="px-4 py-3 text-center text-xs text-slate-600 whitespace-nowrap">
                        @if($class->start_date || $class->end_date)
                            {{ $class->start_date ? $class->start_date->format('d/m/Y') : '—' }}
                            –
                            {{ $class->end_date ? $class->end_date->format('d/m/Y') : '—' }}
                        @else
                            —
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        <x-badge :status="$class->status" />
                    </td>
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        @if($account->isStudent())
                            @if($class->pivot?->status)
                                <x-badge :status="$class->pivot->status" />
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        @else
                            <x-badge variant="secondary">Phụ trách</x-badge>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                        Tài khoản này chưa tham gia lớp học nào.
                    </td>
                </tr>
            @endforelse
        </x-table>
    </x-card>
</div>

<x-confirm-modal name="status-account" method="PATCH" variant="warning" />
<x-confirm-modal name="delete-account" method="DELETE" variant="danger" />
@endsection
