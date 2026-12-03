@extends('layouts.app')

@section('title', 'Tổng kết lớp học - Giảng viên')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-lg font-bold text-slate-800">BẢNG TỔNG KẾT LỚP HỌC - {{ $class->class_name }}</h2>
        <p class="text-xs font-semibold text-slate-500 mt-0.5">
            Khóa học chuyên môn: {{ $class->course->name ?? 'N/A' }} (Chuẩn đầu ra: {{ $class->course->output_overall ?? '—' }})
        </p>
    </div>

    <x-card :accent="true">
        <div class="text-xs font-semibold uppercase text-slate-500">Tổng số học viên</div>
        <div class="text-2xl font-bold text-slate-800 mt-1">{{ $students->count() }}</div>
    </x-card>

    <x-table :headers="[
        ['label' => 'STT', 'class' => 'text-center w-16'],
        ['label' => 'Mã học viên', 'class' => 'text-center'],
        ['label' => 'Họ tên học viên', 'class' => 'text-left'],
        ['label' => 'Điểm giữa khóa', 'class' => 'text-center'],
        ['label' => 'Điểm cuối khóa', 'class' => 'text-center'],
        ['label' => 'Tổng buổi nghỉ', 'class' => 'text-center'],
        ['label' => 'Tổng thiếu bài', 'class' => 'text-center'],
        ['label' => 'Trạng thái đầu ra', 'class' => 'text-center'],
    ]">
        @forelse($students as $index => $student)
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-3 text-center">{{ $index + 1 }}</td>
                <td class="px-4 py-3 text-center font-bold text-slate-600">{{ $student->id }}</td>
                <td class="px-4 py-3 font-semibold text-slate-800">{{ $student->name }}</td>
                <td class="px-4 py-3 text-center font-bold text-sky-700">{{ $student->midterm_grade ?? '—' }}</td>
                <td class="px-4 py-3 text-center font-bold text-sky-700">{{ $student->final_grade ?? '—' }}</td>
                <td class="px-4 py-3 text-center">
                    <span class="{{ $student->total_absent >= 5 ? 'text-red-700 font-bold bg-red-50 px-2 py-0.5 rounded' : 'text-slate-700' }}">
                        {{ $student->total_absent }}
                    </span>
                </td>
                <td class="px-4 py-3 text-center">
                    <span class="{{ $student->total_missing >= 9 ? 'text-red-700 font-bold bg-red-50 px-2 py-0.5 rounded' : 'text-slate-700' }}">
                        {{ $student->total_missing }}
                    </span>
                </td>
                <td class="px-4 py-3 text-center">
                    <x-badge :status="$student->output_status" />
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="px-4 py-10 text-center text-slate-500">
                    Không tìm thấy dữ liệu học viên trong danh sách tổng kết lớp này.
                </td>
            </tr>
        @endforelse
    </x-table>

    <div id="dashboardSection">
        <x-card title="DASHBOARD TỔNG KẾT & PHÂN TÍCH TIẾN ĐỘ LỚP HỌC" class="border-t-4 border-t-amber-500">
            <x-slot:actions>
                <x-badge variant="secondary">Số liệu thời gian thực</x-badge>
            </x-slot:actions>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div class="p-4 border border-slate-200 rounded-lg bg-slate-50">
                    <div class="text-xs font-medium text-slate-500 mb-1">Sĩ Số Lớp Học</div>
                    <div class="text-2xl font-bold text-slate-800">{{ $totalStudents }} <span class="text-xs font-normal text-slate-500">học viên</span></div>
                </div>
                <div class="p-4 border border-slate-200 rounded-lg bg-slate-50">
                    <div class="text-xs font-medium text-slate-500 mb-1">Tỷ Lệ Đạt Đầu Ra</div>
                    <div class="text-2xl font-bold text-emerald-600">{{ $passRate }}% <span class="text-xs font-normal text-slate-500">({{ $passedCount }} HV)</span></div>
                </div>
                <div class="p-4 border border-slate-200 rounded-lg bg-slate-50">
                    <div class="text-xs font-medium text-slate-500 mb-1">Tỷ Lệ Không Đạt</div>
                    <div class="text-2xl font-bold text-red-600">{{ $failRate }}% <span class="text-xs font-normal text-slate-500">({{ $failedCount }} HV)</span></div>
                </div>
                <div class="p-4 border border-slate-200 rounded-lg bg-slate-50">
                    <div class="text-xs font-medium text-slate-500 mb-1">Điểm Cuối Kỳ TB</div>
                    <div class="text-2xl font-bold text-sky-700">{{ $avgFinalGrade }} <span class="text-xs font-normal text-slate-500">/10</span></div>
                </div>
            </div>

            <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm text-amber-800">
                Hệ thống ghi nhận có tổng cộng <strong>{{ $totalStudentsMissing }}</strong> học viên đang bị tồn đọng bài tập chưa nộp hoặc nộp muộn quá hạn.
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center">
                <div class="md:col-span-4 flex flex-col items-center md:border-r md:border-slate-200 md:pr-6">
                    <h3 class="text-sm font-bold text-slate-600 mb-3 text-center">Biểu đồ tỷ lệ kết quả đầu ra</h3>
                    <div class="w-full max-w-[240px]">
                        <canvas id="pieChartOutput"></canvas>
                    </div>
                </div>
                <div class="md:col-span-8">
                    <h3 class="text-sm font-bold text-slate-600 mb-3">Biểu đồ giám sát vi phạm Chuyên cần &amp; Thiếu bài tập từng học viên</h3>
                    <div class="w-full h-[300px]">
                        <canvas id="barChartViolations"></canvas>
                    </div>
                </div>
            </div>
        </x-card>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    function scrollToDashboard() {
        const element = document.getElementById("dashboardSection");
        if (element) {
            element.scrollIntoView({ behavior: "smooth", block: "start" });
        }
    }

    document.addEventListener("DOMContentLoaded", function() {
        const rawData = {!! json_encode($chartData) !!};

        const ctxPie = document.getElementById('pieChartOutput').getContext('2d');
        new Chart(ctxPie, {
            type: 'pie',
            data: {
                labels: ['Đạt đầu ra', 'Không đạt'],
                datasets: [{
                    data: [rawData.passed, rawData.failed],
                    backgroundColor: ['#198754', '#dc3545'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: { legend: { position: 'bottom' } }
            }
        });

        const ctxBar = document.getElementById('barChartViolations').getContext('2d');
        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: rawData.labels,
                datasets: [
                    {
                        label: 'Số buổi nghỉ học',
                        data: rawData.absents,
                        backgroundColor: '#e74c3c',
                        borderRadius: 4,
                        barPercentage: 0.8,
                        categoryPercentage: 0.7
                    },
                    {
                        label: 'Số lần thiếu bài tập',
                        data: rawData.missings,
                        backgroundColor: '#f39c12',
                        borderRadius: 4,
                        barPercentage: 0.8,
                        categoryPercentage: 0.7
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { ticks: { font: { size: 11 } }, grid: { display: false } },
                    y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 11 } }, title: { display: true, text: 'Số lần vi phạm', font: { weight: 'bold' } } }
                },
                plugins: {
                    legend: { position: 'top' },
                    tooltip: { mode: 'index', intersect: false }
                }
            }
        });
    });
</script>
@endsection
