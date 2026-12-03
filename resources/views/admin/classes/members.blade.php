@extends('layouts.app')

@section('title', 'Chi tiết thành viên lớp học')

@section('content')
<div class="space-y-6">
    {{-- CONTAINER 1: DANH SÁCH THÀNH VIÊN LỚP --}}
    <div id="memberListContainer" style="{{ isset($previewMembers) ? 'display: none;' : 'display: block;' }}" class="space-y-6">
        <div>
            <x-button :href="route('admin.classes.index')" variant="outline" size="sm">
                ← Quản lý lớp học - {{ $class->class_name }}
            </x-button>
        </div>

        <h2 class="text-xl font-bold text-[#990000] text-center">CHI TIẾT THÀNH VIÊN LỚP HỌC</h2>

        <x-card>
            <form method="GET" action="{{ route('admin.classes.members', $class->id) }}" class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="w-full sm:w-72">
                        <x-form-input
                            name="search"
                            :value="$search ?? request('search')"
                            placeholder="Tìm theo mã hoặc tên..."
                        />
                    </div>
                    <x-button type="submit" variant="dark">Lọc</x-button>
                    @if(($search ?? request('search')))
                        <x-button :href="route('admin.classes.members', $class->id)" variant="outline">Xóa bộ lọc</x-button>
                    @endif
                </div>

                <x-button type="button" variant="outline-primary" onclick="switchToAction('add')">
                    Thêm thành viên
                </x-button>
            </form>
        </x-card>

        <x-table :headers="[
            ['label' => '#', 'class' => 'text-center w-16'],
            ['label' => 'Mã thành viên', 'class' => 'text-center'],
            ['label' => 'Họ tên', 'class' => 'text-left'],
            ['label' => 'Chức vụ / Vai trò', 'class' => 'text-center'],
            ['label' => 'Hành động', 'class' => 'text-center'],
        ]">
            @forelse($members ?? [] as $index => $member)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 text-center">{{ $index + 1 }}</td>
                    <td class="px-4 py-3 text-center font-bold text-slate-800">{{ $member->id }}</td>
                    <td class="px-4 py-3 font-medium text-slate-800">{{ $member->name }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($member->role === 'teacher')
                            <x-badge variant="danger">{{ $member->role_text }}</x-badge>
                        @elseif($member->role === 'ta')
                            <x-badge variant="warning">{{ $member->role_text }}</x-badge>
                        @else
                            <x-badge variant="info">{{ $member->role_text }}</x-badge>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        <x-confirm-modal
                            :action="route('admin.classes.members.remove', [$class->id, $member->id])"
                            method="DELETE"
                            title="Xác nhận xóa thành viên"
                            message="Bạn có chắc chắn muốn xóa thành viên này khỏi lớp?"
                            confirm-text="Xóa"
                            variant="danger"
                        >
                            <x-slot:trigger>
                                <x-button variant="danger" size="xs">Xóa</x-button>
                            </x-slot:trigger>
                        </x-confirm-modal>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-slate-500">Lớp học hiện chưa có thành viên nào gán vào.</td>
                </tr>
            @endforelse
        </x-table>
    </div>

    {{-- CONTAINER 2: VIEW CHỨC NĂNG THÊM THÀNH VIÊN --}}
    <div id="addMemberContainer" style="{{ isset($previewMembers) ? 'display: block;' : 'display: none;' }}" class="space-y-6">
        <div>
            <x-button type="button" variant="outline" size="sm" onclick="triggerBackWithCheck()">
                ← Quay về danh sách
            </x-button>
        </div>

        <div class="text-center">
            <h2 class="text-xl font-bold text-[#990000]">THÊM THÀNH VIÊN VÀO LỚP</h2>
            <p class="text-sm font-semibold text-slate-500 mt-1">Lớp học: {{ $class->class_name }}</p>
        </div>

        <div class="flex justify-center gap-2">
            <button id="tabSingleBtn" type="button" onclick="switchTab('single')"
                class="px-4 py-2 rounded-lg text-sm font-bold border transition-colors {{ isset($previewMembers) ? 'bg-red-50 text-[#990000] border-red-200' : 'bg-amber-200 text-amber-900 border-amber-400' }}">
                Thêm từng thành viên
            </button>
            <button id="tabBulkBtn" type="button" onclick="switchTab('bulk')"
                class="px-4 py-2 rounded-lg text-sm font-bold border transition-colors {{ isset($previewMembers) ? 'bg-amber-200 text-amber-900 border-amber-400' : 'bg-red-50 text-[#990000] border-red-200' }}">
                Thêm hàng loạt (Excel)
            </button>
        </div>

        {{-- TAB 1: THÊM TỪNG THÀNH VIÊN --}}
        <div id="tabSingleContent" class="max-w-lg mx-auto" style="{{ isset($previewMembers) ? 'display: none;' : 'display: block;' }}">
            <x-card class="bg-amber-50/50">
                <form action="{{ route('admin.classes.members.add_single', $class->id) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="relative">
                        <x-form-input
                            id="singleMemberCode"
                            name="user_id"
                            label="Nhập mã định danh tài khoản"
                            placeholder="Tên hoặc Email để tìm kiếm..."
                            autocomplete="off"
                            :required="true"
                        />
                        <div id="searchSuggestions" class="hidden absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-lg shadow-lg z-50 max-h-60 overflow-y-auto divide-y divide-slate-100"></div>
                    </div>

                    <div class="text-center">
                        <x-button type="submit" variant="primary">Xác nhận thêm</x-button>
                    </div>
                </form>
            </x-card>
        </div>

        {{-- TAB 2: THÊM HÀNG LOẠT --}}
        <div id="tabBulkContent" style="{{ isset($previewMembers) ? 'display: block;' : 'display: none;' }}" class="space-y-6">
            <x-card class="max-w-2xl mx-auto">
                <form action="{{ route('admin.classes.members.preview', $class->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="flex flex-wrap items-end justify-center gap-3">
                        <div class="w-full sm:w-96">
                            <x-form-input
                                name="import_file"
                                type="file"
                                accept=".xlsx, .csv, .txt"
                                :required="true"
                            />
                        </div>
                        <x-button type="submit" variant="primary">Tải lên</x-button>
                    </div>
                    <div class="text-center">
                        <x-button :href="route('admin.classes.members.sample')" variant="outline" size="sm">
                            Tải file Excel mẫu tại đây
                        </x-button>
                    </div>
                </form>
            </x-card>

            @if(isset($previewMembers))
                <div class="space-y-4">
                    <h3 class="text-center text-sm font-bold text-[#990000]">DANH SÁCH THÀNH VIÊN TRONG FILE XEM TRƯỚC</h3>
                    <x-table :headers="[
                        ['label' => '#', 'class' => 'text-center w-14'],
                        ['label' => 'Mã tài khoản', 'class' => 'text-center'],
                        ['label' => 'Họ tên', 'class' => 'text-left'],
                        ['label' => 'Vai trò hệ thống', 'class' => 'text-center'],
                        ['label' => 'Trạng thái kiểm tra', 'class' => 'text-center'],
                    ]">
                        @foreach($previewMembers as $index => $pMem)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 text-center">{{ $index + 1 }}</td>
                                <td class="px-4 py-3 text-center font-bold text-sky-700">{{ $pMem['id'] ?? '' }}</td>
                                <td class="px-4 py-3">{{ $pMem['name'] }}</td>
                                <td class="px-4 py-3 text-center">{{ $pMem['role_text'] }}</td>
                                <td class="px-4 py-3 text-center">
                                    @if($pMem['is_valid'])
                                        <x-badge variant="success">Hợp lệ</x-badge>
                                    @else
                                        <x-badge variant="danger">{{ $pMem['status_text'] }}</x-badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </x-table>

                    <form action="{{ route('admin.classes.members.store_bulk', $class->id) }}" method="POST" class="flex justify-center">
                        @csrf
                        <input type="hidden" name="verified_data" value="{{ json_encode($previewMembers) }}">
                        <x-button type="submit" variant="success" size="lg">Xác nhận lưu vào lớp học</x-button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- MODAL CẢNH BÁO KHI THOÁT --}}
<div id="confirmExitModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-xl w-full max-w-md text-center space-y-5">
        <h3 class="text-base font-bold text-slate-800">Bạn có chắc chắn muốn hủy thao tác và quay lại danh sách?</h3>
        <div class="flex justify-center gap-3">
            <x-button type="button" variant="danger" onclick="forceExit()">Có, Thoát</x-button>
            <x-button type="button" variant="outline" onclick="closeExitModal()">Không</x-button>
        </div>
    </div>
</div>

<script>
    function switchToAction(mode) {
        if (mode === 'add') {
            document.getElementById('memberListContainer').style.display = 'none';
            document.getElementById('addMemberContainer').style.display = 'block';
        } else {
            document.getElementById('addMemberContainer').style.display = 'none';
            document.getElementById('memberListContainer').style.display = 'block';
            window.location.href = "{{ route('admin.classes.members', $class->id) }}";
        }
    }

    function switchTab(tab) {
        const singleBtn = document.getElementById('tabSingleBtn');
        const bulkBtn = document.getElementById('tabBulkBtn');
        const singleContent = document.getElementById('tabSingleContent');
        const bulkContent = document.getElementById('tabBulkContent');

        const activeCls = 'px-4 py-2 rounded-lg text-sm font-bold border transition-colors bg-amber-200 text-amber-900 border-amber-400';
        const idleCls = 'px-4 py-2 rounded-lg text-sm font-bold border transition-colors bg-red-50 text-[#990000] border-red-200';

        if (tab === 'single') {
            singleBtn.className = activeCls;
            bulkBtn.className = idleCls;
            singleContent.style.display = 'block';
            bulkContent.style.display = 'none';
        } else {
            bulkBtn.className = activeCls;
            singleBtn.className = idleCls;
            singleContent.style.display = 'none';
            bulkContent.style.display = 'block';
        }
    }

    function triggerBackWithCheck() {
        const singleInput = document.getElementById('singleMemberCode') ? document.getElementById('singleMemberCode').value.trim() : "";
        if (singleInput !== "") {
            const modal = document.getElementById('confirmExitModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        } else {
            switchToAction('list');
        }
    }

    function closeExitModal() {
        const modal = document.getElementById('confirmExitModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function forceExit() {
        if (document.getElementById('singleMemberCode')) document.getElementById('singleMemberCode').value = "";
        closeExitModal();
        switchToAction('list');
    }

    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('singleMemberCode');
        const suggestionsBox = document.getElementById('searchSuggestions');
        let debounceTimeout = null;

        if (searchInput && suggestionsBox) {
            searchInput.addEventListener('input', function() {
                const query = this.value.trim();
                clearTimeout(debounceTimeout);

                if (query.length < 2) {
                    suggestionsBox.classList.add('hidden');
                    suggestionsBox.innerHTML = '';
                    return;
                }

                debounceTimeout = setTimeout(() => {
                    const searchUrl = "{{ route('admin.classes.search_users', $class->id) }}?q=" + encodeURIComponent(query);

                    fetch(searchUrl)
                        .then(response => response.json())
                        .then(users => {
                            suggestionsBox.innerHTML = '';

                            if (users.length === 0) {
                                suggestionsBox.innerHTML = `<div class="px-3 py-2 text-xs text-slate-500">Không tìm thấy tài khoản thích hợp hoặc đã có trong lớp</div>`;
                                suggestionsBox.classList.remove('hidden');
                                return;
                            }

                            users.forEach(user => {
                                const item = document.createElement('a');
                                item.href = '#';
                                item.className = 'flex items-center justify-between px-3 py-2 hover:bg-slate-50 text-sm';
                                item.innerHTML = `
                                    <div>
                                        <div class="font-semibold text-slate-800">${user.name}</div>
                                        <div class="text-xs text-slate-500">${user.email}</div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-xs">${user.id}</span>
                                `;

                                item.addEventListener('click', function(e) {
                                    e.preventDefault();
                                    searchInput.value = user.id;
                                    suggestionsBox.classList.add('hidden');
                                });

                                suggestionsBox.appendChild(item);
                            });

                            suggestionsBox.classList.remove('hidden');
                        })
                        .catch(error => console.error('Lỗi tìm kiếm:', error));
                }, 300);
            });

            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
                    suggestionsBox.classList.add('hidden');
                }
            });
        }
    });
</script>
@endsection
