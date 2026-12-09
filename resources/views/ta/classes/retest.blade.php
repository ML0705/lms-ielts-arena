@extends('layouts.app')
{{-- [M2 - Người 2] 2.1.16 Form điểm test lại. Không có ô Overall: hệ thống tự tính. --}}

@section('title', 'Điểm test lại - TA')

@section('content')
<div class="max-w-3xl space-y-4">
    <h2 class="text-lg font-bold text-slate-800">ĐIỂM TEST LẠI - {{ $user->name }} - {{ $class->class_name }}</h2>

    <x-card
        :title="$user->name"
        :subtitle="'Mã HV: ' . ($user->code ?? $user->id) . ' · Email: ' . $user->email"
    >
        <form method="POST" action="{{ route('ta.classes.reservations.retest.store', [$class, $user]) }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                @foreach (['re_l' => 'Listening', 're_r' => 'Reading', 're_w' => 'Writing', 're_s' => 'Speaking'] as $field => $label)
                    <x-form-input
                        :name="$field"
                        type="number"
                        :label="$label"
                        min="0"
                        max="9"
                        step="0.5"
                    />
                @endforeach
            </div>

            <p class="text-xs text-slate-500">
                Điểm từ 0 đến 9, bước 0.5. Có thể để trống kỹ năng không thi. Overall do hệ thống tự tính.
                @if ($courseTarget !== null)
                    Mục tiêu Overall của khóa học: <span class="font-semibold text-slate-700">{{ number_format($courseTarget, 1) }}</span>
                    (đạt khi Re_Overall ≥ <span class="font-semibold text-slate-700">{{ number_format($courseTarget - (float) config('lms.retest_tolerance', 0.5), 1) }}</span>).
                @else
                    Đạt khi Overall ≥ mục tiêu Overall của khóa học − 0.5.
                @endif
            </p>

            <div class="flex items-center gap-3 pt-2">
                <x-button type="submit" variant="primary">Lưu và xét kết quả</x-button>
                <x-button :href="route('ta.classes.reservations.index', $class)" variant="outline">Quay lại</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
