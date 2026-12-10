@extends('layouts.app')

@section('title', 'Tạo tài khoản người dùng')

@section('content')
@php
    $showBulkTab = ! empty($previewUsers)
        || $errors->has('import_file')
        || $errors->has('bulk_preview')
        || session()->has('bulk_error');
@endphp

<div class="max-w-5xl mx-auto space-y-6" x-data="{ tab: @js($showBulkTab ? 'bulk' : 'single') }">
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
                :class="tab === 'single' ? 'bg-[#C8102E] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                class="px-4 py-2 rounded-lg text-sm font-semibold transition-colors"
            >
                Tạo lẻ
            </button>
            <button
                type="button"
                @click="tab = 'bulk'"
                :class="tab === 'bulk' ? 'bg-[#C8102E] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                class="px-4 py-2 rounded-lg text-sm font-semibold transition-colors"
            >
                Tạo hàng loạt
            </button>
        </div>

        {{-- Tab Tạo lẻ --}}
        <div x-show="tab === 'single'">
            <form method="POST" action="{{ route('admin.accounts.store') }}" class="space-y-5" novalidate>
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-form-input
                        name="name"
                        label="Họ và tên"
                        placeholder="Nhập họ và tên đầy đủ"
                        :required="true"
                    />
                    <x-form-input
                        name="email"
                        type="email"
                        label="Email (Tên đăng nhập)"
                        placeholder="vi_du@gmail.com"
                        :required="true"
                    />
                </div>

                <x-form-input
                    name="role"
                    type="select"
                    label="Vai trò"
                    :required="true"
                >
                    <option value="" disabled {{ old('role') ? '' : 'selected' }}>-- Chọn vai trò --</option>
                    <option value="student" {{ old('role') == 'student' ? 'selected' : '' }}>Học viên</option>
                    <option value="teacher" {{ old('role') == 'teacher' ? 'selected' : '' }}>Giáo viên</option>
                    <option value="ta" {{ old('role') == 'ta' ? 'selected' : '' }}>Trợ lý lớp học</option>
                    <option value="admin" {{ old('role') == 'admin' ? 'selected' : '' }}>Quản trị viên (Admin)</option>
                </x-form-input>

                <p class="text-xs text-slate-500">
                    Mã tài khoản được hệ thống tự động sinh. Mật khẩu mặc định là email của người dùng.
                </p>

                <div class="flex justify-end gap-2 pt-4 border-t border-slate-100">
                    <x-button :href="route('admin.accounts.index')" variant="outline">Hủy</x-button>
                    <x-button type="submit" variant="primary">Xác nhận tạo</x-button>
                </div>
            </form>
        </div>

        {{-- Tab Tạo hàng loạt --}}
        <div x-show="tab === 'bulk'" style="display: none;">
            <div class="p-4 mb-5 rounded-lg border border-dashed border-amber-300 bg-[#FFFDF0] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">File Excel mẫu (.xlsx)</h3>
                    <p class="text-xs text-slate-500">
                        File gồm các cột: <code>name</code> (Họ tên), <code>email</code> (Email), <code>role</code> (student / teacher / ta). Dung lượng tối đa 10MB.
                    </p>
                </div>
                <x-button :href="route('admin.accounts.sample')" variant="outline-primary" size="sm">
                    Tải file Excel mẫu (.xlsx)
                </x-button>
            </div>

            <form action="{{ route('admin.accounts.preview') }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3 mb-6" novalidate>
                @csrf
                <div class="flex-1 min-w-[240px]">
                    <x-form-input
                        name="import_file"
                        type="file"
                        label="Tải file Excel (.xlsx)"
                        accept=".xlsx"
                        :required="true"
                    />
                </div>
                <x-button type="submit" variant="primary">Tiếp tục</x-button>
            </form>

            @if(session('bulk_error'))
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    {{ session('bulk_error') }}
                </div>
            @endif

            @if(!empty($previewUsers) && count($previewUsers) > 0)
                <div class="space-y-4" x-data="{ rows: @js(array_values($previewUsers)) }">
                    <div class="flex items-center justify-between gap-3">
                        <h4 class="text-sm font-bold text-slate-700">
                            Danh sách xem trước (<span x-text="rows.length"></span> tài khoản)
                        </h4>
                        <span class="text-xs text-slate-500">
                            Mã tự sinh không chỉnh sửa; có thể sửa nhanh Họ tên, Email, Vai trò hoặc xóa dòng.
                        </span>
                    </div>

                    <x-table :headers="[
                        ['label' => 'Mã tự sinh', 'class' => 'text-center w-24'],
                        ['label' => 'Họ tên', 'class' => 'text-left'],
                        ['label' => 'Email (Username)', 'class' => 'text-left'],
                        ['label' => 'Password mặc định', 'class' => 'text-left'],
                        ['label' => 'Vai trò', 'class' => 'text-center w-40'],
                        ['label' => 'Chi tiết kiểm tra', 'class' => 'text-left'],
                        ['label' => 'Xóa', 'class' => 'text-center w-20'],
                    ]">
                        <template x-for="(row, idx) in rows" :key="idx">
                            <tr :class="(row.errors && row.errors.length > 0) ? 'bg-red-50 text-red-900' : 'hover:bg-slate-50'">
                                <td class="px-3 py-2.5 text-center font-bold text-slate-700" x-text="row.id"></td>
                                <td class="px-3 py-2.5">
                                    <input
                                        type="text"
                                        x-model="row.name"
                                        class="w-full rounded-md border px-2.5 py-1.5 text-sm focus:outline-none focus:ring-2"
                                        :class="(row.errors && row.errors.length > 0) ? 'border-red-400 bg-white focus:ring-red-200' : 'border-slate-300 bg-white focus:border-[#C8102E] focus:ring-red-100'"
                                        placeholder="Họ tên"
                                    >
                                </td>
                                <td class="px-3 py-2.5">
                                    <input
                                        type="email"
                                        x-model="row.email"
                                        class="w-full rounded-md border px-2.5 py-1.5 text-sm focus:outline-none focus:ring-2"
                                        :class="(row.errors && row.errors.length > 0) ? 'border-red-400 bg-white focus:ring-red-200' : 'border-slate-300 bg-white focus:border-[#C8102E] focus:ring-red-100'"
                                        placeholder="email@example.com"
                                    >
                                </td>
                                <td class="px-3 py-2.5 text-xs font-mono text-slate-600" x-text="row.email || '—'"></td>
                                <td class="px-3 py-2.5">
                                    <select
                                        x-model="row.role"
                                        class="w-full rounded-md border px-2.5 py-1.5 text-sm bg-white focus:outline-none focus:ring-2"
                                        :class="(row.errors && row.errors.length > 0) ? 'border-red-400 focus:ring-red-200' : 'border-slate-300 focus:border-[#C8102E] focus:ring-red-100'"
                                    >
                                        <option value="student">Học viên</option>
                                        <option value="teacher">Giáo viên</option>
                                        <option value="ta">Trợ lý lớp học</option>
                                        <option value="admin">Admin</option>
                                        <template x-if="!['student', 'teacher', 'ta', 'admin'].includes(row.role)">
                                            <option :value="row.role" x-text="row.role || '-- Thiếu --'"></option>
                                        </template>
                                    </select>
                                </td>
                                <td class="px-3 py-2.5 text-xs">
                                    <template x-if="row.errors && row.errors.length > 0">
                                        <ul class="list-disc pl-4 text-red-700 font-medium space-y-0.5">
                                            <template x-for="(err, eIdx) in row.errors" :key="eIdx">
                                                <li x-text="err"></li>
                                            </template>
                                        </ul>
                                    </template>
                                    <template x-if="!row.errors || row.errors.length === 0">
                                        <x-badge variant="success">Hợp lệ</x-badge>
                                    </template>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <x-button
                                        type="button"
                                        variant="outline-danger"
                                        size="xs"
                                        @click="rows.splice(idx, 1)"
                                    >
                                        Xóa
                                    </x-button>
                                </td>
                            </tr>
                        </template>
                    </x-table>

                    <template x-if="rows.length === 0">
                        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            Bạn đã xóa hết các dòng xem trước. Vui lòng tải lại file Excel để tiếp tục.
                        </div>
                    </template>

                    <form action="{{ route('admin.accounts.store_bulk') }}" method="POST" class="flex justify-end gap-2">
                        @csrf
                        <input type="hidden" name="verified_data" :value="JSON.stringify(rows)">
                        <x-button :href="route('admin.accounts.index')" variant="outline">Hủy</x-button>
                        <x-button type="submit" variant="primary" x-bind:disabled="rows.length === 0">Xác nhận tạo</x-button>
                    </form>
                </div>
            @endif
        </div>
    </x-card>
</div>
@endsection
