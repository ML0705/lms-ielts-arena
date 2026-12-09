@extends('layouts.app')

@section('title', 'Học viên - Kho tài liệu lớp học')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-lg font-bold text-slate-800">KHO TÀI LIỆU HỌC TẬP - {{ $class->class_name }}</h2>
        <p class="text-xs font-semibold text-slate-500 mt-0.5">Khóa học: {{ $class->course->name ?? 'N/A' }}</p>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 border border-red-200 bg-red-50 rounded-xl shadow-sm">
            <div class="text-[11px] font-bold uppercase text-slate-500">Định dạng PDF</div>
            <div class="text-2xl font-extrabold text-red-700 mt-1">{{ $stats['pdf'] ?? 0 }}</div>
        </div>
        <div class="p-4 border border-sky-200 bg-sky-50 rounded-xl shadow-sm">
            <div class="text-[11px] font-bold uppercase text-slate-500">Định dạng Word</div>
            <div class="text-2xl font-extrabold text-sky-700 mt-1">{{ $stats['word'] ?? 0 }}</div>
        </div>
        <div class="p-4 border border-emerald-200 bg-emerald-50 rounded-xl shadow-sm">
            <div class="text-[11px] font-bold uppercase text-slate-500">Định dạng Excel</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $stats['excel'] ?? 0 }}</div>
        </div>
        <div class="p-4 border border-amber-200 bg-amber-50 rounded-xl shadow-sm">
            <div class="text-[11px] font-bold uppercase text-slate-500">Định dạng PowerPoint</div>
            <div class="text-2xl font-extrabold text-amber-700 mt-1">{{ $stats['ppt'] ?? 0 }}</div>
        </div>
    </div>

    <x-card>
        <form action="{{ route('student.classes.materials', $class->id) }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
            <div class="md:col-span-5">
                <x-form-input name="search" :value="$search" placeholder="Nhập từ khóa tìm kiếm tài liệu..." />
            </div>
            <div class="md:col-span-4">
                <x-form-input name="type" type="select">
                    <option value="">-- Tất cả định dạng tệp --</option>
                    <option value="pdf" @selected($filterType === 'pdf')>Tệp tin PDF (.pdf)</option>
                    <option value="word" @selected($filterType === 'word')>Văn bản Word (.doc, .docx)</option>
                    <option value="excel" @selected($filterType === 'excel')>Bảng tính Excel (.xls, .xlsx)</option>
                    <option value="ppt" @selected(in_array($filterType, ['ppt', 'powerpoint'], true))>Trình chiếu PowerPoint (.ppt, .pptx)</option>
                    @if(!empty($showArchiveFilter))
                        <option value="archive" @selected($filterType === 'archive')>Tệp nén (.zip, .rar)</option>
                    @endif
                </x-form-input>
            </div>
            <div class="md:col-span-3 flex gap-2">
                <x-button type="submit" variant="primary" class="flex-1">Lọc kết quả</x-button>
                @if($search !== '' || $filterType !== '')
                    <x-button :href="route('student.classes.materials', $class->id)" variant="outline">Đặt lại</x-button>
                @endif
            </div>
        </form>
    </x-card>

    <x-table :headers="[
        ['label' => 'STT', 'class' => 'text-center w-16'],
        ['label' => 'Tiêu đề tài liệu học tập', 'class' => 'text-left'],
        ['label' => 'Định dạng', 'class' => 'text-center'],
        ['label' => 'Dung lượng', 'class' => 'text-center'],
        ['label' => 'Người đăng', 'class' => 'text-center'],
        ['label' => 'Ngày đăng tải', 'class' => 'text-center'],
        ['label' => 'Hành động', 'class' => 'text-center'],
    ]">
        @forelse($materials as $index => $material)
            @php
                $ext = strtolower(pathinfo((string) $material->file_path, PATHINFO_EXTENSION));
                $variant = 'secondary';
                if ($ext === 'pdf') { $variant = 'danger'; }
                elseif (in_array($ext, ['doc', 'docx'], true)) { $variant = 'info'; }
                elseif (in_array($ext, ['xls', 'xlsx'], true)) { $variant = 'success'; }
                elseif (in_array($ext, ['ppt', 'pptx'], true)) { $variant = 'warning'; }
            @endphp
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center font-mono font-bold text-slate-500">
                    {{ $materials->firstItem() ? ($materials->firstItem() + $index) : ($index + 1) }}
                </td>
                <td class="px-4 py-3">
                    <div class="font-semibold text-slate-800">{{ $material->title }}</div>
                </td>
                <td class="px-4 py-3 text-center">
                    <x-badge :variant="$variant">.{{ strtoupper($ext) }}</x-badge>
                </td>
                <td class="px-4 py-3 text-center font-mono text-xs text-slate-600">
                    {{ $material->file_size_label ?? '--' }}
                </td>
                <td class="px-4 py-3 text-center">
                    <x-badge variant="secondary">{{ $material->user?->name ?? 'N/A' }}</x-badge>
                </td>
                <td class="px-4 py-3 text-center font-mono text-xs text-slate-500">
                    {{ $material->created_at?->format('d/m/Y H:i') }}
                </td>
                <td class="px-4 py-3 text-center">
                    <x-button :href="route('files.material', $material)" variant="outline-success" size="xs">
                        Download tài liệu
                    </x-button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                    Không tìm thấy tài liệu học tập nào trong lớp học này.
                </td>
            </tr>
        @endforelse
    </x-table>

    @if($materials->hasPages())
        <div class="mt-4">
            {{ $materials->links() }}
        </div>
    @endif
</div>
@endsection
