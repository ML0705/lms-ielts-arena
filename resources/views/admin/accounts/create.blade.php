@extends('layouts.app')

@section('title', 'Tạo tài khoản người dùng')

@section('content')
@php
    $showBulkTab = (!empty($previewUsers) || $errors->has('import_file'));
@endphp

<div class="max-w-4xl mx-auto space-y-6" x-data="{ tab: @js($showBulkTab ? 'bulk' : 'single') }">
    <div>
        <x-button :href="route('admin.accounts.index')" variant="outline" size="sm">
            ← Quay lại danh sách tài khoản
        </x-button>
    </div>

    <x-card>
        <div class="flex justify-center gap-3 mb-6 border-b border-slate-200 pb-4">
            <button
                type="button"
                @click="tab = 'single'"
                :class="tab === 'single' ? 'bg-[#990000] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                class="px-4 py-2 rounded-lg text-sm font-semibold transition-colors"
            >
                Tạo tài khoản lẻ
            </button>
            <button
                type="button"
                @click="tab = 'bulk'"
                :class="tab === 'bulk' ? 'bg-[#990000] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                class="px-4 py-2 rounded-lg text-sm font-semibold transition-colors"
            >
                Tạo hàng loạt bằng file
            </button>
        </div>

        {{-- Tab Tạo lẻ --}}
        <div x-show="tab === 'single'">
            <form method="POST" action="{{ route('admin.accounts.store') }}" class="space-y-5">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-form-input
                        name="name"
                        label="Họ và Tên"
                        placeholder="Nhập họ và tên đầy đủ"
                        :required="true"
                    />
                    <x-form-input
                        name="email"
                        type="email"
                        label="Email đăng nhập"
                        placeholder="vi_du@gmail.com"
                        :required="true"
                    />
                </div>

                <x-form-input
                    name="role"
                    type="select"
                    label="Vai trò thành viên"
                    :required="true"
                >
                    <option value="" disabled {{ old('role') ? '' : 'selected' }}>-- Lựa chọn vai trò phù hợp --</option>
                    <option value="student" {{ old('role') == 'student' ? 'selected' : '' }}>Học viên (Student)</option>
                    <option value="teacher" {{ old('role') == 'teacher' ? 'selected' : '' }}>Giảng viên (Teacher)</option>
                    <option value="ta" {{ old('role') == 'ta' ? 'selected' : '' }}>Trợ giảng (TA)</option>
                    <option value="admin" {{ old('role') == 'admin' ? 'selected' : '' }}>Quản trị viên (Admin)</option>
                </x-form-input>

                <div class="flex justify-end gap-2 pt-4 border-t border-slate-100">
                    <x-button :href="route('admin.accounts.index')" variant="outline">Hủy</x-button>
                    <x-button type="submit" variant="primary">Tạo tài khoản</x-button>
                </div>
            </form>
        </div>

        {{-- Tab Tạo hàng loạt --}}
        <div x-show="tab === 'bulk'" style="display: none;">
            <div class="p-4 mb-5 rounded-lg border border-dashed border-amber-300 bg-[#FFFDF0] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Tải tệp tin mẫu định dạng hệ thống chuẩn</h3>
                    <p class="text-xs text-slate-500">Vui lòng điền đúng các cột thông tin bắt buộc trước khi tải lên hệ thống.</p>
                </div>
                <x-button :href="route('admin.accounts.sample')" variant="outline-primary" size="sm">
                    Tải file mẫu .csv
                </x-button>
            </div>

            <form action="{{ route('admin.accounts.preview') }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3 mb-6">
                @csrf
                <div class="flex-1 min-w-[240px]">
                    <x-form-input
                        name="import_file"
                        type="file"
                        label="Chọn tệp import (.xlsx, .csv, .txt)"
                        accept=".xlsx, .csv, .txt"
                        :required="true"
                    />
                </div>
                <x-button type="submit" variant="primary">Tiếp tục</x-button>
            </form>

            @if(!empty($previewUsers) && count($previewUsers) > 0)
                <div class="space-y-4">
                    <h4 class="text-sm font-bold text-slate-700">Danh sách tài khoản xem trước trước khi lưu</h4>
                    <x-table :headers="[
                        ['label' => 'Mã số (ID)', 'class' => 'text-center'],
                        ['label' => 'Họ và Tên', 'class' => 'text-left'],
                        ['label' => 'Email đăng nhập', 'class' => 'text-left'],
                        ['label' => 'Vai trò nhận diện', 'class' => 'text-center'],
                    ]">
                        @foreach($previewUsers as $pUser)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 text-center font-bold text-sky-700">{{ $pUser['id'] ?? '' }}</td>
                                <td class="px-4 py-3">{{ $pUser['name'] }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $pUser['email'] }}</td>
                                <td class="px-4 py-3 text-center">
                                    <x-badge variant="secondary">{{ $pUser['role'] }}</x-badge>
                                </td>
                            </tr>
                        @endforeach
                    </x-table>

                    <form action="{{ route('admin.accounts.store_bulk') }}" method="POST" class="flex justify-end">
                        @csrf
                        <input type="hidden" name="verified_data" value="{{ json_encode($previewUsers) }}">
                        <x-button type="submit" variant="primary">Xác nhận tạo hàng loạt</x-button>
                    </form>
                </div>
            @endif
        </div>
    </x-card>
</div>
@endsection
