<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-800">DASHBOARD TỔNG HỢP KẾT QUẢ HỌC TẬP - {{ $class->class_name }}</h2>
            <p class="text-xs text-slate-500 mt-1">
                Khóa học: <strong class="text-slate-700">{{ $class->course->name ?? 'N/A' }}</strong>
                | Mục tiêu Overall:
                <strong class="text-[#C8102E]">{{ $courseTargets['overall'] !== null ? number_format($courseTargets['overall'], 1) : '—' }}</strong>
                @if (! empty($courseTargets['skills']))
                    <span class="mx-1.5 text-slate-300">|</span>
                    @foreach ($courseTargets['skills'] as $skillInfo)
                        <span class="mr-2">{{ $skillInfo['label'] }}: <strong>{{ number_format($skillInfo['target'], 1) }}</strong></span>
                    @endforeach
                @endif
            </p>
        </div>

        <x-button :href="$backUrl" variant="outline" size="sm">
            ← Quay lại kết quả tổng kết
        </x-button>
    </div>

    {{-- A. Chỉ số tổng quan (Cards) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-card :accent="true">
            <div class="text-xs font-semibold uppercase text-slate-500">Sĩ số lớp (được xét)</div>
            <div class="text-2xl font-bold text-slate-800 mt-1">{{ $totalStudents }} <span class="text-xs font-normal text-slate-500">học viên</span></div>
            <div class="text-xs text-slate-500 mt-2">
                Tổng buổi nghỉ: <strong>{{ $totalAbsentSum }}</strong> | Thiếu bài: <strong>{{ $totalMissingSum }}</strong>
            </div>
        </x-card>

        <x-card>
            <div class="text-xs font-semibold uppercase text-slate-500">Tỷ lệ Đạt / Không đạt</div>
            <div class="mt-1 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-emerald-600">{{ $passRate }}%</span>
                <span class="text-xs text-slate-500">({{ $passedCount }} Đạt)</span>
            </div>
            <div class="text-xs text-red-600 font-medium mt-2">
                Không đạt: {{ $failRate }}% ({{ $failedCount }} HV)
            </div>
        </x-card>

        <x-card>
            <div class="text-xs font-semibold uppercase text-slate-500">Tỷ lệ Đảm bảo đầu ra</div>
            <div class="mt-1 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-sky-700">{{ $guaranteedRate }}%</span>
                <span class="text-xs text-slate-500">({{ $guaranteedCount }} Đảm bảo)</span>
            </div>
            <div class="text-xs text-amber-700 font-medium mt-2">
                Không đảm bảo: {{ $notGuaranteedRate }}% ({{ $notGuaranteedCount }} HV)
            </div>
        </x-card>

        <x-card>
            <div class="text-xs font-semibold uppercase text-slate-500">Điểm trung bình lớp</div>
            <div class="text-2xl font-bold text-[#C8102E] mt-1">
                {{ $classAverage !== null ? number_format($classAverage, 2) : '—' }}
                <span class="text-xs font-normal text-slate-500">/ 9.0</span>
            </div>
            <div class="text-xs text-slate-500 mt-2">
                Thiếu bài: <strong>{{ $studentsMissingCount }}</strong> HV | Cảnh báo: <strong class="text-red-600">{{ $studentsWarnedCount }}</strong> HV
            </div>
        </x-card>
    </div>

    {{-- Điểm giữa khóa & Điểm cuối khóa trung bình theo kỹ năng & Overall + Cảnh báo --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <x-card title="Điểm giữa khóa trung bình lớp" subtitle="Hiển thị theo từng kỹ năng và Overall">
            <div class="grid grid-cols-5 gap-2 text-center">
                @foreach (['listening' => 'Listening', 'reading' => 'Reading', 'writing' => 'Writing', 'speaking' => 'Speaking', 'overall' => 'Overall'] as $key => $label)
                    <div class="rounded-lg border {{ $key === 'overall' ? 'border-amber-300 bg-amber-50' : 'border-slate-200 bg-slate-50' }} p-3">
                        <div class="text-[11px] font-bold uppercase text-slate-500">{{ $label }}</div>
                        <div class="text-lg font-extrabold {{ $key === 'overall' ? 'text-[#C8102E]' : 'text-slate-800' }} mt-1">
                            {{ $midtermAverages[$key] !== null ? number_format($midtermAverages[$key], 2) : '—' }}
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>

        <x-card title="Điểm cuối khóa trung bình lớp" subtitle="Hiển thị theo từng kỹ năng và Overall">
            <div class="grid grid-cols-5 gap-2 text-center">
                @foreach (['listening' => 'Listening', 'reading' => 'Reading', 'writing' => 'Writing', 'speaking' => 'Speaking', 'overall' => 'Overall'] as $key => $label)
                    <div class="rounded-lg border {{ $key === 'overall' ? 'border-emerald-300 bg-emerald-50' : 'border-slate-200 bg-slate-50' }} p-3">
                        <div class="text-[11px] font-bold uppercase text-slate-500">{{ $label }}</div>
                        <div class="text-lg font-extrabold {{ $key === 'overall' ? 'text-emerald-700' : 'text-slate-800' }} mt-1">
                            {{ $finalAverages[$key] !== null ? number_format($finalAverages[$key], 2) : '—' }}
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Tổng số học viên thiếu bài: <strong>{{ $studentsMissingCount }}</strong> / {{ $totalStudents }} học viên.
        </div>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
            Tổng số học viên bị cảnh báo học tập (vắng &ge; {{ config('lms.attendance_warning_level1', 3) }} hoặc thiếu &ge; {{ config('lms.missing_warning_level1', 7) }}): <strong>{{ $studentsWarnedCount }}</strong> / {{ $totalStudents }} học viên.
        </div>
    </div>

    {{-- B. Biểu đồ phân tích (Visuals) --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <x-card title="Tỷ lệ Đạt / Không đạt điểm chuẩn" subtitle="Biểu đồ tròn 1 (Pie Chart)">
            <div class="h-64 flex items-center justify-center">
                <canvas id="pieChartOutcome"></canvas>
            </div>
        </x-card>

        <x-card title="Phân bổ Đảm bảo chất lượng đầu ra" subtitle="Biểu đồ tròn 2 (Pie Chart)">
            <div class="h-64 flex items-center justify-center">
                <canvas id="pieChartGuarantee"></canvas>
            </div>
        </x-card>

        <x-card title="So sánh buổi nghỉ và bài tập thiếu" subtitle="Biểu đồ cột (Bar Chart)">
            <div class="h-72">
                <canvas id="barChartViolations"></canvas>
            </div>
        </x-card>

        <x-card title="Biến động điểm giữa khóa và cuối khóa" subtitle="Biểu đồ đường (Line Chart)">
            <div class="h-72">
                <canvas id="lineChartScores"></canvas>
            </div>
        </x-card>
    </div>

    {{-- C. Bảng tổng hợp chi tiết từng học viên theo kỹ năng --}}
    <x-card title="Chi tiết kết quả tổng hợp theo từng học viên" :padding="false">
        <x-table>
            <x-slot:head>
                <tr>
                    <th rowspan="2" class="px-3 py-2 text-left text-xs font-semibold uppercase">Học viên</th>
                    <th rowspan="2" class="px-2 py-2 text-center text-xs font-semibold uppercase">Nghỉ</th>
                    <th rowspan="2" class="px-2 py-2 text-center text-xs font-semibold uppercase">Thiếu</th>
                    <th colspan="5" class="px-2 py-2 text-center text-xs font-semibold uppercase border-l border-white/20">Giữa khóa</th>
                    <th colspan="5" class="px-2 py-2 text-center text-xs font-semibold uppercase border-l border-white/20">Cuối khóa</th>
                    <th rowspan="2" class="px-3 py-2 text-center text-xs font-semibold uppercase border-l border-white/20">Đảm bảo</th>
                    <th rowspan="2" class="px-3 py-2 text-center text-xs font-semibold uppercase">Đầu ra</th>
                </tr>
                <tr class="bg-[#640909]">
                    <th class="px-2 py-1.5 text-center text-[11px] font-semibold border-l border-white/20">L</th>
                    <th class="px-2 py-1.5 text-center text-[11px] font-semibold">R</th>
                    <th class="px-2 py-1.5 text-center text-[11px] font-semibold">W</th>
                    <th class="px-2 py-1.5 text-center text-[11px] font-semibold">S</th>
                    <th class="px-2 py-1.5 text-center text-[11px] font-semibold">OA</th>
                    <th class="px-2 py-1.5 text-center text-[11px] font-semibold border-l border-white/20">L</th>
                    <th class="px-2 py-1.5 text-center text-[11px] font-semibold">R</th>
                    <th class="px-2 py-1.5 text-center text-[11px] font-semibold">W</th>
                    <th class="px-2 py-1.5 text-center text-[11px] font-semibold">S</th>
                    <th class="px-2 py-1.5 text-center text-[11px] font-semibold">OA</th>
                </tr>
            </x-slot:head>

            @forelse ($rows as $row)
                <tr class="hover:bg-slate-50">
                    <td class="px-3 py-2.5 font-medium text-slate-800 whitespace-nowrap">{{ $row->name }}</td>
                    <td class="px-2 py-2.5 text-center">{{ $row->total_absent }}</td>
                    <td class="px-2 py-2.5 text-center">{{ $row->total_missing }}</td>
                    <td class="px-2 py-2.5 text-center border-l border-slate-100">{{ $row->gk_listening ?? '—' }}</td>
                    <td class="px-2 py-2.5 text-center">{{ $row->gk_reading ?? '—' }}</td>
                    <td class="px-2 py-2.5 text-center">{{ $row->gk_writing ?? '—' }}</td>
                    <td class="px-2 py-2.5 text-center">{{ $row->gk_speaking ?? '—' }}</td>
                    <td class="px-2 py-2.5 text-center font-bold text-slate-800">{{ $row->midterm ?? '—' }}</td>
                    <td class="px-2 py-2.5 text-center border-l border-slate-100">{{ $row->ck_listening ?? '—' }}</td>
                    <td class="px-2 py-2.5 text-center">{{ $row->ck_reading ?? '—' }}</td>
                    <td class="px-2 py-2.5 text-center">{{ $row->ck_writing ?? '—' }}</td>
                    <td class="px-2 py-2.5 text-center">{{ $row->ck_speaking ?? '—' }}</td>
                    <td class="px-2 py-2.5 text-center font-bold text-sky-700">{{ $row->final ?? '—' }}</td>
                    <td class="px-3 py-2.5 text-center border-l border-slate-100">
                        <x-badge :variant="$row->guarantee === \App\Services\OutputEvaluationService::GUARANTEED ? 'success' : 'danger'">
                            {{ $row->guarantee === \App\Services\OutputEvaluationService::GUARANTEED ? 'Được đảm bảo' : 'Không đảm bảo' }}
                        </x-badge>
                    </td>
                    <td class="px-3 py-2.5 text-center">
                        <x-badge :status="$row->outcome" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="15" class="px-4 py-8 text-center text-slate-500">Không có dữ liệu học viên.</td>
                </tr>
            @endforelse
        </x-table>
    </x-card>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const data = @json($chartData);

    new Chart(document.getElementById('pieChartOutcome'), {
        type: 'pie',
        data: {
            labels: ['Đạt', 'Không đạt'],
            datasets: [{
                data: [data.outcome.passed, data.outcome.failed],
                backgroundColor: ['#10b981', '#ef4444'],
                borderColor: '#ffffff',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    new Chart(document.getElementById('pieChartGuarantee'), {
        type: 'pie',
        data: {
            labels: ['Được đảm bảo đầu ra', 'Không được đảm bảo đầu ra'],
            datasets: [{
                data: [data.guarantee.guaranteed, data.guarantee.not_guaranteed],
                backgroundColor: ['#0284c7', '#f59e0b'],
                borderColor: '#ffffff',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    new Chart(document.getElementById('barChartViolations'), {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Số buổi nghỉ',
                    data: data.absents,
                    backgroundColor: '#ef4444',
                    borderRadius: 4
                },
                {
                    label: 'Số bài tập thiếu',
                    data: data.missings,
                    backgroundColor: '#f59e0b',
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

    const lineDatasets = [
        {
            label: 'Giữa khóa (Overall)',
            data: data.midterms,
            borderColor: '#64748b',
            backgroundColor: '#64748b',
            tension: 0.25,
            spanGaps: false
        },
        {
            label: 'Cuối khóa (Overall)',
            data: data.finals,
            borderColor: '#C8102E',
            backgroundColor: '#C8102E',
            tension: 0.25,
            spanGaps: false
        }
    ];

    if (data.targetOverall !== null) {
        lineDatasets.push({
            label: 'Mục tiêu khóa học (' + data.targetOverall + ')',
            data: data.labels.map(() => data.targetOverall),
            borderColor: '#10b981',
            borderDash: [6, 4],
            pointRadius: 0
        });
    }

    new Chart(document.getElementById('lineChartScores'), {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: lineDatasets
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
});
</script>
@endpush
