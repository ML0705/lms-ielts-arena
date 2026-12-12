@extends('layouts.app')

@section('title', 'Quản lý tài khoản')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h2 class="text-xl font-bold text-[#C8102E]">DANH SÁCH TÀI KHOẢN</h2>
        <x-button :href="route('admin.accounts.create')" variant="primary">
            + Tạo tài khoản
        </x-button>
    </div>

    <x-card>
        <form method="GET" action="{{ route('admin.accounts.index') }}" class="flex flex-wrap items-center gap-3">
            <div class="w-full sm:w-80">
                <x-form-input
                    name="search"
                    :value="request('search')"
                    placeholder="Tìm theo mã, họ tên hoặc email..."
                />
            </div>
            <x-button type="submit" variant="dark" size="md">Tìm kiếm</x-button>
            @if(request('search'))
                <x-button :href="route('admin.accounts.index')" variant="outline" size="md">Xóa lọc</x-button>
            @endif
        </form>
    </x-card>

    <x-table :headers="[
        ['label' => 'STT', 'class' => 'text-center w-16'],
        ['label' => 'Mã người dùng', 'class' => 'text-center'],
        ['label' => 'Họ tên', 'class' => 'text-left'],
        ['label' => 'Vai trò', 'class' => 'text-center'],
        ['label' => 'Email', 'class' => 'text-left'],
        ['label' => 'Trạng thái', 'class' => 'text-center'],
        ['label' => 'Hành động', 'class' => 'text-center'],
    ]">
        @forelse($accounts as $account)
            @php
                $actions = $accountActions[$account->id] ?? [
                    'canShowLock' => false,
                    'canShowUnlock' => false,
                    'canDelete' => false,
                    'lockBlockedMessage' => null,
                ];
            @endphp
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center">{{ ($accounts->currentPage() - 1) * $accounts->perPage() + $loop->iteration }}</td>
                <td class="px-4 py-3 text-center font-bold text-slate-800">
                    <a href="{{ route('admin.accounts.show', $account->id) }}" class="hover:text-[#C8102E] hover:underline">
                        {{ $account->id }}
                    </a>
                </td>
                <td class="px-4 py-3 font-medium text-slate-800">
                    <a href="{{ route('admin.accounts.show', $account->id) }}" class="hover:text-[#C8102E] hover:underline">
                        {{ $account->name }}
                    </a>
                </td>
                <td class="px-4 py-3 text-center">
                    @if($account->role === 'admin')
                        <x-badge variant="danger">Admin</x-badge>
                    @elseif($account->role === 'teacher')
                        <x-badge variant="info">Giáo viên</x-badge>
                    @elseif($account->role === 'ta')
                        <x-badge variant="warning">Trợ lý lớp học</x-badge>
                    @else
                        <x-badge variant="secondary">Học viên</x-badge>
                    @endif
                </td>
                <td class="px-4 py-3 text-slate-600">{{ $account->email }}</td>
                <td class="px-4 py-3 text-center">
                    @if($account->status === \App\Models\User::STATUS_ACTIVE)
                        <x-badge status="active">Hoạt động</x-badge>
                    @else
                        <x-badge status="inactive">Đã khóa</x-badge>
                    @endif
                </td>
                <td class="px-4 py-3 text-center">
                    <div class="flex items-center justify-center gap-2">
                        <x-button
                            :href="route('admin.accounts.show', $account->id)"
                            variant="outline"
                            size="xs"
                        >Chi tiết</x-button>

                        @if($actions['canShowLock'])
                            @if($actions['lockBlockedMessage'])
                                <span
                                    class="inline-block cursor-not-allowed"
                                    title="{{ $actions['lockBlockedMessage'] }}"
                                >
                                    <x-button type="button" variant="outline-warning" size="xs" disabled>Khóa</x-button>
                                </span>
                            @else
                                <x-button
                                    variant="outline-warning"
                                    size="xs"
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

                        @if($actions['canShowUnlock'])
                            <x-button
                                variant="outline-primary"
                                size="xs"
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

                        @if($actions['canDelete'])
                            <x-button
                                variant="outline-danger"
                                size="xs"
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
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-4 py-8 text-center text-slate-500">Không tìm thấy tài khoản nào phù hợp.</td>
            </tr>
        @endforelse
    </x-table>

    <div class="mt-4">
        {{ $accounts->links() }}
    </div>
</div>

<x-confirm-modal name="status-account" method="PATCH" variant="warning" />
<x-confirm-modal name="delete-account" method="DELETE" variant="danger" />
@endsection
