@extends('layouts.app')

@section('title', 'Thông tin lớp học - ' . $class->class_name)

@section('content')
<div class="space-y-6">
    <x-card title="Lớp học">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <div class="text-xs font-bold text-[#A00D25] mb-1">Khóa học</div>
                <div class="rounded-lg border border-amber-300 bg-amber-50/70 px-3 py-2 text-sm text-slate-800">
                    {{ $class->course->name ?? 'Chưa xếp khóa' }}
                </div>
            </div>
            <div>
                <div class="text-xs font-bold text-[#A00D25] mb-1">Tên lớp học</div>
                <div class="rounded-lg border border-amber-300 bg-amber-50/70 px-3 py-2 text-sm text-slate-800">
                    {{ $class->class_name ?? 'N/A' }}
                </div>
            </div>
            <div>
                <div class="text-xs font-bold text-[#A00D25] mb-1">Phòng học</div>
                <div class="rounded-lg border border-amber-300 bg-amber-50/70 px-3 py-2 text-sm text-slate-800">
                    {{ $class->room ?? 'Chưa xếp phòng' }}
                </div>
            </div>
            <div>
                <div class="text-xs font-bold text-[#A00D25] mb-1">Trạng thái</div>
                <div class="rounded-lg border border-amber-300 bg-amber-50/70 px-3 py-2 text-sm text-slate-800">
                    {{ in_array($class->status, ['Đang mở', 'Đang diễn ra'], true) ? 'Đang hoạt động' : 'Kết thúc' }}
                </div>
            </div>
        </div>
    </x-card>

    <div class="space-y-2">
        <h3 class="text-base font-bold text-slate-800">Thông tin Nhân sự</h3>
        <x-table :headers="[
            ['label' => 'STT', 'class' => 'text-center w-16'],
            ['label' => 'Mã nhân sự', 'class' => 'text-center'],
            ['label' => 'Họ tên', 'class' => 'text-left'],
            ['label' => 'Chức vụ', 'class' => 'text-center'],
        ]">
            @forelse($class->users as $index => $staff)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 text-center">{{ $index + 1 }}</td>
                    <td class="px-4 py-3 text-center">{{ $staff->id }}</td>
                    <td class="px-4 py-3 font-medium text-slate-800">{{ $staff->name }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($staff->role === 'teacher')
                            Giảng viên
                        @elseif($staff->role === 'ta')
                            Trợ lý lớp học
                        @else
                            Nhân sự quản lý
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="px-4 py-6 text-center text-slate-500">Chưa có nhân sự nào được gán vào lớp này.</td>
                </tr>
            @endforelse
        </x-table>
    </div>

    <x-card title="Mục tiêu đầu ra">
        <div class="p-4 border border-dashed border-amber-300 rounded-lg bg-slate-50 text-sm text-slate-700 leading-relaxed">
            {!! nl2br(e($class->course->output_target ?? 'Chưa cập nhật mục tiêu đầu ra cho khóa học này.')) !!}
        </div>
    </x-card>
</div>
@endsection
