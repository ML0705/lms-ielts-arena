<x-table :headers="[
    ['label' => 'STT', 'class' => 'text-center w-14'],
    ['label' => 'Họ tên', 'class' => 'text-left'],
    ['label' => 'Trạng thái', 'class' => 'text-center'],
    ['label' => 'Buổi nghỉ', 'class' => 'text-center'],
    ['label' => 'Thiếu bài', 'class' => 'text-center'],
    ['label' => 'Giữa khóa', 'class' => 'text-center'],
    ['label' => 'Cuối khóa', 'class' => 'text-center'],
    ['label' => 'Đảm bảo đầu ra', 'class' => 'text-center'],
    ['label' => 'Kết quả', 'class' => 'text-center'],
]">
    @forelse ($rows as $row)
        <tr class="hover:bg-slate-50">
            <td class="px-4 py-3 text-center text-slate-500">{{ $loop->iteration }}</td>
            <td class="px-4 py-3 font-medium text-slate-800">{{ $row->name }}</td>
            <td class="px-4 py-3 text-center">
                <x-badge :status="$row->status" />
            </td>
            <td class="px-4 py-3 text-center">
                <span class="{{ $row->total_absent >= config('lms.violation_absent', 5) ? 'font-bold text-red-700' : 'text-slate-700' }}">
                    {{ $row->total_absent }}
                </span>
            </td>
            <td class="px-4 py-3 text-center">
                <span class="{{ $row->total_missing >= config('lms.violation_missing', 9) ? 'font-bold text-red-700' : 'text-slate-700' }}">
                    {{ $row->total_missing }}
                </span>
            </td>
            <td class="px-4 py-3 text-center font-semibold text-slate-800">
                {{ $row->midterm !== null ? number_format($row->midterm, 1) : '—' }}
            </td>
            <td class="px-4 py-3 text-center font-semibold text-sky-700">
                {{ $row->final !== null ? number_format($row->final, 1) : '—' }}
            </td>
            <td class="px-4 py-3 text-center">
                <x-badge :variant="$row->guarantee === \App\Services\OutputEvaluationService::GUARANTEED ? 'success' : 'danger'">
                    {{ $row->guarantee }}
                </x-badge>
            </td>
            <td class="px-4 py-3 text-center">
                <x-badge :status="$row->outcome" />
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="9" class="px-4 py-8 text-center text-slate-500">
                Chưa có học viên nào thuộc diện xét tổng kết trong lớp này.
            </td>
        </tr>
    @endforelse
</x-table>
