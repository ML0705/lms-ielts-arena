@extends('layouts.app')
{{-- [M4 - Người 4] 2.1.15 Dashboard học tập cá nhân của Học viên (HĐ23). --}}

@section('title', 'Dashboard học tập cá nhân')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-800">DASHBOARD HỌC TẬP CÁ NHÂN</h2>
            <p class="text-xs text-slate-500 mt-1">
                Lớp học: <strong class="text-slate-700">{{ $class->class_name }}</strong>
                | Khóa học: <strong class="text-slate-700">{{ $class->course->name ?? 'N/A' }}</strong>
                | Mục tiêu Overall:
                <strong class="text-[#990000]">{{ $courseTargets['overall'] !== null ? number_format($courseTargets['overall'], 1) : '—' }}</strong>
            </p>
        </div>

        <x-button :href="route('student.classes.summary', $class)" variant="outline" size="sm">
            ← Quay lại kết quả tổng kết
        </x-button>
    </div>

    @if (! $row)
        <x-card class="text-center py-8">
            <p class="text-sm text-slate-600">Chưa có dữ liệu tổng kết cá nhân trong lớp học này.</p>
        </x-card>
    @else
        {{-- Nhãn / Huy hiệu trạng thái nổi bật (HĐ23) --}}
        <x-card :accent="true">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Học viên</div>
                    <div class="text-lg font-bold text-slate-800">{{ $row->name }}</div>
                    <div class="mt-1">
                        <x-badge :status="$row->status" />
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <div class="text-right">
                        <div class="text-[11px] font-bold uppercase text-slate-500 mb-1">Cam kết đầu ra</div>
                        <x-badge :variant="$row->guarantee === \App\Services\OutputEvaluationService::GUARANTEED ? 'success' : 'danger'">
                            {{ $row->guarantee }}
                        </x-badge>
                    </div>

                    <div class="text-right">
                        <div class="text-[11px] font-bold uppercase text-slate-500 mb-1">Trạng thái tổng kết khóa</div>
                        <x-badge :status="$row->outcome" />
                    </div>
                </div>
            </div>
        </x-card>

        {{-- Chỉ số tổng quan cá nhân --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-card>
                <div class="text-xs font-semibold uppercase text-slate-500">Điểm giữa khóa (Overall)</div>
                <div class="text-2xl font-bold text-slate-800 mt-1">
                    {{ $row->midterm !== null ? number_format($row->midterm, 1) : '—' }}
                </div>
            </x-card>

            <x-card>
                <div class="text-xs font-semibold uppercase text-slate-500">Điểm cuối khóa (Overall)</div>
                <div class="text-2xl font-bold text-[#990000] mt-1">
                    {{ $row->final !== null ? number_format($row->final, 1) : '—' }}
                </div>
            </x-card>

            <x-card>
                <div class="text-xs font-semibold uppercase text-slate-500">Tổng số buổi nghỉ</div>
                <div class="text-2xl font-bold mt-1 {{ $row->total_absent >= $absentLimit ? 'text-red-600' : 'text-slate-800' }}">
                    {{ $row->total_absent }} <span class="text-xs font-normal text-slate-500">/ ngưỡng {{ $absentLimit }}</span>
                </div>
            </x-card>

            <x-card>
                <div class="text-xs font-semibold uppercase text-slate-500">Tổng số bài tập thiếu</div>
                <div class="text-2xl font-bold mt-1 {{ $row->total_missing >= $missingLimit ? 'text-red-600' : 'text-slate-800' }}">
                    {{ $row->total_missing }} <span class="text-xs font-normal text-slate-500">/ ngưỡng {{ $missingLimit }}</span>
                </div>
            </x-card>
        </div>

        {{-- Chi tiết điểm từng kỹ năng giữa khóa và cuối khóa --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <x-card title="Điểm giữa khóa theo kỹ năng">
                <div class="grid grid-cols-5 gap-2 text-center">
                    @foreach (['gk_listening' => 'Listening', 'gk_reading' => 'Reading', 'gk_writing' => 'Writing', 'gk_speaking' => 'Speaking', 'midterm' => 'Overall'] as $field => $label)
                        <div class="rounded-lg border {{ $field === 'midterm' ? 'border-amber-300 bg-amber-50' : 'border-slate-200 bg-slate-50' }} p-3">
                            <div class="text-[11px] font-bold uppercase text-slate-500">{{ $label }}</div>
                            <div class="text-lg font-extrabold text-slate-800 mt-1">
                                {{ $row->{$field} !== null ? number_format($row->{$field}, 1) : '—' }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-card>

            <x-card title="Điểm cuối khóa theo kỹ năng">
                <div class="grid grid-cols-5 gap-2 text-center">
                    @foreach (['ck_listening' => 'Listening', 'ck_reading' => 'Reading', 'ck_writing' => 'Writing', 'ck_speaking' => 'Speaking', 'final' => 'Overall'] as $field => $label)
                        <div class="rounded-lg border {{ $field === 'final' ? 'border-emerald-300 bg-emerald-50' : 'border-slate-200 bg-slate-50' }} p-3">
                            <div class="text-[11px] font-bold uppercase text-slate-500">{{ $label }}</div>
                            <div class="text-lg font-extrabold {{ $field === 'final' ? 'text-emerald-700' : 'text-slate-800' }} mt-1">
                                {{ $row->{$field} !== null ? number_format($row->{$field}, 1) : '—' }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-card>
        </div>

        {{-- Biểu đồ thống kê học tập cá nhân --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <x-card title="Tiến độ điểm số theo từng kỹ năng" subtitle="So sánh Giữa khóa, Cuối khóa và Mục tiêu khóa học">
                <div class="h-72">
                    <canvas id="studentSkillsChart"></canvas>
                </div>
            </x-card>

            <x-card title="Chuyên cần &amp; Hoàn thành bài tập" subtitle="So sánh với ngưỡng đảm bảo chất lượng đầu ra">
                <div class="h-72">
                    <canvas id="studentDisciplineChart"></canvas>
                </div>
            </x-card>
        </div>
    @endif
</div>

@if ($row)
    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const chartData = @json($chartData);

        new Chart(document.getElementById('studentSkillsChart'), {
            type: 'bar',
            data: {
                labels: chartData.skills.labels,
                datasets: [
                    {
                        label: 'Giữa khóa',
                        data: chartData.skills.midterm,
                        backgroundColor: '#94a3b8',
                        borderRadius: 4
                    },
                    {
                        label: 'Cuối khóa',
                        data: chartData.skills.final,
                        backgroundColor: '#990000',
                        borderRadius: 4
                    },
                    {
                        label: 'Mục tiêu khóa học',
                        data: chartData.skills.target,
                        type: 'line',
                        borderColor: '#10b981',
                        backgroundColor: '#10b981',
                        borderDash: [5, 4],
                        tension: 0.2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { min: 0, max: 9, ticks: { stepSize: 1 } }
                },
                plugins: { legend: { position: 'top' } }
            }
        });

        new Chart(document.getElementById('studentDisciplineChart'), {
            type: 'bar',
            data: {
                labels: ['Số buổi nghỉ', 'Số bài tập thiếu'],
                datasets: [
                    {
                        label: 'Thực tế của bạn',
                        data: [chartData.discipline.absent, chartData.discipline.missing],
                        backgroundColor: ['#ef4444', '#f59e0b'],
                        borderRadius: 4
                    },
                    {
                        label: 'Ngưỡng mất đảm bảo',
                        data: [chartData.discipline.absentLimit, chartData.discipline.missingLimit],
                        backgroundColor: ['#cbd5e1', '#cbd5e1'],
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                },
                plugins: { legend: { position: 'top' } }
            }
        });
    });
    </script>
    @endpush
@endif
@endsection
