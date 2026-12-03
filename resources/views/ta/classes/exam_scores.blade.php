@extends('layouts.app')
{{-- [M2 - Người 2] 2.1.17 Điểm giữa khóa / cuối khóa: 2 tab, ô nhập bị khóa với Bảo lưu, Hủy hoặc đã phê duyệt. --}}

@section('title', 'Điểm giữa khóa / cuối khóa - TA')

@section('content')
<div class="space-y-5">
    <h2 class="text-lg font-bold text-slate-800">ĐIỂM GIỮA KHÓA / CUỐI KHÓA - {{ $class->class_name }}</h2>

    <div class="flex gap-2 border-b border-slate-200 pb-3">
        <x-button href="?tab=midterm" :variant="$tab === 'midterm' ? 'primary' : 'outline'" size="sm">Giữa khóa</x-button>
        <x-button href="?tab=final" :variant="$tab === 'final' ? 'primary' : 'outline'" size="sm">Cuối khóa</x-button>
    </div>

    @php($prefix = $tab === 'midterm' ? 'gk' : 'ck')
    <x-table :headers="[
        ['label' => 'Mã HV', 'class' => 'text-center'],
        ['label' => 'Họ tên', 'class' => 'text-left'],
        ['label' => 'Listening', 'class' => 'text-center'],
        ['label' => 'Reading', 'class' => 'text-center'],
        ['label' => 'Writing', 'class' => 'text-center'],
        ['label' => 'Speaking', 'class' => 'text-center'],
        ['label' => 'Overall', 'class' => 'text-center'],
        ['label' => 'Phê duyệt', 'class' => 'text-center'],
        ['label' => '', 'class' => 'text-right'],
    ]">
        @foreach ($students as $student)
            @php($result = $results->get($student->id))
            @php($locked = ! in_array($student->pivot->status, ['Đang học', 'Tiếp tục học'], true) || ($result?->approval_status === 'Đã duyệt'))
            <tr class="hover:bg-slate-50">
                <td class="px-3 py-3 text-center">{{ $student->code ?? $student->id }}</td>
                <td class="px-3 py-3 font-medium text-slate-800">{{ $student->name }}</td>
                @foreach (['listening', 'reading', 'writing', 'speaking'] as $skill)
                    <td class="px-2 py-2 text-center">
                        <input
                            type="number"
                            name="{{ $skill }}"
                            form="score-{{ $student->id }}"
                            min="0"
                            max="9"
                            step="0.5"
                            value="{{ $result?->{$prefix.'_'.$skill} }}"
                            @disabled($locked)
                            class="w-20 rounded-md border border-slate-300 px-2 py-1 text-sm text-center focus:border-[#990000] focus:ring-[#990000] disabled:bg-slate-100 disabled:text-slate-400"
                        >
                    </td>
                @endforeach
                <td class="px-3 py-3 text-center font-bold text-slate-800">
                    {{ $tab === 'midterm' ? ($result?->midterm_grade ?? '—') : ($result?->final_grade ?? '—') }}
                </td>
                <td class="px-3 py-3 text-center">
                    <x-badge :status="$result?->approval_status ?? 'Chờ'">
                        {{ $result?->approval_status ?? 'Chờ' }}
                    </x-badge>
                </td>
                <td class="px-3 py-3 text-right">
                    @unless ($locked)
                        <form id="score-{{ $student->id }}" method="POST" action="{{ route('ta.classes.exam-scores.store', [$class, $student]) }}">
                            @csrf
                            <input type="hidden" name="type" value="{{ $tab }}">
                            <x-button type="submit" variant="primary" size="xs">Lưu</x-button>
                        </form>
                    @endunless
                </td>
            </tr>
        @endforeach
    </x-table>

    <p class="text-xs text-slate-500">Điểm từ 0 đến 9, bước 0.5. Có thể để trống kỹ năng không thi. Lần lưu sau ghi đè lần trước.</p>
</div>
@endsection
