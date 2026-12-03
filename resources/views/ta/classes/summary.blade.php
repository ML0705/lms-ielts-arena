@extends('layouts.app')
{{-- [M4 - Người 4] 2.1.15 Kết quả tổng kết và Phê duyệt. Dữ liệu tính sẵn ở OutputEvaluationService, view chỉ hiển thị. --}}

@section('title', 'Kết quả tổng kết - TA')

@section('content')
<div class="space-y-5">
    <h2 class="text-lg font-bold text-slate-800">KẾT QUẢ TỔNG KẾT - {{ $class->class_name }}</h2>

    <x-table :headers="[
        ['label' => 'Họ tên', 'class' => 'text-left'],
        ['label' => 'Trạng thái', 'class' => 'text-center'],
        ['label' => 'Buổi nghỉ', 'class' => 'text-center'],
        ['label' => 'Thiếu bài', 'class' => 'text-center'],
        ['label' => 'Giữa khóa', 'class' => 'text-center'],
        ['label' => 'Cuối khóa', 'class' => 'text-center'],
        ['label' => 'Đảm bảo đầu ra', 'class' => 'text-center'],
        ['label' => 'Kết quả', 'class' => 'text-center'],
    ]">
        @foreach ($rows as $row)
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 font-medium text-slate-800">{{ $row->name }}</td>
                <td class="px-4 py-3 text-center"><x-badge :status="$row->status" /></td>
                <td class="px-4 py-3 text-center">{{ $row->total_absent }}</td>
                <td class="px-4 py-3 text-center">{{ $row->total_missing }}</td>
                <td class="px-4 py-3 text-center">{{ $row->midterm ?? '—' }}</td>
                <td class="px-4 py-3 text-center">{{ $row->final ?? '—' }}</td>
                <td class="px-4 py-3 text-center">{{ $row->guarantee }}</td>
                <td class="px-4 py-3 text-center">
                    <x-badge :status="$row->outcome" />
                </td>
            </tr>
        @endforeach
    </x-table>

    @if ($approved)
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            Đã phê duyệt tổng kết. Lớp đã kết thúc.
        </div>
    @else
        @if ($blockingReasons)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <div class="font-bold mb-1">Chưa thể phê duyệt:</div>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($blockingReasons as $reason)
                        <li>{{ $reason }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <x-confirm-modal
            :action="route('ta.classes.summary.approve', $class)"
            method="POST"
            title="Xác nhận phê duyệt tổng kết"
            message="Phê duyệt tổng kết? Lớp sẽ chuyển sang Đã kết thúc và khóa chỉnh sửa."
            confirm-text="Phê duyệt"
            variant="success"
        >
            <x-slot:trigger>
                <x-button variant="success" :disabled="(bool) $blockingReasons">Phê duyệt</x-button>
            </x-slot:trigger>
        </x-confirm-modal>
    @endif
</div>
@endsection
