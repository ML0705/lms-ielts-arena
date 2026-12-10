@extends('layouts.app')

@section('title', 'Quản lý khóa học')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h2 class="text-xl font-bold text-[#C8102E]">QUẢN LÝ KHÓA HỌC</h2>
        <x-button :href="route('admin.courses.create')" variant="primary">
            + Tạo khóa học
        </x-button>
    </div>

    {{-- 2 tab: Khóa học đang mở và Khóa học đã ẩn --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
        <a
            href="{{ route('admin.courses.index', array_filter(['tab' => 'open', 'search' => $search !== '' ? $search : null])) }}"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold transition-colors {{ $tab === 'open' ? 'bg-[#C8102E] text-white shadow-sm' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50' }}"
        >
            <span>Khóa học đang mở</span>
            <span class="px-2 py-0.5 text-xs rounded-full {{ $tab === 'open' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                {{ $openCount }}
            </span>
        </a>
        <a
            href="{{ route('admin.courses.index', array_filter(['tab' => 'hidden', 'search' => $search !== '' ? $search : null])) }}"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold transition-colors {{ $tab === 'hidden' ? 'bg-[#C8102E] text-white shadow-sm' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50' }}"
        >
            <span>Khóa học đã ẩn</span>
            <span class="px-2 py-0.5 text-xs rounded-full {{ $tab === 'hidden' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                {{ $hiddenCount }}
            </span>
        </a>
    </div>

    <x-card :padding="false">
        <form method="GET" action="{{ route('admin.courses.index') }}" class="p-4 flex flex-wrap items-center gap-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="flex-1 min-w-[240px]">
                <x-form-input
                    name="search"
                    :value="$search"
                    placeholder="Tìm theo mã, tên hoặc mô tả khóa học..."
                />
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <x-button type="submit" variant="dark">Tìm kiếm</x-button>
                @if($search !== '')
                    <x-button :href="route('admin.courses.index', ['tab' => $tab])" variant="outline">Xóa lọc</x-button>
                @endif
            </div>
        </form>
    </x-card>

    <x-table :headers="[
        ['label' => 'Mã khóa học', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Tên khóa học', 'class' => 'text-left whitespace-nowrap min-w-[220px]'],
        ['label' => 'Mô tả', 'class' => 'text-left whitespace-nowrap min-w-[200px]'],
        ['label' => 'Thời lượng', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Mục tiêu đầu ra', 'class' => 'text-left whitespace-nowrap min-w-[165px]'],
        ['label' => 'Số lớp', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Hành động', 'class' => 'text-center whitespace-nowrap'],
    ]">
        @forelse($courses as $course)
            @php
                $state = $actionStates[$course->id] ?? [
                    'canEdit' => false,
                    'canDelete' => false,
                    'canHide' => false,
                    'canUnhide' => false,
                ];
                $skillParts = [];
                foreach ([
                    'target_listening' => 'L',
                    'target_reading' => 'R',
                    'target_writing' => 'W',
                    'target_speaking' => 'S',
                ] as $field => $short) {
                    if ($course->{$field} !== null) {
                        $skillParts[] = $short . ': ' . number_format((float) $course->{$field}, 1);
                    }
                }
            @endphp
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center whitespace-nowrap font-bold text-slate-700">#{{ $course->id }}</td>
                <td class="px-4 py-3 text-left font-bold text-slate-800 min-w-[220px]">{{ $course->name }}</td>
                <td class="px-4 py-3 text-left text-slate-600 max-w-xs" title="{{ $course->description }}">
                    <span class="block truncate">{{ $course->description ?: '—' }}</span>
                </td>
                <td class="px-4 py-3 text-center whitespace-nowrap">
                    <x-badge variant="secondary">{{ $course->duration ? $course->duration . ' giờ' : '—' }}</x-badge>
                </td>
                <td class="px-4 py-3 text-left">
                    @if($course->output_overall !== null)
                        <div class="flex flex-col items-start gap-1.5">
                            <x-badge variant="primary">Overall {{ number_format((float) $course->output_overall, 1) }}</x-badge>
                            @if(!empty($skillParts))
                                <div class="grid grid-cols-2 gap-x-3 gap-y-0.5 w-fit text-xs text-slate-600">
                                    @foreach($skillParts as $part)
                                        <span class="whitespace-nowrap">{{ $part }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @else
                        <span class="text-xs text-slate-500">{{ $course->output_target ?? 'Chưa thiết lập' }}</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-center whitespace-nowrap">
                    <x-badge variant="info">{{ $course->course_classes_count }} lớp</x-badge>
                </td>
                <td class="px-4 py-3 text-center whitespace-nowrap">
                    <div class="inline-flex items-center justify-center gap-1.5">
                        <x-button :href="route('admin.courses.show', $course->id)" variant="outline-primary" size="xs">
                            Lớp học
                        </x-button>

                        @if($state['canEdit'])
                            <x-button :href="route('admin.courses.edit', $course->id)" variant="outline" size="xs">
                                Sửa
                            </x-button>
                        @endif

                        @if($state['canHide'])
                            <x-button
                                variant="outline-warning"
                                size="xs"
                                @click="$dispatch('open-confirm-modal', {
                                    name: 'hide-course',
                                    action: '{{ route('admin.courses.hide', $course->id) }}',
                                    method: 'PATCH',
                                    title: 'Xác nhận ẩn khóa học',
                                    message: 'Bạn có chắc chắn muốn ẩn khóa học {{ addslashes($course->name) }} không?',
                                    confirmText: 'Đồng ý'
                                })"
                            >Ẩn</x-button>
                        @endif

                        @if($state['canUnhide'])
                            <x-button
                                variant="outline-success"
                                size="xs"
                                @click="$dispatch('open-confirm-modal', {
                                    name: 'unhide-course',
                                    action: '{{ route('admin.courses.unhide', $course->id) }}',
                                    method: 'PATCH',
                                    title: 'Xác nhận bỏ ẩn khóa học',
                                    message: 'Bạn có chắc chắn muốn bỏ ẩn khóa học {{ addslashes($course->name) }} không?',
                                    confirmText: 'Đồng ý'
                                })"
                            >Bỏ ẩn</x-button>
                        @endif

                        @if($state['canDelete'])
                            <x-button
                                variant="outline-danger"
                                size="xs"
                                @click="$dispatch('open-confirm-modal', {
                                    name: 'delete-course',
                                    action: '{{ route('admin.courses.destroy', $course->id) }}',
                                    method: 'DELETE',
                                    title: 'Xác nhận xóa khóa học',
                                    message: 'Bạn có chắc chắn muốn xóa khóa học {{ addslashes($course->name) }} không?',
                                    confirmText: 'Đồng ý'
                                })"
                            >Xóa</x-button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                    {{ $tab === 'hidden' ? 'Chưa có khóa học đã ẩn nào.' : 'Chưa có khóa học đang mở nào.' }}
                </td>
            </tr>
        @endforelse
    </x-table>

    @if($courses->hasPages())
        <div class="mt-4">
            {{ $courses->links() }}
        </div>
    @endif
</div>

<x-confirm-modal name="hide-course" method="PATCH" variant="warning" cancel-text="Hủy" />
<x-confirm-modal name="unhide-course" method="PATCH" variant="success" cancel-text="Hủy" />
<x-confirm-modal name="delete-course" method="DELETE" variant="danger" cancel-text="Hủy" />
@endsection
