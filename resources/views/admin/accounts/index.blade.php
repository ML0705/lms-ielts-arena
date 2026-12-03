@extends('layouts.app')

@section('title', 'Quản lý tài khoản')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h2 class="text-xl font-bold text-[#990000]">DANH SÁCH TÀI KHOẢN</h2>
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
                    placeholder="Tìm theo tên đăng nhập, tên hoặc email..."
                    onchange="this.form.submit()"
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
        @forelse($accounts as $index => $account)
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center">{{ ($accounts->currentPage() - 1) * $accounts->perPage() + $loop->iteration }}</td>
                <td class="px-4 py-3 text-center font-bold text-slate-800">{{ $account->id }}</td>
                <td class="px-4 py-3 font-medium text-slate-800">{{ $account->name }}</td>
                <td class="px-4 py-3 text-center">
                    @if($account->role === 'admin')
                        <x-badge variant="danger">Admin</x-badge>
                    @elseif($account->role === 'teacher')
                        <x-badge variant="info">Giảng viên</x-badge>
                    @elseif($account->role === 'ta')
                        <x-badge variant="warning">Trợ lý (TA)</x-badge>
                    @else
                        <x-badge variant="secondary">Học viên</x-badge>
                    @endif
                </td>
                <td class="px-4 py-3 text-slate-600">{{ $account->email }}</td>
                <td class="px-4 py-3 text-center">
                    @if($account->status === 'active')
                        <x-badge status="active">Đang hoạt động</x-badge>
                    @else
                        <x-badge status="inactive">Đã khóa</x-badge>
                    @endif
                </td>
                <td class="px-4 py-3 text-center">
                    <div class="flex items-center justify-center gap-2">
                        @if($account->id !== auth()->id() && $account->role !== 'admin')
                            @if($account->status === 'active')
                                <x-button
                                    variant="outline-warning"
                                    size="xs"
                                    @click="$dispatch('open-confirm-modal', {
                                        name: 'status-account',
                                        action: '{{ route('admin.accounts.toggleStatus', $account->id) }}',
                                        method: 'PATCH',
                                        title: 'Xác nhận khóa tài khoản',
                                        message: 'Bạn có chắc muốn khóa tài khoản này không?',
                                        confirmText: 'Khóa'
                                    })"
                                >Khóa</x-button>
                            @else
                                <x-button
                                    variant="outline-primary"
                                    size="xs"
                                    @click="$dispatch('open-confirm-modal', {
                                        name: 'status-account',
                                        action: '{{ route('admin.accounts.toggleStatus', $account->id) }}',
                                        method: 'PATCH',
                                        title: 'Xác nhận mở khóa tài khoản',
                                        message: 'Bạn có chắc muốn mở khóa tài khoản này không?',
                                        confirmText: 'Mở khóa'
                                    })"
                                >Mở khóa</x-button>
                            @endif

                            <x-button
                                variant="outline-danger"
                                size="xs"
                                @click="$dispatch('open-confirm-modal', {
                                    name: 'delete-account',
                                    action: '{{ route('admin.accounts.destroy', $account->id) }}',
                                    method: 'DELETE',
                                    title: 'Xác nhận xóa tài khoản',
                                    message: 'Bạn có chắc muốn xóa tài khoản này không?',
                                    confirmText: 'Xóa'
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
