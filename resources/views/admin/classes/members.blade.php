@extends('layouts.app')

@section('title', 'Quản lý thành viên lớp học')

@section('content')
@php
    $previewRows = is_array($previewMembers ?? null) ? array_values($previewMembers) : [];
    $softWarnings = session('soft_warnings', []);
    $softWarningMode = session('soft_warning_mode');
    $pendingUserIds = session('pending_user_ids', []);
    $pendingVerifiedData = session('pending_verified_data', '[]');

    $showBulkTab = ! empty($previewRows)
        || $errors->has('import_file')
        || $errors->has('bulk_preview')
        || session()->has('bulk_error')
        || $softWarningMode === 'bulk';

    $showAddMode = ! $isClassEnded && (
        $showBulkTab
        || $softWarningMode === 'single'
        || $errors->has('user_ids')
        || $errors->has('user_id')
    );

    $memberHeaders = [
        ['label' => 'STT', 'class' => 'text-center w-14'],
        ['label' => 'Mã', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Họ tên', 'class' => 'text-left min-w-[180px]'],
        ['label' => 'Vai trò', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Trạng thái trong lớp', 'class' => 'text-center whitespace-nowrap'],
    ];
    if (! $isClassEnded) {
        $memberHeaders[] = ['label' => 'Hành động', 'class' => 'text-center whitespace-nowrap'];
    }
@endphp

<div
    class="space-y-6"
    x-data="{
        mode: @js($showAddMode ? 'add' : 'list'),
        tab: @js($showBulkTab ? 'bulk' : 'single'),
        softWarningOpen: @js(! empty($softWarnings)),
    }"
>
    {{-- MÀN HÌNH 1: DANH SÁCH THÀNH VIÊN HIỆN TẠI --}}
    <div x-show="mode === 'list'" class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <x-button :href="route('admin.classes.index', ['course_id' => $class->course_id])" variant="outline" size="sm">
                    ← Danh sách lớp học
                </x-button>
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <h2 class="text-xl font-bold text-[#C8102E]">
                        THÀNH VIÊN LỚP HỌC: {{ $class->class_name }}
                    </h2>
                    @if($class->class_code)
                        <x-badge variant="secondary">{{ $class->class_code }}</x-badge>
                    @endif
                    <x-badge :status="$class->status" />
                </div>
            </div>

            @if(! $isClassEnded)
                <x-button type="button" variant="primary" @click="mode = 'add'; tab = 'single'">
                    + Thêm thành viên
                </x-button>
            @endif
        </div>

        @if($isClassEnded)
            <div class="rounded-lg border border-slate-200 bg-slate-100 px-4 py-3 text-sm text-slate-700">
                Lớp học đã kết thúc. Không thể thêm hoặc xóa thành viên khỏi lớp.
            </div>
        @endif

        <x-card :padding="false">
            <form method="GET" action="{{ route('admin.classes.members', $class->id) }}" class="p-4 flex flex-wrap items-center gap-3">
                <div class="flex-1 min-w-[220px]">
                    <x-form-input
                        name="search"
                        :value="$search"
                        placeholder="Tìm theo mã, họ tên hoặc email..."
                    />
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <x-button type="submit" variant="dark">Tìm kiếm</x-button>
                    @if($search !== '')
                        <x-button :href="route('admin.classes.members', $class->id)" variant="outline">Xóa lọc</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-table :headers="$memberHeaders">
            @forelse($members as $index => $member)
                @php
                    $canRemove = $canRemoveMap[$member->id] ?? false;
                @endphp
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 text-center">{{ $index + 1 }}</td>
                    <td class="px-4 py-3 text-center font-bold text-slate-800 whitespace-nowrap">#{{ $member->id }}</td>
                    <td class="px-4 py-3">
                        <div class="font-semibold text-slate-800">{{ $member->name }}</div>
                        <div class="text-xs text-slate-500">{{ $member->email }}</div>
                    </td>
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        @if($member->isTeacher())
                            <x-badge variant="primary">Giáo viên</x-badge>
                        @elseif($member->isTA())
                            <x-badge variant="warning">Trợ lý lớp học</x-badge>
                        @elseif($member->isStudent())
                            <x-badge variant="info">Học viên</x-badge>
                        @else
                            <x-badge variant="secondary">{{ $member->role_text }}</x-badge>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center whitespace-nowrap">
                        @if($member->isStudent() && $member->pivot?->status)
                            <x-badge :status="$member->pivot->status" />
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </td>
                    @if(! $isClassEnded)
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            @if($canRemove)
                                <x-button
                                    type="button"
                                    variant="outline-danger"
                                    size="xs"
                                    @click="$dispatch('open-confirm-modal', {
                                        name: 'remove-member',
                                        action: '{{ route('admin.classes.members.remove', [$class->id, $member->id]) }}',
                                        method: 'DELETE',
                                        title: 'Xác nhận xóa thành viên khỏi lớp',
                                        message: 'Bạn có chắc chắn muốn xóa thành viên {{ addslashes($member->name) }} khỏi lớp {{ addslashes($class->class_name) }} không?',
                                        confirmText: 'Đồng ý'
                                    })"
                                >
                                    Xóa khỏi lớp
                                </x-button>
                            @else
                                <span
                                    class="inline-block cursor-not-allowed"
                                    title="Thành viên đã có dữ liệu học tập, vui lòng để Trợ lý lớp học Hủy"
                                >
                                    <x-button type="button" variant="outline-danger" size="xs" disabled>
                                        Xóa khỏi lớp
                                    </x-button>
                                </span>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $isClassEnded ? 5 : 6 }}" class="px-4 py-8 text-center text-slate-500">
                        Lớp học hiện chưa có thành viên nào.
                    </td>
                </tr>
            @endforelse
        </x-table>
    </div>

    {{-- MÀN HÌNH 2: THÊM THÀNH VIÊN VÀO LỚP (2 TAB) --}}
    @if(! $isClassEnded)
        <div x-show="mode === 'add'" style="display: none;" class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <x-button :href="route('admin.classes.members', $class->id)" variant="outline" size="sm">
                        ← Quay về danh sách thành viên
                    </x-button>
                    <h2 class="text-xl font-bold text-[#C8102E] mt-2">
                        THÊM THÀNH VIÊN VÀO LỚP: {{ $class->class_name }}
                    </h2>
                </div>
            </div>

            <x-card>
                <div class="flex justify-center gap-3 mb-6 border-b border-slate-200 pb-4">
                    <button
                        type="button"
                        @click="tab = 'single'"
                        :class="tab === 'single' ? 'bg-[#C8102E] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                        class="px-4 py-2 rounded-lg text-sm font-semibold transition-colors"
                    >
                        Thêm từng thành viên
                    </button>
                    <button
                        type="button"
                        @click="tab = 'bulk'"
                        :class="tab === 'bulk' ? 'bg-[#C8102E] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                        class="px-4 py-2 rounded-lg text-sm font-semibold transition-colors"
                    >
                        Thêm hàng loạt
                    </button>
                </div>

                {{-- TAB 1: THÊM TỪNG THÀNH VIÊN --}}
                <div
                    x-show="tab === 'single'"
                    x-data="{
                        query: '',
                        results: [],
                        selectedIds: [],
                        loading: false,
                        searched: false,
                        timer: null,
                        searchUrl: @js(route('admin.classes.search_users', $class->id)),
                        fetchUsers() {
                            clearTimeout(this.timer);
                            const q = this.query.trim();
                            if (!q) {
                                this.results = [];
                                this.searched = false;
                                return;
                            }
                            this.timer = setTimeout(async () => {
                                this.loading = true;
                                try {
                                    const res = await fetch(this.searchUrl + '?q=' + encodeURIComponent(q));
                                    this.results = await res.json();
                                    this.searched = true;
                                } catch (e) {
                                    this.results = [];
                                    this.searched = true;
                                } finally {
                                    this.loading = false;
                                }
                            }, 250);
                        },
                        toggleSelect(id) {
                            const strId = String(id);
                            if (this.selectedIds.includes(strId)) {
                                this.selectedIds = this.selectedIds.filter(i => i !== strId);
                            } else {
                                this.selectedIds.push(strId);
                            }
                        }
                    }"
                    class="space-y-5"
                >
                    <div class="max-w-xl mx-auto">
                        <label for="memberSearchInput" class="block text-sm font-semibold text-slate-700 mb-1.5">
                            Tìm kiếm tài khoản theo tên, email hoặc mã
                        </label>
                        <input
                            id="memberSearchInput"
                            type="text"
                            x-model="query"
                            @input="fetchUsers()"
                            placeholder="Nhập email hoặc tên tài khoản..."
                            autocomplete="off"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-sm focus:border-[#C8102E] focus:outline-none focus:ring-2 focus:ring-red-100"
                        >
                        <p class="mt-1 text-xs text-slate-500">
                            Chỉ hiển thị tài khoản đang hoạt động, chưa có trong lớp và học viên không đang tham gia lớp khác cùng khoảng thời gian.
                        </p>
                    </div>

                    <form action="{{ route('admin.classes.members.add_single', $class->id) }}" method="POST" class="space-y-4">
                        @csrf

                        <div x-show="loading" class="text-center text-sm text-slate-500 py-4" style="display: none;">
                            Đang tìm kiếm tài khoản...
                        </div>

                        <div x-show="!loading && searched && results.length === 0" class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500" style="display: none;">
                            Không tìm thấy tài khoản phù hợp (tài khoản bị khóa, đã có trong lớp, hoặc học viên đang học lớp khác cùng khoảng thời gian).
                        </div>

                        <div x-show="results.length > 0" style="display: none;">
                            <x-table :headers="[
                                ['label' => 'Chọn', 'class' => 'text-center w-16'],
                                ['label' => 'Mã', 'class' => 'text-center w-20'],
                                ['label' => 'Họ tên', 'class' => 'text-left'],
                                ['label' => 'Email', 'class' => 'text-left'],
                                ['label' => 'Vai trò', 'class' => 'text-center'],
                            ]">
                                <template x-for="user in results" :key="user.id">
                                    <tr class="hover:bg-slate-50 cursor-pointer" @click="toggleSelect(user.id)">
                                        <td class="px-4 py-3 text-center" @click.stop>
                                            <input
                                                type="checkbox"
                                                name="user_ids[]"
                                                :value="user.id"
                                                x-model="selectedIds"
                                                class="h-4 w-4 rounded border-slate-300 text-[#C8102E] focus:ring-[#C8102E]"
                                            >
                                        </td>
                                        <td class="px-4 py-3 text-center font-bold text-slate-800" x-text="'#' + user.id"></td>
                                        <td class="px-4 py-3 font-medium text-slate-800" x-text="user.name"></td>
                                        <td class="px-4 py-3 text-slate-600" x-text="user.email"></td>
                                        <td class="px-4 py-3 text-center">
                                            <x-badge variant="secondary"><span x-text="user.role_text"></span></x-badge>
                                        </td>
                                    </tr>
                                </template>
                            </x-table>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <x-button :href="route('admin.classes.members', $class->id)" variant="outline">Hủy</x-button>
                            <x-button type="submit" variant="primary" x-bind:disabled="selectedIds.length === 0">
                                Thêm
                            </x-button>
                        </div>
                    </form>
                </div>

                {{-- TAB 2: THÊM HÀNG LOẠT (EXCEL) --}}
                <div x-show="tab === 'bulk'" style="display: none;" class="space-y-6">
                    <div class="p-4 rounded-lg border border-dashed border-amber-300 bg-[#FFFDF0] flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">File Excel mẫu (.xlsx)</h3>
                            <p class="text-xs text-slate-500">
                                Hỗ trợ file mẫu gồm cột <code>ma</code>, <code>email</code> hoặc file có các cột <code>name</code>, <code>email</code>, <code>role</code> (tìm tài khoản theo email). Dung lượng tối đa 10MB.
                            </p>
                        </div>
                        <x-button :href="route('admin.classes.members.sample')" variant="outline-primary" size="sm">
                            Tải file Excel mẫu (.xlsx)
                        </x-button>
                    </div>

                    <form action="{{ route('admin.classes.members.preview', $class->id) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3" novalidate>
                        @csrf
                        <div class="flex-1 min-w-[240px]">
                            <x-form-input
                                name="import_file"
                                type="file"
                                label="Chọn file Excel (.xlsx)"
                                accept=".xlsx"
                                :required="true"
                            />
                        </div>
                        <x-button type="submit" variant="primary">Tiếp tục</x-button>
                    </form>

                    @if(session('bulk_error'))
                        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                            {{ session('bulk_error') }}
                        </div>
                    @endif

                    @if(! empty($previewRows))
                        <div class="space-y-4" x-data="{ rows: @js($previewRows) }">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <h4 class="text-sm font-bold text-slate-700">
                                    Danh sách xem trước (<span x-text="rows.length"></span> dòng)
                                </h4>
                                <span class="text-xs text-slate-500">
                                    Có thể chỉnh sửa nhanh mã/email tài khoản hoặc xóa dòng lỗi trước khi nhấn Xác nhận thêm.
                                </span>
                            </div>

                            <x-table :headers="[
                                ['label' => 'STT', 'class' => 'text-center w-14'],
                                ['label' => 'Mã / Email nhập', 'class' => 'text-left w-48'],
                                ['label' => 'Mã TK', 'class' => 'text-center w-20'],
                                ['label' => 'Họ tên', 'class' => 'text-left'],
                                ['label' => 'Vai trò', 'class' => 'text-center'],
                                ['label' => 'Trạng thái tài khoản', 'class' => 'text-center'],
                                ['label' => 'Chi tiết kiểm tra', 'class' => 'text-left'],
                                ['label' => 'Xóa', 'class' => 'text-center w-20'],
                            ]">
                                <template x-for="(row, idx) in rows" :key="idx">
                                    <tr :class="(row.errors && row.errors.length > 0) ? 'bg-red-50 text-red-900' : 'hover:bg-slate-50'">
                                        <td class="px-3 py-2.5 text-center" x-text="idx + 1"></td>
                                        <td class="px-3 py-2.5">
                                            <input
                                                type="text"
                                                x-model="row.lookup"
                                                class="w-full rounded-md border px-2.5 py-1.5 text-sm focus:outline-none focus:ring-2"
                                                :class="(row.errors && row.errors.length > 0) ? 'border-red-400 bg-white focus:ring-red-200' : 'border-slate-300 bg-white focus:border-[#C8102E] focus:ring-red-100'"
                                                placeholder="Mã hoặc email"
                                            >
                                        </td>
                                        <td class="px-3 py-2.5 text-center font-bold text-slate-700" x-text="row.id ? '#' + row.id : '—'"></td>
                                        <td class="px-3 py-2.5">
                                            <div class="font-medium" x-text="row.name"></div>
                                            <div class="text-xs opacity-75" x-text="row.email !== '—' ? row.email : ''"></div>
                                        </td>
                                        <td class="px-3 py-2.5 text-center text-sm" x-text="row.role_text"></td>
                                        <td class="px-3 py-2.5 text-center text-xs font-semibold" x-text="row.account_status"></td>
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

                            <form action="{{ route('admin.classes.members.store_bulk', $class->id) }}" method="POST" class="flex justify-end gap-2">
                                @csrf
                                <input type="hidden" name="verified_data" :value="JSON.stringify(rows)">
                                <x-button :href="route('admin.classes.members', $class->id)" variant="outline">Hủy</x-button>
                                <x-button type="submit" variant="primary" x-bind:disabled="rows.length === 0">
                                    Xác nhận thêm
                                </x-button>
                            </form>
                        </div>
                    @endif
                </div>
            </x-card>
        </div>
    @endif

    {{-- POPUP XÁC NHẬN XÓA THÀNH VIÊN --}}
    <x-confirm-modal name="remove-member" method="DELETE" variant="danger" cancel-text="Hủy" />

    {{-- POPUP CẢNH BÁO MỀM KHI THÊM THÀNH VIÊN --}}
    @if(! empty($softWarnings))
        <div
            x-show="softWarningOpen"
            x-transition.opacity
            x-on:keydown.escape.window="softWarningOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50"
            role="dialog"
            aria-modal="true"
        >
            <div @click.outside="softWarningOpen = false" class="w-full max-w-lg bg-white rounded-xl border border-amber-200 shadow-xl overflow-hidden text-left">
                <div class="px-6 py-4 bg-amber-50 border-b border-amber-200 flex items-center justify-between">
                    <h3 class="text-base font-bold text-amber-900">Cảnh báo vượt ngưỡng lớp học</h3>
                    <button type="button" @click="softWarningOpen = false" class="text-amber-700 hover:text-amber-900">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="px-6 py-5 text-sm text-slate-700 space-y-2">
                    <ul class="list-disc pl-5 space-y-1.5 text-amber-900">
                        @foreach($softWarnings as $warning)
                            <li>{{ $warning }}</li>
                        @endforeach
                    </ul>
                </div>

                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
                    <x-button type="button" variant="outline" size="sm" @click="softWarningOpen = false">
                        Hủy bỏ
                    </x-button>

                    @if($softWarningMode === 'bulk')
                        <form action="{{ route('admin.classes.members.store_bulk', $class->id) }}" method="POST" class="inline">
                            @csrf
                            <input type="hidden" name="confirmed" value="1">
                            <input type="hidden" name="verified_data" value="{{ $pendingVerifiedData }}">
                            <x-button type="submit" variant="warning" size="sm">Xác nhận</x-button>
                        </form>
                    @else
                        <form action="{{ route('admin.classes.members.add_single', $class->id) }}" method="POST" class="inline">
                            @csrf
                            <input type="hidden" name="confirmed" value="1">
                            @foreach((array) $pendingUserIds as $uid)
                                <input type="hidden" name="user_ids[]" value="{{ $uid }}">
                            @endforeach
                            <x-button type="submit" variant="warning" size="sm">Xác nhận</x-button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
