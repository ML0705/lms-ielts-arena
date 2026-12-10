@extends('layouts.app')

@section('title', 'Ngân hàng đề')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-800">NGÂN HÀNG ĐỀ THI</h2>
            <p class="text-xs font-semibold text-slate-500 mt-0.5">
                Ngân hàng đề dùng chung — Tổng số bài tập: {{ $exams->total() }}
            </p>
        </div>
        <x-button :href="route('teacher.exams.create')" variant="primary" size="md">
            + Thêm bài tập
        </x-button>
    </div>

    <x-card>
        <form action="{{ route('teacher.exams.index') }}" method="GET" class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[240px]">
                <x-form-input
                    name="search"
                    label="Tìm kiếm bài tập"
                    :value="$search"
                    placeholder="Nhập mã bài tập (VD: BT0001) hoặc tên bài tập..."
                />
            </div>
            <div class="flex items-center gap-2">
                <x-button type="submit" variant="primary" size="md">Tìm kiếm</x-button>
                @if ($search !== '')
                    <x-button :href="route('teacher.exams.index')" variant="outline" size="md">Đặt lại</x-button>
                @endif
            </div>
        </form>
    </x-card>

    <x-table :headers="[
        ['label' => 'Mã bài tập', 'class' => 'text-center w-28'],
        ['label' => 'Tên bài tập', 'class' => 'text-left'],
        ['label' => 'Quy mô', 'class' => 'text-center'],
        ['label' => 'Người tạo', 'class' => 'text-center'],
        ['label' => 'Trạng thái giao', 'class' => 'text-center'],
        ['label' => 'Ngày tạo', 'class' => 'text-center'],
        ['label' => 'Hành động', 'class' => 'text-center'],
    ]">
        @forelse ($exams as $exam)
            @php
                $examCode = 'BT' . str_pad((string) $exam->id, 4, '0', STR_PAD_LEFT);
                $isCreator = (int) $exam->user_id === (int) Auth::id();
                $isAssigned = $exam->distributions_count > 0;
                $canModify = $isCreator && ! $isAssigned;
                $disabledReason = $isAssigned
                    ? 'Bài tập đã giao, không thể sửa/xóa'
                    : 'Chỉ người tạo mới có thể sửa/xóa bài tập này';
            @endphp
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center font-mono text-xs font-bold text-[#C8102E]">
                    {{ $examCode }}
                </td>
                <td class="px-4 py-3">
                    <div class="font-bold text-slate-800">{{ $exam->title }}</div>
                    @if ($exam->description)
                        <div class="text-xs text-slate-500 line-clamp-1 mt-0.5">{{ $exam->description }}</div>
                    @endif
                </td>
                <td class="px-4 py-3 text-center">
                    <div class="inline-flex flex-wrap justify-center gap-1">
                        <x-badge variant="secondary">{{ $exam->passages_count }} đoạn</x-badge>
                        <x-badge variant="info">{{ $exam->questions_count }} câu</x-badge>
                    </div>
                </td>
                <td class="px-4 py-3 text-center text-xs font-medium text-slate-700">
                    {{ $exam->user->name ?? 'Giáo viên' }}
                </td>
                <td class="px-4 py-3 text-center">
                    @if ($isAssigned)
                        <x-badge variant="success">Đã giao ({{ $exam->distributions_count }})</x-badge>
                    @else
                        <x-badge variant="secondary">Chưa giao</x-badge>
                    @endif
                </td>
                <td class="px-4 py-3 text-center text-xs text-slate-600">
                    {{ $exam->created_at?->format('d/m/Y H:i') }}
                </td>
                <td class="px-4 py-3 text-center">
                    <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                        <x-button :href="route('teacher.assignments.assign', $exam->id)" variant="outline-success" size="xs">
                            Giao bài
                        </x-button>

                        <div x-data="{ openDownload: false }" class="relative inline-block text-left">
                            <x-button type="button" variant="outline-primary" size="xs" @click="openDownload = !openDownload">
                                Tải đề ▾
                            </x-button>
                            <div
                                x-show="openDownload"
                                @click.outside="openDownload = false"
                                style="display: none;"
                                class="absolute right-0 z-20 mt-1 w-40 rounded-lg border border-slate-200 bg-white py-1 shadow-lg text-left"
                            >
                                <a
                                    href="{{ route('teacher.exams.download', [$exam->id, 'de']) }}"
                                    class="block px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-red-50 hover:text-[#C8102E]"
                                >
                                    Tải đề (PDF)
                                </a>
                                <a
                                    href="{{ route('teacher.exams.download', [$exam->id, 'dap-an']) }}"
                                    class="block px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-red-50 hover:text-[#C8102E]"
                                >
                                    Tải đáp án (PDF)
                                </a>
                            </div>
                        </div>

                        <x-button :href="route('teacher.exams.show', $exam->id)" variant="outline" size="xs">
                            Chi tiết
                        </x-button>

                        @if ($canModify)
                            <x-button :href="route('teacher.exams.edit', $exam->id)" variant="outline-warning" size="xs">
                                Sửa
                            </x-button>
                            <x-button
                                type="button"
                                variant="outline-danger"
                                size="xs"
                                data-action="{{ route('teacher.exams.destroy', $exam->id) }}"
                                data-title="{{ $exam->title }}"
                                @click="$dispatch('open-confirm-modal', {
                                    name: 'delete-exam',
                                    action: $el.dataset.action,
                                    title: 'Xác nhận xóa bài tập',
                                    message: 'Bạn có chắc chắn muốn xóa bài tập ' + $el.dataset.title + ' không? Hành động này không thể hoàn tác'
                                })"
                            >
                                Xóa
                            </x-button>
                        @else
                            <span class="relative group inline-block" title="{{ $disabledReason }}">
                                <x-button type="button" variant="outline-warning" size="xs" disabled aria-disabled="true">
                                    Sửa
                                </x-button>
                                <span class="pointer-events-none hidden group-hover:block absolute bottom-full left-1/2 -translate-x-1/2 mb-1.5 w-56 rounded-md bg-slate-800 px-2.5 py-1.5 text-[11px] font-medium text-white shadow-lg z-30">
                                    {{ $disabledReason }}
                                </span>
                            </span>

                            <span class="relative group inline-block" title="{{ $disabledReason }}">
                                <x-button type="button" variant="outline-danger" size="xs" disabled aria-disabled="true">
                                    Xóa
                                </x-button>
                                <span class="pointer-events-none hidden group-hover:block absolute bottom-full left-1/2 -translate-x-1/2 mb-1.5 w-56 rounded-md bg-slate-800 px-2.5 py-1.5 text-[11px] font-medium text-white shadow-lg z-30">
                                    {{ $disabledReason }}
                                </span>
                            </span>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                    Ngân hàng đề hiện chưa có bài tập nào.
                </td>
            </tr>
        @endforelse
    </x-table>

    @if ($exams->hasPages())
        <div class="mt-4">
            {{ $exams->links() }}
        </div>
    @endif

    <x-confirm-modal
        name="delete-exam"
        method="DELETE"
        confirm-text="Đồng ý"
        cancel-text="Hủy"
        variant="danger"
    />
</div>
@endsection
