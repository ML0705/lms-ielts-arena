@extends('layouts.app')

@section('title', 'Quản lý tài liệu - ' . $class->class_name)

@section('content')
@php
    $allowedLabel = collect($allowedExtensions)->map(fn ($ext) => '.' . $ext)->implode(', ');
    $acceptAttr = $allowedLabel;
    $showArchiveFilter = in_array('zip', $allowedExtensions, true) || in_array('rar', $allowedExtensions, true);
@endphp

<div
    class="space-y-6"
    x-data="{
        tab: @js($errors->any() ? 'upload' : 'list'),
        dragging: false,
        fileItems: [],
        transfer: new DataTransfer(),
        clientError: '',
        allowedExtensions: @js($allowedExtensions),
        maxBytes: {{ $maxSizeMb * 1024 * 1024 }},
        maxMb: {{ $maxSizeMb }},
        allowedLabel: @js($allowedLabel),
        formatBytes(bytes) {
            if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
            return Math.max(bytes / 1024, 0.01).toFixed(2) + ' KB';
        },
        addFiles(fileList) {
            const incoming = Array.from(fileList || []);
            if (incoming.length === 0) return;

            const errors = [];
            for (const file of incoming) {
                const parts = file.name.split('.');
                const ext = parts.length > 1 ? parts.pop().toLowerCase() : '';
                if (!this.allowedExtensions.includes(ext)) {
                    errors.push(file.name + ': không đúng định dạng (Chỉ cho phép: ' + this.allowedLabel + ').');
                    continue;
                }
                if (file.size > this.maxBytes) {
                    errors.push(file.name + ': vượt quá dung lượng cho phép (Tối đa ' + this.maxMb + 'MB/file).');
                    continue;
                }

                const key = file.name + '|' + file.size + '|' + file.lastModified;
                if (this.fileItems.some((item) => item.key === key)) {
                    continue;
                }

                this.transfer.items.add(file);
                this.fileItems.push({
                    key,
                    name: file.name,
                    sizeLabel: this.formatBytes(file.size),
                    title: file.name.replace(/\.[^/.]+$/, '') || file.name,
                });
            }

            if (this.$refs.fileInput) {
                this.$refs.fileInput.files = this.transfer.files;
            }
            this.clientError = errors.join(' ');
        },
        handleFileSelect(event) {
            this.addFiles(event.target.files);
        },
        handleDrop(event) {
            this.dragging = false;
            this.addFiles(event.dataTransfer.files);
        },
        removeFile(index) {
            this.fileItems.splice(index, 1);
            const next = new DataTransfer();
            Array.from(this.transfer.files).forEach((file, i) => {
                if (i !== index) {
                    next.items.add(file);
                }
            });
            this.transfer = next;
            if (this.$refs.fileInput) {
                this.$refs.fileInput.files = this.transfer.files;
            }
        },
        clearAllFiles() {
            this.fileItems = [];
            this.transfer = new DataTransfer();
            this.clientError = '';
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        },
        handleSubmit(event) {
            if (this.fileItems.length === 0) {
                event.preventDefault();
                this.clientError = 'Vui lòng chọn ít nhất 1 file tài liệu để tải lên.';
            }
        }
    }"
>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-slate-800">QUẢN LÝ TÀI LIỆU - {{ $class->class_name }}</h2>
            <p class="text-xs font-semibold text-slate-500 mt-0.5">
                Khóa học: {{ $class->course->name ?? 'N/A' }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                @click="tab = 'list'"
                :class="tab === 'list' ? 'bg-[#990000] text-white border-[#990000]' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50'"
                class="px-4 py-2 rounded-lg text-sm font-semibold border transition-colors"
            >
                Danh sách tài liệu ({{ $stats['total'] ?? 0 }})
            </button>
            <button
                type="button"
                @click="tab = 'upload'"
                :class="tab === 'upload' ? 'bg-[#990000] text-white border-[#990000]' : 'bg-white text-[#990000] border-[#990000] hover:bg-red-50'"
                class="px-4 py-2 rounded-lg text-sm font-semibold border transition-colors"
            >
                Upload tài liệu
            </button>
        </div>
    </div>

    {{-- Tab 1: Danh sách tài liệu --}}
    <div x-show="tab === 'list'" class="space-y-5">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-4 border border-red-200 bg-red-50 rounded-xl shadow-sm">
                <div class="text-[11px] font-bold uppercase text-slate-500">Tài liệu PDF</div>
                <div class="text-2xl font-extrabold text-red-700 mt-1">{{ $stats['pdf'] ?? 0 }}</div>
            </div>
            <div class="p-4 border border-sky-200 bg-sky-50 rounded-xl shadow-sm">
                <div class="text-[11px] font-bold uppercase text-slate-500">Tài liệu Word</div>
                <div class="text-2xl font-extrabold text-sky-700 mt-1">{{ $stats['word'] ?? 0 }}</div>
            </div>
            <div class="p-4 border border-emerald-200 bg-emerald-50 rounded-xl shadow-sm">
                <div class="text-[11px] font-bold uppercase text-slate-500">Tài liệu Excel</div>
                <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $stats['excel'] ?? 0 }}</div>
            </div>
            <div class="p-4 border border-amber-200 bg-amber-50 rounded-xl shadow-sm">
                <div class="text-[11px] font-bold uppercase text-slate-500">Tài liệu PowerPoint</div>
                <div class="text-2xl font-extrabold text-amber-700 mt-1">{{ $stats['ppt'] ?? 0 }}</div>
            </div>
        </div>

        <x-card>
            <form action="{{ route('teacher.materials.index', $class->id) }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-5">
                    <x-form-input name="search" :value="$search" placeholder="Nhập tên tài liệu cần tìm..." />
                </div>
                <div class="md:col-span-4">
                    <x-form-input name="type" type="select">
                        <option value="">-- Tất cả định dạng tệp --</option>
                        <option value="pdf" @selected($filterType === 'pdf')>Tệp tin PDF (.pdf)</option>
                        <option value="word" @selected($filterType === 'word')>Văn bản Word (.doc, .docx)</option>
                        <option value="excel" @selected($filterType === 'excel')>Bảng tính Excel (.xls, .xlsx)</option>
                        <option value="ppt" @selected(in_array($filterType, ['ppt', 'powerpoint'], true))>Trình chiếu PowerPoint (.ppt, .pptx)</option>
                        @if($showArchiveFilter)
                            <option value="archive" @selected($filterType === 'archive')>Tệp nén (.zip, .rar)</option>
                        @endif
                    </x-form-input>
                </div>
                <div class="md:col-span-3 flex gap-2">
                    <x-button type="submit" variant="primary" class="flex-1">Lọc kết quả</x-button>
                    @if($search !== '' || $filterType !== '')
                        <x-button :href="route('teacher.materials.index', $class->id)" variant="outline">Đặt lại</x-button>
                    @endif
                </div>
            </form>
        </x-card>

        <x-table :headers="[
            ['label' => 'STT', 'class' => 'text-center w-16'],
            ['label' => 'Tên tài liệu', 'class' => 'text-left'],
            ['label' => 'Loại tài liệu', 'class' => 'text-center'],
            ['label' => 'Dung lượng', 'class' => 'text-center'],
            ['label' => 'Ngày đăng tải', 'class' => 'text-center'],
            ['label' => 'Người đăng', 'class' => 'text-center'],
            ['label' => 'Hành động', 'class' => 'text-center'],
        ]">
            @forelse ($materials as $index => $material)
                @php
                    $ext = strtolower(pathinfo((string) $material->file_path, PATHINFO_EXTENSION));
                    $variant = 'secondary';
                    $typeName = strtoupper($ext);
                    if ($ext === 'pdf') { $variant = 'danger'; $typeName = 'PDF'; }
                    elseif (in_array($ext, ['doc', 'docx'], true)) { $variant = 'info'; $typeName = 'Word'; }
                    elseif (in_array($ext, ['ppt', 'pptx'], true)) { $variant = 'warning'; $typeName = 'PowerPoint'; }
                    elseif (in_array($ext, ['xls', 'xlsx'], true)) { $variant = 'success'; $typeName = 'Excel'; }
                @endphp
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 text-center">
                        {{ $materials->firstItem() ? ($materials->firstItem() + $index) : ($index + 1) }}
                    </td>
                    <td class="px-4 py-3 font-semibold text-slate-800">{{ $material->title }}</td>
                    <td class="px-4 py-3 text-center">
                        <x-badge :variant="$variant">{{ $typeName }}</x-badge>
                    </td>
                    <td class="px-4 py-3 text-center font-mono text-xs text-slate-600">
                        {{ $material->file_size_label ?? '--' }}
                    </td>
                    <td class="px-4 py-3 text-center text-xs text-slate-600">
                        {{ $material->created_at?->format('d/m/Y H:i') }}
                    </td>
                    <td class="px-4 py-3 text-center">
                        <x-badge variant="secondary">{{ $material->user?->name ?? 'N/A' }}</x-badge>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <div class="inline-flex items-center gap-2">
                            <x-button :href="route('files.material', $material)" variant="outline-success" size="xs">
                                Download tài liệu
                            </x-button>

                            @can('delete', $material)
                                <x-button
                                    type="button"
                                    variant="outline-danger"
                                    size="xs"
                                    data-action="{{ route('teacher.materials.destroy', $material->id) }}"
                                    data-title="{{ $material->title }}"
                                    @click="$dispatch('open-confirm-modal', {
                                        name: 'delete-material',
                                        action: $el.dataset.action,
                                        title: 'Xác nhận xóa tài liệu',
                                        message: 'Bạn có chắc chắn muốn xóa tài liệu &quot;' + $el.dataset.title + '&quot;?'
                                    })"
                                >
                                    Xóa
                                </x-button>
                            @else
                                <x-button
                                    type="button"
                                    variant="outline-danger"
                                    size="xs"
                                    disabled
                                    title="Chỉ giáo viên tải lên mới được xóa tài liệu này"
                                >
                                    Xóa
                                </x-button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                        Chưa có tài liệu nào trong lớp học này.
                    </td>
                </tr>
            @endforelse
        </x-table>

        @if ($materials->hasPages())
            <div class="mt-4">
                {{ $materials->links() }}
            </div>
        @endif

        <x-confirm-modal
            name="delete-material"
            method="DELETE"
            confirm-text="Đồng ý"
            cancel-text="Hủy"
            variant="danger"
        >
            <x-slot:hidden>
                <input type="hidden" name="search" value="{{ $search }}">
                <input type="hidden" name="type" value="{{ $filterType }}">
            </x-slot:hidden>
        </x-confirm-modal>
    </div>

    {{-- Tab 2: Upload tài liệu --}}
    <div x-show="tab === 'upload'" style="display: none;" class="max-w-2xl">
        <x-card title="UPLOAD TÀI LIỆU MỚI" subtitle="Có thể chọn hoặc kéo thả nhiều file tài liệu trong 1 lần để chia sẻ cho lớp" :accent="true">
            <form
                action="{{ route('teacher.materials.store') }}"
                method="POST"
                enctype="multipart/form-data"
                class="space-y-5"
                @submit="handleSubmit($event)"
            >
                @csrf
                <input type="hidden" name="class_id" value="{{ $class->id }}">
                <input type="hidden" name="search" value="{{ $search }}">
                <input type="hidden" name="type" value="{{ $filterType }}">

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                        Danh sách tệp tài liệu <span class="text-red-600">*</span>
                    </label>

                    <input
                        type="file"
                        name="files[]"
                        x-ref="fileInput"
                        multiple
                        accept="{{ $acceptAttr }}"
                        class="hidden"
                        @change="handleFileSelect($event)"
                    >

                    <div
                        @dragover.prevent="dragging = true"
                        @dragleave.prevent="dragging = false"
                        @drop.prevent="handleDrop($event)"
                        :class="{
                            'border-emerald-500 bg-emerald-50': fileItems.length > 0 && !clientError,
                            'border-[#990000] bg-red-50': dragging || clientError,
                            'border-slate-300 bg-slate-50 hover:border-slate-400': fileItems.length === 0 && !dragging && !clientError
                        }"
                        class="rounded-xl border-2 border-dashed p-6 transition-colors"
                    >
                        <template x-if="fileItems.length === 0">
                            <div class="space-y-3 text-center">
                                <p class="text-sm font-medium text-slate-700">
                                    Kéo thả một hoặc nhiều file vào đây, hoặc nhấn nút bên dưới để chọn file
                                </p>
                                <x-button type="button" variant="outline-primary" size="sm" @click="$refs.fileInput.click()">
                                    Upload tài liệu
                                </x-button>
                                <p class="text-xs text-slate-500">
                                    Hỗ trợ: {{ $allowedLabel }} (Tối đa {{ $maxSizeMb }}MB/file)
                                </p>
                            </div>
                        </template>

                        <template x-if="fileItems.length > 0">
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-emerald-200">
                                    <span class="text-xs font-bold text-emerald-800">
                                        Đã chọn <span x-text="fileItems.length"></span> file hợp lệ
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <x-button type="button" variant="outline-primary" size="xs" @click="$refs.fileInput.click()">
                                            Chọn thêm file
                                        </x-button>
                                        <x-button type="button" variant="outline-danger" size="xs" @click="clearAllFiles()">
                                            Xóa tất cả
                                        </x-button>
                                    </div>
                                </div>

                                <div class="space-y-2.5">
                                    <template x-for="(item, index) in fileItems" :key="item.key">
                                        <div class="rounded-lg border border-emerald-200 bg-white p-3 space-y-2">
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="min-w-0 text-xs">
                                                    <span class="font-semibold text-slate-800 break-all" x-text="item.name"></span>
                                                    <span class="text-slate-500 ml-1">(<span x-text="item.sizeLabel"></span>)</span>
                                                </div>
                                                <x-button type="button" variant="outline-danger" size="xs" @click="removeFile(index)">
                                                    Xóa file
                                                </x-button>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-slate-600 mb-1">
                                                    Tiêu đề tài liệu <span class="text-red-600">*</span>
                                                </label>
                                                <input
                                                    type="text"
                                                    name="titles[]"
                                                    x-model="item.title"
                                                    required
                                                    maxlength="255"
                                                    placeholder="Nhập tiêu đề hiển thị cho tài liệu..."
                                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-800 shadow-sm focus:border-[#990000] focus:outline-none focus:ring-2 focus:ring-red-100"
                                                >
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <p x-show="clientError" x-text="clientError" class="mt-2 text-xs font-medium text-red-600" style="display: none;"></p>

                    @if ($errors->has('files') || $errors->has('files.*') || $errors->has('file') || $errors->has('titles.*'))
                        <div class="mt-2 space-y-1">
                            @foreach ($errors->get('files') as $msg)
                                <p class="text-xs font-medium text-red-600">{{ $msg }}</p>
                            @endforeach
                            @foreach ($errors->get('files.*') as $messages)
                                @foreach ((array) $messages as $msg)
                                    <p class="text-xs font-medium text-red-600">{{ $msg }}</p>
                                @endforeach
                            @endforeach
                            @foreach ($errors->get('file') as $msg)
                                <p class="text-xs font-medium text-red-600">{{ $msg }}</p>
                            @endforeach
                            @foreach ($errors->get('titles.*') as $messages)
                                @foreach ((array) $messages as $msg)
                                    <p class="text-xs font-medium text-red-600">{{ $msg }}</p>
                                @endforeach
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <x-button type="submit" variant="primary">Xác nhận upload</x-button>
                    <x-button type="button" variant="outline" @click="tab = 'list'">Hủy</x-button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection
