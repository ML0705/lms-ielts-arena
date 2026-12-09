@extends('layouts.app')
{{-- [M2 - Người 2] 2.1.16 Học viên của lớp: Bảo lưu / Hủy / Test lại. View chỉ hiển thị, không truy vấn. --}}

@section('title', 'Học viên của lớp - TA')

@section('content')
<div class="space-y-4">
    <h2 class="text-lg font-bold text-slate-800">HỌC VIÊN CỦA LỚP - {{ $class->class_name }}</h2>

    <x-table :headers="[
        ['label' => 'Mã học viên', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Họ tên', 'class' => 'text-left whitespace-nowrap'],
        ['label' => 'Email', 'class' => 'text-left whitespace-nowrap'],
        ['label' => 'Trạng thái', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Ngày bảo lưu', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Ngày tiếp tục học', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Điểm test lại (Overall)', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Hành động', 'class' => 'text-right whitespace-nowrap'],
    ]">
        @forelse ($students as $student)
            @php
                $status = $student->pivot->status;
                $memberStatus = $status ? \App\Enums\ClassMemberStatus::tryFrom($status) : null;
            @endphp
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center whitespace-nowrap">{{ $student->code ?? $student->id }}</td>
                <td class="px-4 py-3 font-medium text-slate-800 whitespace-nowrap">{{ $student->name }}</td>
                <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $student->email }}</td>
                <td class="px-4 py-3 text-center whitespace-nowrap">
                    <x-badge :status="$status" />
                </td>
                <td class="px-4 py-3 text-center whitespace-nowrap">{{ $student->pivot->reserved_at ? \Illuminate\Support\Carbon::parse($student->pivot->reserved_at)->format('d/m/Y') : '' }}</td>
                <td class="px-4 py-3 text-center whitespace-nowrap">{{ $student->pivot->resumed_at ? \Illuminate\Support\Carbon::parse($student->pivot->resumed_at)->format('d/m/Y') : '' }}</td>
                <td class="px-4 py-3 text-center font-semibold whitespace-nowrap">{{ $student->pivot->re_overall !== null ? number_format((float) $student->pivot->re_overall, 1) : '—' }}</td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    <div class="inline-flex items-center justify-end gap-2">
                        @unless ($ended)
                            @if ($memberStatus?->canReserve())
                                <x-button
                                    variant="outline-warning"
                                    size="xs"
                                    data-action="{{ route('ta.classes.reservations.reserve', [$class, $student]) }}"
                                    data-student="{{ $student->name }}"
                                    @click="$dispatch('open-confirm-modal', {
                                        name: 'reserve-student',
                                        action: $el.dataset.action,
                                        method: 'POST',
                                        title: 'Xác nhận bảo lưu',
                                        message: 'Chuyển học viên ' + $el.dataset.student + ' sang trạng thái Bảo lưu? Học viên sẽ không vào được lớp này trong thời gian bảo lưu.',
                                        confirmText: 'Đồng ý'
                                    })"
                                >Bảo lưu</x-button>
                            @endif
                            @if ($memberStatus === \App\Enums\ClassMemberStatus::BaoLuu)
                                <x-button :href="route('ta.classes.reservations.retest', [$class, $student])" variant="outline-primary" size="xs">
                                    Nhập điểm test lại
                                </x-button>
                            @endif
                            @if ($memberStatus?->canCancel())
                                <x-button
                                    variant="outline-danger"
                                    size="xs"
                                    data-action="{{ route('ta.classes.reservations.cancel', [$class, $student]) }}"
                                    data-student="{{ $student->name }}"
                                    @click="$dispatch('open-confirm-modal', {
                                        name: 'cancel-student',
                                        action: $el.dataset.action,
                                        method: 'POST',
                                        title: 'Xác nhận hủy học viên',
                                        message: 'Hủy học viên ' + $el.dataset.student + ' khỏi lớp học? Tài khoản học viên không bị khóa.',
                                        confirmText: 'Đồng ý'
                                    })"
                                >Hủy</x-button>
                            @endif
                        @endunless
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="px-4 py-8 text-center text-slate-500">Lớp chưa có học viên.</td>
            </tr>
        @endforelse
    </x-table>
</div>

<x-confirm-modal
    name="reserve-student"
    method="POST"
    variant="warning"
    confirm-text="Đồng ý"
    cancel-text="Hủy bỏ"
/>

<x-confirm-modal
    name="cancel-student"
    method="POST"
    variant="danger"
    confirm-text="Đồng ý"
    cancel-text="Hủy bỏ"
/>
@endsection
