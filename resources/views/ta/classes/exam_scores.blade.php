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

    @php
        $prefix = $tab === 'midterm' ? 'gk' : 'ck';
    @endphp
    <x-table :headers="[
        ['label' => 'Mã học viên', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Họ tên', 'class' => 'text-left whitespace-nowrap'],
        ['label' => 'Listening', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Reading', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Writing', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Speaking', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Overall', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Trạng thái phê duyệt', 'class' => 'text-center whitespace-nowrap'],
        ['label' => 'Hành động', 'class' => 'text-right whitespace-nowrap'],
    ]">
        @forelse ($students as $student)
            @php
                $result = $results->get($student->id);
                $memberStatus = $student->pivot->status
                    ? \App\Enums\ClassMemberStatus::tryFrom($student->pivot->status)
                    : null;
                $locked = ! empty($ended)
                    || ! $memberStatus?->canAttend()
                    || ($result?->approval_status === 'Đã duyệt');
                $isSubmittedRow = (string) old('student_id') === (string) $student->id;
                $overall = $tab === 'midterm' ? $result?->midterm_grade : $result?->final_grade;
            @endphp
            <tr class="hover:bg-slate-50 align-top">
                <td class="px-3 py-3 text-center whitespace-nowrap">{{ $student->code ?? $student->id }}</td>
                <td class="px-3 py-3 font-medium text-slate-800 whitespace-nowrap">
                    <div>{{ $student->name }}</div>
                    @if ($student->pivot->status && ! $memberStatus?->canAttend())
                        <div class="text-xs font-normal text-slate-500 mt-0.5">({{ $student->pivot->status }})</div>
                    @endif
                </td>
                @foreach (['listening', 'reading', 'writing', 'speaking'] as $skill)
                    @php
                        $hasCellError = $isSubmittedRow && $errors->has($skill);
                        $cellValue = $isSubmittedRow ? old($skill) : $result?->{$prefix.'_'.$skill};
                    @endphp
                    <td class="px-2 py-2 text-center">
                        <input
                            type="number"
                            name="{{ $skill }}"
                            form="score-{{ $student->id }}"
                            min="0"
                            max="9"
                            step="0.5"
                            value="{{ $cellValue }}"
                            required
                            @disabled($locked)
                            class="w-20 rounded-md border px-2 py-1 text-sm text-center focus:ring-[#C8102E] disabled:bg-slate-100 disabled:text-slate-400 {{ $hasCellError ? 'border-red-500 text-red-900 focus:border-red-500' : 'border-slate-300 focus:border-[#C8102E]' }}"
                        >
                        @if ($isSubmittedRow)
                            @error($skill)
                                <p class="mt-1 text-[11px] font-medium text-red-600 leading-tight">{{ $message }}</p>
                            @enderror
                        @endif
                    </td>
                @endforeach
                <td class="px-3 py-3 text-center font-bold text-slate-800 whitespace-nowrap">
                    {{ $overall !== null ? number_format((float) $overall, 1) : '—' }}
                </td>
                <td class="px-3 py-3 text-center whitespace-nowrap">
                    <x-badge :status="$result?->approval_status ?? 'Chờ'">
                        {{ $result?->approval_status ?? 'Chờ' }}
                    </x-badge>
                </td>
                <td class="px-3 py-3 text-right whitespace-nowrap">
                    @unless ($locked)
                        <form id="score-{{ $student->id }}" method="POST" action="{{ route('ta.classes.exam-scores.store', [$class, $student]) }}">
                            @csrf
                            <input type="hidden" name="type" value="{{ $tab }}">
                            <input type="hidden" name="student_id" value="{{ $student->id }}">
                            <x-button type="submit" variant="primary" size="xs">Lưu</x-button>
                        </form>
                    @endunless
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9" class="px-4 py-8 text-center text-slate-500">Lớp chưa có học viên.</td>
            </tr>
        @endforelse
    </x-table>

    <p class="text-xs text-slate-500">Điểm từ 0 đến 9, bước 0.5. Bắt buộc nhập đủ cả 4 kỹ năng. Lần lưu sau ghi đè lần trước.</p>
</div>
@endsection
