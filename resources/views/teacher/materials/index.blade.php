@extends('layouts.app')

@section('title', 'Giảng viên - Kho tài liệu')

@section('content')
@if(!$class)
    <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 text-center">
        Vui lòng chọn một lớp học từ danh sách để quản lý tài liệu.
    </div>
@else
    <div class="space-y-6" x-data="{ tab: 'list' }">
        <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
            <button type="button" @click="tab = 'list'"
                :class="tab === 'list' ? 'bg-amber-200 text-amber-900 border-amber-400' : 'bg-red-50 text-[#990000] border-red-200'"
                class="px-4 py-2 rounded-lg text-sm font-bold border transition-colors">
                Danh sách tài liệu hiện có ({{ $stats['total'] ?? 0 }})
            </button>
            <button type="button" @click="tab = 'upload'"
                :class="tab === 'upload' ? 'bg-amber-200 text-amber-900 border-amber-400' : 'bg-red-50 text-[#990000] border-red-200'"
                class="px-4 py-2 rounded-lg text-sm font-bold border transition-colors">
                Tải lên tài liệu mới
            </button>
        </div>

        {{-- Danh sách tài liệu --}}
        <div x-show="tab === 'list'" class="space-y-4">
            <x-table :headers="[
                ['label' => 'STT', 'class' => 'text-center w-16'],
                ['label' => 'Tên tài liệu', 'class' => 'text-left'],
                ['label' => 'Loại tài liệu', 'class' => 'text-center'],
                ['label' => 'Ngày đăng tải', 'class' => 'text-center'],
                ['label' => 'Người đăng', 'class' => 'text-center'],
                ['label' => 'Hành động', 'class' => 'text-center'],
            ]">
                @forelse (($materials ?? []) as $index => $material)
                    @php
                        $ext = strtolower(pathinfo($material->file_path, PATHINFO_EXTENSION));
                        $variant = 'secondary';
                        $typeName = strtoupper($ext);
                        if ($ext === 'pdf') { $variant = 'danger'; $typeName = 'PDF'; }
                        elseif (in_array($ext, ['doc', 'docx'])) { $variant = 'info'; $typeName = 'Word'; }
                        elseif (in_array($ext, ['ppt', 'pptx'])) { $variant = 'warning'; $typeName = 'PowerPoint'; }
                        elseif (in_array($ext, ['xls', 'xlsx'])) { $variant = 'success'; $typeName = 'Excel'; }
                    @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 text-center">
                            {{ method_exists($materials, 'firstItem') ? ($materials->firstItem() + $index) : ($index + 1) }}
                        </td>
                        <td class="px-4 py-3 font-semibold text-slate-800">{{ $material->title }}</td>
                        <td class="px-4 py-3 text-center">
                            <x-badge :variant="$variant">{{ $typeName }}</x-badge>
                        </td>
                        <td class="px-4 py-3 text-center">{{ $material->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3 text-center">
                            <x-badge variant="secondary">{{ $material->user ? $material->user->name : 'N/A' }}</x-badge>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="inline-flex items-center gap-3 text-xs font-semibold">
                                <a href="{{ route('files.material', $material) }}" target="_blank" class="text-sky-600 hover:underline">Chi tiết</a>
                                <span class="text-slate-300">|</span>
                                <a href="{{ route('teacher.materials.download', $material->id) }}" class="text-emerald-600 hover:underline">Tải xuống</a>
                                <span class="text-slate-300">|</span>
                                <x-confirm-modal
                                    :action="route('teacher.materials.destroy', $material->id)"
                                    method="DELETE"
                                    title="Xác nhận xóa tài liệu"
                                    message="Bạn có chắc chắn muốn xóa tài liệu này?"
                                    confirm-text="Xóa"
                                    variant="danger"
                                >
                                    <x-slot:hidden>
                                        <input type="hidden" name="search" value="{{ $search }}">
                                        <input type="hidden" name="type" value="{{ $filterType }}">
                                    </x-slot:hidden>
                                    <x-slot:trigger>
                                        <button type="button" class="text-red-600 hover:underline font-semibold">Xóa</button>
                                    </x-slot:trigger>
                                </x-confirm-modal>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">Chưa có tài liệu nào trong lớp học này.</td>
                    </tr>
                @endforelse
            </x-table>

            @if(method_exists($materials, 'links'))
                <div class="mt-4">
                    {{ $materials->links() }}
                </div>
            @endif
        </div>

        {{-- Form tải lên tài liệu mới --}}
        <div x-show="tab === 'upload'" style="display: none;" class="max-w-xl">
            <x-card title="THÊM TÀI LIỆU CHO LỚP HỌC" class="bg-[#FFFDF0]">
                <form action="{{ route('teacher.materials.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" name="class_id" value="{{ $class->id }}">
                    <input type="hidden" name="search" value="{{ $search }}">
                    <input type="hidden" name="type" value="{{ $filterType }}">

                    <x-form-input
                        name="title"
                        label="Tiêu đề hiển thị"
                        placeholder="Ví dụ: Đề cương ôn tập kỹ năng Nói..."
                        :required="true"
                    />

                    <x-form-input
                        name="file"
                        type="file"
                        label="Chọn tệp tài liệu"
                        help="Hỗ trợ: PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX (Tối đa 20MB)"
                        :required="true"
                    />

                    <x-button type="submit" variant="primary">Xác nhận tải lên</x-button>
                </form>
            </x-card>
        </div>
    </div>
@endif
@endsection
