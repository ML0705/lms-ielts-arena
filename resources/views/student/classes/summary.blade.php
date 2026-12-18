@extends('layouts.app')
{{-- [M4 - Người 4] 2.1.15 Kết quả tổng kết khóa học cho Học viên. --}}

@section('title', 'Kết quả tổng kết khóa học')

@push('styles')
<style>
    @keyframes summary-bob { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-5px); } }
    @keyframes summary-wave { 0%, 100% { transform: rotate(0); } 50% { transform: rotate(-16deg); } }
    @keyframes summary-sway { 0%, 100% { transform: rotate(-4deg); } 50% { transform: rotate(4deg); } }
    .summary-bob { animation: summary-bob 3s ease-in-out infinite; }
    .summary-wave { transform-box: fill-box; transform-origin: 0% 100%; animation: summary-wave 1.6s ease-in-out infinite; }
    .summary-sway { transform-origin: 50% 0; animation: summary-sway 3.5s ease-in-out infinite; }
    .summary-tile:hover { transform: translateY(-3px); box-shadow: 0 14px 30px -16px rgba(122, 12, 12, .35); }
    .summary-notebook {
        background-color: #FFFDF7;
        background-image: repeating-linear-gradient(180deg, transparent 0 25px, #E0EAF5 25px 26px);
    }
    @media (prefers-reduced-motion: reduce) {
        .summary-bob, .summary-wave, .summary-sway { animation: none; }
    }
</style>
@endpush

@php
    $hasFinal = $row && $row->final !== null;
    $passed = $hasFinal && $row->outcome === \App\Services\OutputEvaluationService::PASSED;
    $absentViolated = $row && $row->total_absent >= $absentLimit;
    $missingViolated = $row && $row->total_missing >= $missingLimit;
    $violated = $absentViolated || $missingViolated;
    $targetOverall = $courseTargets['overall'] ?? null;

    // Lời nhắn của người tuyết theo từng tình huống tổng kết
    if (! $row) {
        [$mood, $message] = ['wait', 'Ở đây chưa có gì cả, quay lại sau nhé!'];
    } elseif ($approved && $passed) {
        [$mood, $message] = $violated
            ? ['happy', 'Bạn đã đạt mục tiêu rồi! Khóa sau nhớ đi học đều hơn nhé.']
            : ['happy', 'Tuyệt vời! Bạn đã đạt mục tiêu đầu ra của khóa học.'];
    } elseif ($approved) {
        $gap = ($hasFinal && $targetOverall !== null) ? max(0, $targetOverall - $row->final) : null;
        [$mood, $message] = $violated
            ? ['calm', 'Hãy trao đổi với giáo viên để có lộ trình ôn tập phù hợp nhé.']
            : ['calm', $gap ? 'Chỉ còn thiếu ' . number_format($gap, 1) . ' band nữa thôi. Đừng nản, cố lên nhé!' : 'Đừng nản, cố lên nhé!'];
    } elseif ($hasFinal) {
        [$mood, $message] = ['wait', 'Kết quả đang chờ Trợ lý lớp học phê duyệt, bạn chờ chút nhé!'];
    } elseif ($violated) {
        [$mood, $message] = ['calm', 'Bạn đang vượt ngưỡng nghỉ và thiếu bài, nhớ theo kịp lớp nhé!'];
    } elseif ($row->midterm !== null) {
        [$mood, $message] = ['wait', 'Đã có điểm giữa khóa rồi, cùng cố gắng cho bài cuối khóa nhé!'];
    } else {
        [$mood, $message] = ['wait', 'Chưa đến kỳ kiểm tra, cùng học thật tốt nhé!'];
    }
@endphp

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-800">KẾT QUẢ TỔNG KẾT KHÓA HỌC</h2>
            <p class="text-xs font-semibold text-slate-500 mt-0.5">
                Lớp học: {{ $class->class_name }} | Khóa học: {{ $class->course->name ?? 'N/A' }}
            </p>
        </div>

        @if ($approved && $row)
            <x-button :href="route('student.classes.summary.dashboard', $class)" variant="primary">
                Xem Dashboard học tập cá nhân
            </x-button>
        @endif
    </div>

    @if ($approved)
        <div class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
            <span class="shrink-0 w-8 h-8 rounded-xl bg-white border border-emerald-200 flex items-center justify-center" aria-hidden="true">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2v4M12 18v4M2 12h4M18 12h4M4.9 4.9l2.8 2.8M16.3 16.3l2.8 2.8M4.9 19.1l2.8-2.8M16.3 7.7l2.8-2.8"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
            </span>
            <span>
                Kết quả tổng kết khóa học đã được Trợ lý lớp học phê duyệt.
                @if ($row?->approved_date)
                    (Ngày duyệt: {{ \Illuminate\Support\Carbon::parse($row->approved_date)->format('d/m/Y') }})
                @endif
            </span>
        </div>
    @else
        <div class="flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status">
            <span class="shrink-0 w-8 h-8 rounded-xl bg-white border border-amber-200 flex items-center justify-center" aria-hidden="true">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 2h12M6 22h12M7 2v4a5 5 0 0 0 10 0V2M7 22v-4a5 5 0 0 1 10 0v4"/>
                </svg>
            </span>
            <span>Kết quả tổng kết chưa được phê duyệt. Hệ thống đang hiển thị dữ liệu học tập hiện có đến thời điểm hiện tại.</span>
        </div>
    @endif

    @if (! $row)
        <x-card class="py-4">
            <div class="max-w-md mx-auto">
                @include('student.classes.partials.summary-snowman', ['mood' => $mood, 'message' => $message])
            </div>
            <p class="mt-3 text-center text-sm text-slate-600">Chưa có dữ liệu tổng kết cho học viên trong lớp học này.</p>
        </x-card>
    @else
        <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
            {{-- Thẻ học viên --}}
            <div class="md:col-span-4">
                <x-card :padding="false" class="h-full flex flex-col text-center [&>div]:flex-1 [&>div]:flex [&>div]:flex-col">
                    <div class="h-16 bg-gradient-to-r from-[#C8102E] to-[#8E0B20]"></div>
                    <div class="xmas-candy-stripe"></div>
                    <div class="relative -mt-11 mx-auto w-20 h-20 rounded-full bg-[#C8102E] text-white flex items-center justify-center text-3xl font-extrabold ring-[5px] ring-white">
                        {{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}
                    </div>

                    <div class="flex-1 flex flex-col items-center gap-1 px-5 pt-3 pb-5">
                        <h3 class="text-lg font-bold text-slate-800">{{ $student->name }}</h3>
                        <p class="text-xs text-slate-500">{{ $student->email }}</p>
                        <div class="mt-2">
                            <x-badge :status="$row->status" />
                        </div>

                        <div class="self-stretch my-4 border-t-2 border-dashed border-red-100"></div>

                        <div class="text-[11px] font-bold uppercase text-slate-500">Trạng thái đảm bảo đầu ra</div>
                        <x-badge :variant="$row->guarantee === \App\Services\OutputEvaluationService::GUARANTEED ? 'success' : 'danger'">
                            {{ $row->guarantee }}
                        </x-badge>

                        <div class="mt-2.5 text-[11px] font-bold uppercase text-slate-500">
                            Kết quả đầu ra {{ $approved ? '' : '(Tạm tính)' }}
                        </div>
                        {{-- Chưa có điểm cuối khóa: không ghi Đạt / Không đạt --}}
                        @if ($hasFinal)
                            <x-badge :status="$row->outcome" />
                        @else
                            <span class="text-base font-bold text-stone-400">—</span>
                        @endif

                        <div class="self-stretch mt-auto pt-5">
                            @include('student.classes.partials.summary-snowman', ['mood' => $mood, 'message' => $message])
                        </div>
                    </div>
                </x-card>
            </div>

            {{-- Chi tiết kết quả học tập --}}
            <div class="md:col-span-8">
                <x-card title="CHI TIẾT KẾT QUẢ HỌC TẬP" class="h-full">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <button type="button" class="block w-full text-left rounded-2xl cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C8102E]"
                                x-data x-on:click="$dispatch('open-modal', 'skill-scores-midterm')" title="Bấm để xem điểm từng kỹ năng">
                            @include('student.classes.partials.summary-tile', [
                                'label' => 'Điểm giữa khóa (Overall)',
                                'value' => $row->midterm !== null ? number_format($row->midterm, 1) : '—',
                                'tone' => $row->midterm !== null ? 'base' : 'muted',
                                'icon' => 'chart',
                                'deco' => 'ball',
                                'decoColor' => $row->midterm !== null ? '#D4AF37' : '#E2D8C8',
                                'note' => 'Bấm để xem điểm từng kỹ năng ›',
                            ])
                        </button>
                        <button type="button" class="block w-full text-left rounded-2xl cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#C8102E]"
                                x-data x-on:click="$dispatch('open-modal', 'skill-scores-final')" title="Bấm để xem điểm từng kỹ năng">
                            @include('student.classes.partials.summary-tile', [
                                'label' => 'Điểm cuối khóa (Overall)',
                                'value' => $hasFinal ? number_format($row->final, 1) : '—',
                                'tone' => ! $hasFinal ? 'muted' : ($passed ? 'pass' : 'base'),
                                'icon' => 'trophy',
                                'deco' => 'ball',
                                'decoColor' => ! $hasFinal ? '#E2D8C8' : ($passed ? '#C8102E' : '#B8A99A'),
                                'note' => 'Bấm để xem điểm từng kỹ năng ›',
                            ])
                        </button>
                        @include('student.classes.partials.summary-tile', [
                            'label' => 'Tổng số buổi nghỉ',
                            'value' => $row->total_absent . ' buổi',
                            'tone' => $absentViolated ? 'danger' : 'base',
                            'icon' => 'calendar',
                            'deco' => 'mitten',
                            'chip' => $absentViolated ? 'Vượt ngưỡng' : null,
                            'note' => 'Ngưỡng vi phạm: ≥ ' . $absentLimit . ' buổi',
                        ])
                        @include('student.classes.partials.summary-tile', [
                            'label' => 'Tổng số bài tập thiếu',
                            'value' => $row->total_missing . ' bài',
                            'tone' => $missingViolated ? 'danger' : 'base',
                            'icon' => 'clipboard',
                            'deco' => 'cane',
                            'chip' => $missingViolated ? 'Vượt ngưỡng' : null,
                            'note' => 'Ngưỡng vi phạm: ≥ ' . $missingLimit . ' bài',
                        ])
                    </div>

                    {{-- Mục tiêu & quy chế: trang vở kẻ dòng --}}
                    <div class="summary-notebook relative mt-7 rounded-xl border border-[#F1E7D3] pt-6 pr-5 pb-4 pl-14">
                        <div class="absolute left-10 inset-y-0 w-0.5 bg-red-300" aria-hidden="true"></div>
                        <div class="absolute -top-2.5 left-1/2 -ml-12 w-24 h-[22px] -rotate-3 rounded-sm opacity-90" style="background: repeating-linear-gradient(135deg, #C8102E 0 8px, #fff 8px 16px)" aria-hidden="true"></div>
                        <h4 class="text-[13px] font-bold leading-[26px] text-slate-800">Mục tiêu đầu ra khóa học &amp; Quy chế:</h4>
                        <ul class="list-disc pl-[18px] text-[13px] leading-[26px] text-slate-600">
                            <li>
                                Mục tiêu Overall của khóa học:
                                <strong>{{ $targetOverall !== null ? number_format($targetOverall, 1) : 'Chưa thiết lập' }}</strong>
                                @if (! empty($courseTargets['skills']))
                                    (
                                    @foreach ($courseTargets['skills'] as $skillInfo)
                                        {{ $skillInfo['label'] }}: {{ number_format($skillInfo['target'], 1) }}{{ ! $loop->last ? ', ' : '' }}
                                    @endforeach
                                    )
                                @endif
                            </li>
                            <li>Đạt khi điểm cuối khóa Overall &ge; mục tiêu Overall của khóa học.</li>
                            <li>Nghỉ từ {{ $absentLimit }} buổi hoặc thiếu từ {{ $missingLimit }} bài trở lên sẽ xếp trạng thái <strong>Không được đảm bảo chất lượng đầu ra</strong>.</li>
                        </ul>
                    </div>
                </x-card>
            </div>
        </div>

        {{-- Chi tiết điểm từng kỹ năng khi bấm vào ô Điểm giữa khóa / cuối khóa --}}
        @foreach ([
            ['name' => 'skill-scores-midterm', 'title' => 'Điểm giữa khóa theo kỹ năng', 'prefix' => 'gk', 'overall' => $row->midterm],
            ['name' => 'skill-scores-final', 'title' => 'Điểm cuối khóa theo kỹ năng', 'prefix' => 'ck', 'overall' => $row->final],
        ] as $modal)
            <x-modal :name="$modal['name']" maxWidth="md">
                <div class="p-6">
                    <div class="flex items-start justify-between gap-4">
                        <h3 class="text-base font-bold text-slate-800">{{ $modal['title'] }}</h3>
                        <button type="button" class="text-slate-400 hover:text-slate-600 text-xl leading-none" x-on:click="$dispatch('close-modal', '{{ $modal['name'] }}')" aria-label="Đóng">&times;</button>
                    </div>
                    <table class="mt-4 w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase text-slate-500 border-b border-slate-200">
                                <th class="py-2 font-semibold">Kỹ năng</th>
                                <th class="py-2 font-semibold text-center">Điểm</th>
                                <th class="py-2 font-semibold text-center">Mục tiêu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach (['listening' => 'Listening', 'reading' => 'Reading', 'writing' => 'Writing', 'speaking' => 'Speaking'] as $skillKey => $skillLabel)
                                @php $score = $row->{$modal['prefix'] . '_' . $skillKey}; $skillTarget = $courseTargets['skills'][$skillKey]['target'] ?? null; @endphp
                                <tr>
                                    <td class="py-2.5 text-slate-700">{{ $skillLabel }}</td>
                                    <td class="py-2.5 text-center font-semibold {{ $score === null ? 'text-stone-400' : ($skillTarget !== null && $score < $skillTarget ? 'text-amber-700' : 'text-slate-800') }}">{{ $score !== null ? number_format($score, 1) : '—' }}</td>
                                    <td class="py-2.5 text-center text-slate-500">{{ $skillTarget !== null ? number_format($skillTarget, 1) : '—' }}</td>
                                </tr>
                            @endforeach
                            <tr class="bg-red-50/60">
                                <td class="py-2.5 font-bold text-slate-800">Overall</td>
                                <td class="py-2.5 text-center font-extrabold text-[#C8102E]">{{ $modal['overall'] !== null ? number_format($modal['overall'], 1) : '—' }}</td>
                                <td class="py-2.5 text-center text-slate-500">{{ $targetOverall !== null ? number_format($targetOverall, 1) : '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                    @if ($modal['overall'] === null)
                        <p class="mt-3 text-xs text-slate-500">Chưa có điểm cho kỳ kiểm tra này.</p>
                    @endif
                </div>
            </x-modal>
        @endforeach
    @endif
</div>
@endsection
