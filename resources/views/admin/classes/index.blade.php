@extends('layouts.app')

@section('title', 'Quản lý lớp học')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-[#C8102E]">QUẢN LÝ DANH SÁCH LỚP HỌC</h2>
            @if($selectedCourse)
                <p class="text-sm text-slate-600 mt-0.5">
                    Khóa học: <span class="font-semibold text-slate-800">{{ $selectedCourse->name }}</span>
                </p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-button :href="route('admin.courses.index')" variant="outline" size="md">
                ← Danh sách khóa học
            </x-button>
            <x-button :href="route('admin.classes.create', array_filter(['course_id' => $courseId]))" variant="primary">
                + Tạo lớp học
            </x-button>
        </div>
    </div>

    {{-- 2 tab: Lớp học đang hiển thị và Lớp học đã ẩn --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
        @foreach (['open' => ['Lớp học đang hiển thị', $openCount], 'hidden' => ['Lớp học đã ẩn', $hiddenCount]] as $tabKey => [$tabLabel, $tabCount])
            <a
                href="{{ route('admin.classes.index', array_filter(['tab' => $tabKey, 'course_id' => $courseId, 'search' => $search !== '' ? $search : null])) }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold transition-colors {{ $tab === $tabKey ? 'bg-[#C8102E] text-white shadow-sm' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50' }}"
            >
                <span>{{ $tabLabel }}</span>
                <span class="px-2 py-0.5 text-xs rounded-full {{ $tab === $tabKey ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                    {{ $tabCount }}
                </span>
            </a>
        @endforeach
    </div>

    <x-card :padding="false">
        <form method="GET" action="{{ route('admin.classes.index') }}" class="p-4 flex flex-wrap items-center gap-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="flex-1 min-w-[220px]">
                <x-form-input
                    name="search"
                    :value="$search"
                    placeholder="Tìm theo mã hoặc tên lớp học..."
                />
            </div>

            <div class="w-full sm:w-64">
                <x-form-input name="course_id" type="select">
                    <option value="">-- Tất cả khóa học --</option>
                    @foreach($courses as $course)
                        <option value="{{ $course->id }}" @selected((int) $courseId === (int) $course->id)>
                            {{ $course->name }}
                        </option>
                    @endforeach
                </x-form-input>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <x-button type="submit" variant="dark">Tìm kiếm</x-button>
                @if($search !== '' || $courseId)
                    <x-button :href="route('admin.classes.index', ['tab' => $tab])" variant="outline">Xóa lọc</x-button>
                @endif
            </div>
        </form>
    </x-card>

    <x-table :headers="[
        ['label' => 'STT', 'class' => 'text-center w-14'],
        ['label' => 'Mã lớp học', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Tên lớp học', 'class' => 'text-left min-w-[200px]'],
        ['label' => 'Khóa học', 'class' => 'text-left min-w-[160px]'],
        ['label' => 'Lịch học', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Thời gian lớp học', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Trạng thái', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Sĩ số', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Hành động', 'class' => 'text-center whitespace-nowrap'],
    ]">
        @forelse($classes as $index => $class)
            @php
                $state = $actionStates[$class->id] ?? ['canEdit' => false, 'canDelete' => false, 'canHide' => false, 'canUnhide' => false];
            @endphp
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center">{{ $classes->firstItem() + $index }}</td>
                <td class="px-4 py-3 text-center font-bold text-[#C8102E] whitespace-nowrap">
                    {{ $class->class_code ?? '#' . $class->id }}
                </td>
                <td class="px-4 py-3">
                    <div class="font-semibold text-slate-800">{{ $class->class_name }}</div>
                    @if($class->description)
                        <div class="text-xs text-slate-500 truncate max-w-[200px]" title="{{ $class->description }}">{{ $class->description }}</div>
                    @endif
                </td>
                <td class="px-4 py-3 text-left">
                    <x-badge variant="secondary">{{ $class->course?->name ?? 'Không rõ khóa học' }}</x-badge>
                </td>
                <td class="px-4 py-3 text-center whitespace-nowrap text-xs text-slate-700">
                    @if ($class->studyDaysLabel())
                        <div class="font-semibold text-slate-800">{{ $class->studyDaysLabel() }}</div>
                    @endif
                    @if ($class->timeSlotLabel())
                        <div>{{ $class->timeSlotLabel() }}</div>
                    @endif
                    <div class="text-slate-500">{{ $class->sessions_per_week ? $class->sessions_per_week . ' buổi/tuần' : '—' }}</div>
                </td>
                <td class="px-4 py-3 text-center text-xs text-slate-700 whitespace-nowrap">
                    @if($class->start_date && $class->end_date)
                        <div>{{ $class->start_date->format('d/m/Y') }}</div>
                        <div class="text-slate-400">đến {{ $class->end_date->format('d/m/Y') }}</div>
                    @else
                        <span class="italic text-slate-400">Chưa cập nhật</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-center whitespace-nowrap">
                    <x-badge :status="$class->status" />
                </td>
                <td class="px-4 py-3 text-center whitespace-nowrap">
                    <span class="font-semibold text-slate-800">{{ $class->students_count }}</span>
                    <span class="text-xs text-slate-500">học viên</span>
                </td>
                <td class="px-4 py-3 text-center whitespace-nowrap">
                    <div class="inline-flex items-center justify-center gap-1.5">
                        <x-button :href="route('admin.classes.members', $class->id)" variant="outline-primary" size="xs">Thành viên</x-button>

                        @if($state['canEdit'])
                            <x-button :href="route('admin.classes.edit', $class->id)" variant="outline" size="xs">Sửa</x-button>
                        @endif

                        @if($state['canHide'] ?? false)
                            <x-button
                                variant="outline-warning"
                                size="xs"
                                @click="$dispatch('open-confirm-modal', {
                                    name: 'hide-class',
                                    action: '{{ route('admin.classes.hide', $class->id) }}',
                                    method: 'PATCH',
                                    title: 'Xác nhận ẩn lớp học',
                                    message: 'Bạn có chắc chắn muốn ẩn lớp học {{ addslashes($class->class_name) }} không?',
                                    confirmText: 'Đồng ý'
                                })"
                            >Ẩn</x-button>
                        @endif

                        @if($state['canUnhide'] ?? false)
                            <x-button
                                variant="outline-success"
                                size="xs"
                                @click="$dispatch('open-confirm-modal', {
                                    name: 'unhide-class',
                                    action: '{{ route('admin.classes.unhide', $class->id) }}',
                                    method: 'PATCH',
                                    title: 'Xác nhận bỏ ẩn lớp học',
                                    message: 'Bạn có chắc chắn muốn bỏ ẩn lớp học {{ addslashes($class->class_name) }} không?',
                                    confirmText: 'Đồng ý'
                                })"
                            >Bỏ ẩn</x-button>
                        @endif

                        @if($state['canDelete'])
                            <x-button
                                variant="outline-danger"
                                size="xs"
                                @click="$dispatch('open-confirm-modal', {
                                    name: 'delete-class',
                                    action: '{{ route('admin.classes.destroy', $class->id) }}',
                                    method: 'DELETE',
                                    title: 'Xác nhận xóa lớp học',
                                    message: 'Bạn có chắc chắn muốn xóa lớp học {{ addslashes($class->class_name) }} không?',
                                    confirmText: 'Đồng ý'
                                })"
                            >Xóa</x-button>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9" class="px-4 py-10 text-center text-slate-500">{{ $tab === 'hidden' ? 'Chưa có lớp học đã ẩn nào.' : 'Hệ thống chưa có dữ liệu lớp học nào.' }}</td>
            </tr>
        @endforelse
    </x-table>

    @if($classes->hasPages())
        <div class="mt-4">
            {{ $classes->links() }}
        </div>
    @endif
</div>

<x-confirm-modal name="delete-class" method="DELETE" variant="danger" cancel-text="Hủy" />
<x-confirm-modal name="hide-class" method="PATCH" variant="warning" cancel-text="Hủy" />
<x-confirm-modal name="unhide-class" method="PATCH" variant="success" cancel-text="Hủy" />

@if(session('created_class_id'))
    <div
        x-data="{ open: true }"
        x-show="open"
        x-on:keydown.escape.window="open = false"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50"
        role="dialog"
        aria-modal="true"
    >
        <div @click.outside="open = false" class="w-full max-w-md bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden text-left">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-800">Thêm thành viên vào lớp học</h3>
                <button type="button" @click="open = false" class="text-slate-400 hover:text-slate-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="px-6 py-5 text-sm text-slate-600 space-y-1">
                <p>Bạn có muốn thêm thành viên vào lớp học không?</p>
                @if(session('created_class_name'))
                    <p class="font-semibold text-slate-800">{{ session('created_class_name') }}</p>
                @endif
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
                <x-button type="button" variant="outline" size="sm" @click="open = false">
                    Không
                </x-button>
                <x-button :href="route('admin.classes.members', session('created_class_id'))" variant="primary" size="sm">
                    Có
                </x-button>
            </div>
        </div>
    </div>
@endif
@endsection
