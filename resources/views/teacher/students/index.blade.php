@extends('layouts.app')

@section('title', 'Quản lý lớp học - Danh sách học viên')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('teacher.dashboard') }}" class="text-base font-bold text-slate-800 hover:text-[#C8102E]">
                ← LỚP HỌC - {{ $class->class_name }}
            </a>
            <div class="text-xs font-bold text-slate-500 mt-0.5">Tổng số học viên: {{ $students->total() }}</div>
        </div>

        <select id="session-filter" class="rounded-lg border border-red-300 bg-white px-3 py-1.5 text-sm font-semibold text-slate-800 focus:border-[#C8102E] focus:ring-[#C8102E]">
            <option value="all">-- Tất cả các buổi --</option>
            @foreach($class->lessonSessions as $index => $session)
                <option value="{{ $session->id }}">
                    Buổi {{ $index + 1 }} ({{ date('d/m/Y', strtotime($session->lesson_date)) }})
                </option>
            @endforeach
        </select>
    </div>

    <x-table>
        <x-slot:head>
            <tr>
                <th class="px-3 py-3 text-center text-xs font-semibold uppercase">STT</th>
                <th class="px-3 py-3 text-center text-xs font-semibold uppercase">Mã số HV</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Họ và tên</th>
                @foreach($class->lessonSessions as $index => $session)
                    <th class="session-col px-3 py-3 text-center text-xs font-semibold uppercase" data-session-id="{{ $session->id }}">
                        Buổi {{ $index + 1 }}
                    </th>
                @endforeach
                <th class="px-3 py-3 text-center text-xs font-semibold uppercase">Tổng thiếu bài</th>
                <th class="px-3 py-3 text-center text-xs font-semibold uppercase">Cảnh báo</th>
            </tr>
        </x-slot:head>

        @foreach ($students as $index => $student)
            <tr class="hover:bg-slate-50">
                <td class="px-3 py-3 text-center">{{ ($students->currentPage() - 1) * $students->perPage() + $index + 1 }}</td>
                <td class="px-3 py-3 text-center font-medium text-slate-600">{{ $student->id }}</td>
                <td class="px-4 py-3 font-semibold text-slate-800">{{ $student->name }}</td>

                @foreach($class->lessonSessions as $session)
                    @php
                        $status = $student->session_statuses[$session->id] ?? 'Chưa đến';
                    @endphp
                    <td class="session-col px-3 py-3 text-center" data-session-id="{{ $session->id }}">
                        @if($status === 'Thiếu')
                            <x-badge status="Thiếu" />
                        @elseif($status === 'Đủ')
                            <x-badge status="Đủ" />
                        @else
                            <span class="text-slate-400 font-bold">—</span>
                        @endif
                    </td>
                @endforeach

                <td class="px-3 py-3 text-center font-bold text-slate-800">{{ $student->total_missing }}</td>
                <td class="px-3 py-3 text-center font-bold {{ $student->alarm_level !== '—' ? 'text-red-600' : 'text-slate-400' }}">
                    {{ $student->alarm_level }}
                </td>
            </tr>
        @endforeach
    </x-table>

    <div class="mt-4">
        {{ $students->links() }}
    </div>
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
