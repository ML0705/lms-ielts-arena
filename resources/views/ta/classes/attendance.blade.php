@extends('layouts.app')

@section('title', 'Điểm danh lớp học - TA')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-800">QUẢN LÝ LỚP HỌC - {{ $class->class_name }}</h2>
            <p class="text-xs font-semibold text-slate-500">Khóa học chuyên môn: {{ $class->course->name ?? 'N/A' }}</p>
        </div>

        <select id="session-filter" class="rounded-lg border border-red-300 bg-white px-3 py-1.5 text-sm font-semibold text-slate-800 focus:border-[#990000] focus:ring-[#990000]">
            <option value="all">-- Tất cả các buổi --</option>
            @foreach($lessonSessions as $index => $session)
                <option value="{{ $session->id }}">
                    Buổi {{ $index + 1 }} ({{ \Carbon\Carbon::parse($session->lesson_date)->format('d/m/Y') }})
                </option>
            @endforeach
        </select>
    </div>

    <x-card>
        <form action="{{ route('ta.classes.attendance.store', $class->id) }}" method="POST" class="space-y-4">
            @csrf
            <x-table>
                <x-slot:head>
                    <tr>
                        <th rowspan="2" class="px-3 py-3 text-center text-xs font-semibold uppercase border border-red-900/30">STT</th>
                        <th rowspan="2" class="px-4 py-3 text-left text-xs font-semibold uppercase border border-red-900/30 min-w-[180px]">Họ và tên</th>
                        @foreach($lessonSessions as $index => $session)
                            <th colspan="2" class="session-col px-2 py-2 text-center text-xs font-semibold border border-red-900/30 {{ !$session->is_editable ? 'bg-slate-600' : '' }}" data-session-id="{{ $session->id }}">
                                <div>Buổi {{ $index + 1 }}</div>
                                <div class="text-[11px] font-normal opacity-90">({{ \Carbon\Carbon::parse($session->lesson_date)->format('d/m') }})</div>
                                @if(!$session->is_editable)
                                    <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-white text-slate-800 text-[10px] font-semibold">Đã khóa</span>
                                @endif
                            </th>
                        @endforeach
                        <th rowspan="2" class="px-3 py-3 text-center text-xs font-semibold uppercase border border-red-900/30">Tổng vắng</th>
                        <th rowspan="2" class="px-3 py-3 text-center text-xs font-semibold uppercase border border-red-900/30">Cảnh báo</th>
                    </tr>
                    <tr>
                        @foreach($lessonSessions as $session)
                            <th class="session-col px-2 py-1 text-center text-[11px] font-medium border border-red-900/30" data-session-id="{{ $session->id }}">Đủ</th>
                            <th class="session-col px-2 py-1 text-center text-[11px] font-medium border border-red-900/30" data-session-id="{{ $session->id }}">Vắng</th>
                        @endforeach
                    </tr>
                </x-slot:head>

                @forelse($students as $key => $student)
                    @php $totalAbsent = 0; @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2.5 text-center border-r border-slate-100">{{ $key + 1 }}</td>
                        <td class="px-4 py-2.5 font-semibold text-slate-800 border-r border-slate-100">{{ $student->name }}</td>

                        @foreach($lessonSessions as $session)
                            @php
                                $dbStatus = $attendanceMatrix[$student->id][$session->id] ?? null;
                                $currentStatus = $dbStatus ?? 'present';
                                if ($currentStatus === 'absent') {
                                    $totalAbsent++;
                                }
                            @endphp
                            <td class="session-col px-2 py-2.5 text-center border-r border-slate-100 {{ !$session->is_editable ? 'bg-slate-100' : '' }}" data-session-id="{{ $session->id }}">
                                <input
                                    type="radio"
                                    name="attendance[{{ $session->id }}][{{ $student->id }}]"
                                    value="present"
                                    class="text-emerald-600 focus:ring-emerald-500"
                                    {{ $currentStatus === 'present' ? 'checked' : '' }}
                                    {{ !$session->is_editable ? 'disabled' : '' }}
                                >
                            </td>
                            <td class="session-col px-2 py-2.5 text-center border-r border-slate-100 {{ !$session->is_editable ? 'bg-slate-100' : '' }}" data-session-id="{{ $session->id }}">
                                <input
                                    type="radio"
                                    name="attendance[{{ $session->id }}][{{ $student->id }}]"
                                    value="absent"
                                    class="text-red-600 focus:ring-red-500"
                                    {{ $currentStatus === 'absent' ? 'checked' : '' }}
                                    {{ !$session->is_editable ? 'disabled' : '' }}
                                >
                            </td>
                        @endforeach

                        <td class="px-3 py-2.5 text-center font-bold text-slate-800 border-r border-slate-100">{{ $totalAbsent }}</td>
                        <td class="px-3 py-2.5 text-center">
                            @if($totalAbsent >= 5)
                                <x-badge variant="danger">Mức 2</x-badge>
                            @elseif($totalAbsent >= 3)
                                <x-badge variant="warning">Mức 1</x-badge>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 4 + (count($lessonSessions) * 2) }}" class="px-4 py-8 text-center text-slate-500">
                            Không tìm thấy dữ liệu học viên trong lớp học này.
                        </td>
                    </tr>
                @endforelse
            </x-table>

            @if($students->isNotEmpty() && $lessonSessions->isNotEmpty())
                <div class="flex justify-end">
                    <x-button type="submit" variant="primary">Lưu thay đổi điểm danh</x-button>
                </div>
            @endif
        </form>
    </x-card>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const sessionFilter = document.getElementById('session-filter');
    const sessionColumns = document.querySelectorAll('.session-col');

    sessionFilter.addEventListener('change', function () {
        const selectedSessionId = this.value;
        sessionColumns.forEach(col => {
            if (selectedSessionId === 'all' || col.getAttribute('data-session-id') === selectedSessionId) {
                col.style.display = '';
            } else {
                col.style.display = 'none';
            }
        });
    });
});
</script>
@endsection
