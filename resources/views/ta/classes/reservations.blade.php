@extends('layouts.app')
{{-- [M2 - Người 2] 2.1.16 Học viên của lớp: Bảo lưu / Hủy / Test lại. View chỉ hiển thị, không truy vấn. --}}

@section('title', 'Học viên của lớp - TA')

@section('content')
<div class="space-y-4">
    <h2 class="text-lg font-bold text-slate-800">HỌC VIÊN CỦA LỚP - {{ $class->class_name }}</h2>

    <x-table :headers="[
        ['label' => 'Mã học viên', 'class' => 'text-center'],
        ['label' => 'Họ tên', 'class' => 'text-left'],
        ['label' => 'Trạng thái', 'class' => 'text-center'],
        ['label' => 'Ngày bảo lưu', 'class' => 'text-center'],
        ['label' => 'Điểm test lại', 'class' => 'text-center'],
        ['label' => 'Hành động', 'class' => 'text-right'],
    ]">
        @forelse ($students as $student)
            @php($status = $student->pivot->status)
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center">{{ $student->code ?? $student->id }}</td>
                <td class="px-4 py-3 font-medium text-slate-800">{{ $student->name }}</td>
                <td class="px-4 py-3 text-center">
                    <x-badge :status="$status" />
                </td>
                <td class="px-4 py-3 text-center">
                    {{ $student->pivot->reserved_at ? \Illuminate\Support\Carbon::parse($student->pivot->reserved_at)->format('d/m/Y') : '—' }}
                </td>
                <td class="px-4 py-3 text-center font-semibold">{{ $student->pivot->re_overall ?? '—' }}</td>
                <td class="px-4 py-3 text-right">
                    <div class="inline-flex items-center justify-end gap-2">
                        @unless ($ended)
                            @if ($status === 'Đang học')
                                <x-confirm-modal
                                    :action="route('ta.classes.reservations.reserve', [$class, $student])"
                                    method="POST"
                                    title="Xác nhận bảo lưu"
                                    message="Chuyển học viên sang trạng thái Bảo lưu? Học viên sẽ không vào được lớp này trong thời gian bảo lưu."
                                    confirm-text="Bảo lưu"
                                    variant="warning"
                                >
                                    <x-slot:trigger>
                                        <x-button variant="outline-warning" size="xs">Bảo lưu</x-button>
                                    </x-slot:trigger>
                                </x-confirm-modal>
                            @endif
                            @if ($status === 'Bảo lưu')
                                <x-button :href="route('ta.classes.reservations.retest', [$class, $student])" variant="outline-primary" size="xs">
                                    Nhập điểm test lại
                                </x-button>
                            @endif
                            @if (in_array($status, ['Đang học', 'Tiếp tục học', 'Bảo lưu'], true))
                                <x-confirm-modal
                                    :action="route('ta.classes.reservations.cancel', [$class, $student])"
                                    method="POST"
                                    title="Xác nhận hủy học viên"
                                    message="Hủy học viên khỏi lớp học? Tài khoản học viên không bị khóa."
                                    confirm-text="Hủy học viên"
                                    variant="danger"
                                >
                                    <x-slot:trigger>
                                        <x-button variant="outline-danger" size="xs">Hủy</x-button>
                                    </x-slot:trigger>
                                </x-confirm-modal>
                            @endif
                        @endunless
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-4 py-8 text-center text-slate-500">Lớp chưa có học viên.</td>
            </tr>
        @endforelse
    </x-table>
</div>
@endsection
