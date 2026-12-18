@extends('layouts.app')

@section('title', 'Điểm danh lớp học - TA')

@section('content')
<div
    class="space-y-6"
    x-data="attendanceMatrix({
        selectedSession: @js((string) old('selected_session_id', request('session', 'all'))),
        editableIds: @js($lessonSessions->where('is_editable', true)->pluck('id')->map(fn ($id) => (string) $id)->values()),
        studentIds: @js($students->pluck('id')->map(fn ($id) => (string) $id)->values())
    })"
>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-800">ĐIỂM DANH LỚP HỌC - {{ $class->class_name }}</h2>
            <p class="text-xs font-semibold text-slate-500">Khóa học chuyên môn: {{ $class->course->name ?? 'N/A' }}</p>
        </div>

        <div class="flex items-center gap-2">
            <label for="session-filter" class="text-xs font-semibold uppercase text-slate-500">Lọc theo buổi học:</label>
            <select
                id="session-filter"
                x-model="selectedSession"
                @change="clientError = ''"
                class="rounded-lg border border-red-300 bg-white px-3 py-1.5 text-sm font-semibold text-slate-800 focus:border-[#C8102E] focus:ring-[#C8102E]"
            >
                <option value="all">-- Tất cả các buổi --</option>
                @foreach($lessonSessions as $index => $session)
                    <option value="{{ $session->id }}">
                        Buổi {{ $index + 1 }} ({{ \Carbon\Carbon::parse($session->lesson_date)->format('d/m/Y') }})
                        @if($session->is_completed_attendance)
                            - Đã điểm danh
                        @elseif($session->is_editable)
                            - Đang mở
                        @endif
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    @if($isClassEnded)
        <div class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-800">
            Lớp học đã kết thúc. Dữ liệu điểm danh đang ở chế độ chỉ xem.
        </div>
    @elseif(!$hasEditableSession && $lessonSessions->isNotEmpty())
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Hiện chưa có buổi học nào đến ngày mở điểm danh.
        </div>
    @endif

    <div
        x-show="clientError"
        style="display: none;"
        class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700"
        x-text="clientError"
    ></div>

    <x-card>
        <form action="{{ route('ta.classes.attendance.store', $class->id) }}" method="POST" @submit="validateAttendance($event)" class="space-y-4">
            @csrf
            <input type="hidden" name="selected_session_id" :value="selectedSession">

            <x-table>
                <x-slot:head>
                    <tr>
                        <th rowspan="2" class="sticky left-0 z-20 bg-[#A00D25] px-2 py-3 text-center text-xs font-semibold uppercase border border-red-900/30 w-[56px] min-w-[56px] max-w-[56px]">STT</th>
                        <th rowspan="2" class="sticky left-[56px] z-20 bg-[#A00D25] px-2 py-3 text-center text-xs font-semibold uppercase border border-red-900/30 w-[96px] min-w-[96px] max-w-[96px]">Mã HV</th>
                        <th rowspan="2" class="sticky left-[152px] z-20 bg-[#A00D25] px-4 py-3 text-left text-xs font-semibold uppercase border border-red-900/30 w-[208px] min-w-[208px] max-w-[208px] shadow-[2px_0_6px_-2px_rgba(0,0,0,0.25)]">Họ tên</th>
                        @foreach($lessonSessions as $index => $session)
                            <th
                                colspan="2"
                                x-show="selectedSession === 'all' || selectedSession === '{{ $session->id }}'"
                                class="px-2 py-2 text-center text-xs font-semibold border border-red-900/30 whitespace-nowrap min-w-[96px] {{ !$session->is_editable ? 'bg-slate-700' : '' }}"
                            >
                                <div>Buổi {{ $index + 1 }}</div>
                                <div class="text-[11px] font-normal opacity-90">({{ \Carbon\Carbon::parse($session->lesson_date)->format('d/m') }})</div>
                                <div class="mt-1 flex flex-wrap justify-center gap-1">
                                    @if($session->is_completed_attendance)
                                        <span class="inline-block px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-semibold">Đã điểm danh</span>
                                    @endif
                                    @if(!$session->is_editable)
                                        <span class="inline-block px-1.5 py-0.5 rounded bg-white text-slate-800 text-[10px] font-semibold">
                                            {{ $today->lt($session->start_valid_date) ? 'Chưa mở' : 'Đã khóa' }}
                                        </span>
                                    @endif
                                </div>
                            </th>
                        @endforeach
                        <th rowspan="2" class="px-3 py-3 text-center text-xs font-semibold uppercase border border-red-900/30 whitespace-nowrap min-w-[110px]">Tổng buổi nghỉ</th>
                        <th rowspan="2" class="px-3 py-3 text-center text-xs font-semibold uppercase border border-red-900/30 whitespace-nowrap min-w-[140px]">
                            <div>Tổng số đơn xin nghỉ</div>
                            <div class="text-[10px] font-normal normal-case opacity-90">(đã duyệt / từ chối)</div>
                        </th>
                        <th rowspan="2" class="px-3 py-3 text-center text-xs font-semibold uppercase border border-red-900/30 whitespace-nowrap min-w-[120px]">Cảnh báo</th>
                    </tr>
                    <tr>
                        @foreach($lessonSessions as $session)
                            <th
                                x-show="selectedSession === 'all' || selectedSession === '{{ $session->id }}'"
                                class="px-2 py-1 text-center text-[11px] font-medium border border-red-900/30 whitespace-nowrap min-w-[48px]"
                            >Đủ</th>
                            <th
                                x-show="selectedSession === 'all' || selectedSession === '{{ $session->id }}'"
                                class="px-2 py-1 text-center text-[11px] font-medium border border-red-900/30 whitespace-nowrap min-w-[48px]"
                            >Vắng</th>
                        @endforeach
                    </tr>
                </x-slot:head>

                @forelse($students as $student)
                    @php
                        $totalAbsent = $absentCounts[$student->id] ?? 0;
                    @endphp
                    <tr class="group hover:bg-slate-50">
                        <td class="sticky left-0 z-10 bg-white group-hover:bg-slate-50 px-2 py-2.5 text-center border-r border-slate-100 w-[56px] min-w-[56px] max-w-[56px]">{{ $loop->iteration }}</td>
                        <td class="sticky left-[56px] z-10 bg-white group-hover:bg-slate-50 px-2 py-2.5 text-center font-semibold text-slate-600 border-r border-slate-100 w-[96px] min-w-[96px] max-w-[96px]">{{ $student->code ?? $student->id }}</td>
                        <td class="sticky left-[152px] z-10 bg-white group-hover:bg-slate-50 px-4 py-2.5 font-semibold text-slate-800 border-r border-slate-200 w-[208px] min-w-[208px] max-w-[208px] shadow-[2px_0_6px_-2px_rgba(15,23,42,0.12)]">
                            <div class="truncate" title="{{ $student->name }}">{{ $student->name }}</div>
                            @if($student->pivot?->status && $student->pivot->status !== 'Đang học')
                                <div class="mt-0.5">
                                    <x-badge :status="$student->pivot->status" />
                                </div>
                            @endif
                        </td>

                        @foreach($lessonSessions as $session)
                            @php
                                $oldStatus = old("attendance.{$session->id}.{$student->id}");
                                $currentStatus = $oldStatus ?? ($attendanceMatrix[$student->id][$session->id] ?? null);
                                $isPresent = in_array($currentStatus, ['present', 'Đủ'], true);
                                $isAbsent = in_array($currentStatus, ['absent', 'Vắng'], true);
                                $isReservedCell = isset($reservedCells[$student->id][$session->id]);
                            @endphp
                            @if($isReservedCell)
                            <td
                                colspan="2"
                                x-show="selectedSession === 'all' || selectedSession === '{{ $session->id }}'"
                                class="px-2 py-2.5 text-center border-r border-slate-100 bg-amber-50/70"
                                title="Buổi học trong thời gian bảo lưu, không cần điểm danh"
                            >
                                <span class="inline-block rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800 whitespace-nowrap">Bảo lưu</span>
                            </td>
                            @continue
                            @endif
                            <td
                                x-show="selectedSession === 'all' || selectedSession === '{{ $session->id }}'"
                                class="px-2 py-2.5 text-center border-r border-slate-100 {{ !$session->is_editable ? 'bg-slate-100' : '' }}"
                            >
                                <input
                                    type="radio"
                                    name="attendance[{{ $session->id }}][{{ $student->id }}]"
                                    value="present"
                                    class="text-emerald-600 focus:ring-emerald-500 disabled:opacity-60"
                                    @checked($isPresent)
                                    @disabled(!$session->is_editable)
                                >
                            </td>
                            <td
                                x-show="selectedSession === 'all' || selectedSession === '{{ $session->id }}'"
                                class="px-2 py-2.5 text-center border-r border-slate-100 {{ !$session->is_editable ? 'bg-slate-100' : '' }}"
                            >
                                <input
                                    type="radio"
                                    name="attendance[{{ $session->id }}][{{ $student->id }}]"
                                    value="absent"
                                    class="text-red-600 focus:ring-red-500 disabled:opacity-60"
                                    @checked($isAbsent)
                                    @disabled(!$session->is_editable)
                                >
                            </td>
                        @endforeach

                        <td class="px-3 py-2.5 text-center font-bold text-slate-800 border-r border-slate-100">{{ $totalAbsent }}</td>
                        @php $leaveCount = $leaveRequestCounts[$student->id] ?? ['approved' => 0, 'rejected' => 0, 'total' => 0]; @endphp
                        <td class="px-3 py-2.5 text-center border-r border-slate-100">
                            <div class="font-bold text-slate-800">{{ $leaveCount['total'] }}</div>
                            @if($leaveCount['total'] > 0)
                                <div class="text-[11px] text-slate-500 whitespace-nowrap">
                                    <span class="text-emerald-700">{{ $leaveCount['approved'] }} duyệt</span> · <span class="text-red-600">{{ $leaveCount['rejected'] }} từ chối</span>
                                </div>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-center">
                            @if($totalAbsent >= $warningLevel2)
                                <x-badge variant="danger">Mức 2 (Mất quyền bảo đảm)</x-badge>
                            @elseif($totalAbsent >= $warningLevel1)
                                <x-badge variant="warning">Mức 1</x-badge>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 6 + (count($lessonSessions) * 2) }}" class="px-4 py-8 text-center text-slate-500">
                            Không có học viên Đang học / Tiếp tục học trong lớp học này.
                        </td>
                    </tr>
                @endforelse
            </x-table>

            @if(!$isClassEnded && $hasEditableSession && $students->isNotEmpty() && $lessonSessions->isNotEmpty())
                <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                    <p class="flex-1 min-w-[240px] text-xs text-slate-500">
                        Học viên Bảo lưu / Hủy không hiển thị trong danh sách điểm danh. Buổi học trong thời gian bảo lưu được bỏ qua, không cần tích Đủ/Vắng. Cảnh báo mức 1 từ {{ $warningLevel1 }} buổi, mức 2 từ {{ $warningLevel2 }} buổi nghỉ.
                    </p>
                    <x-button type="submit" variant="primary">Xác nhận kết thúc</x-button>
                </div>
            @endif
        </form>
    </x-card>
</div>

@push('scripts')
<script>
window.attendanceMatrix = function (config) {
    return {
        selectedSession: config.selectedSession || 'all',
        editableIds: config.editableIds || [],
        studentIds: config.studentIds || [],
        clientError: '',
        validateAttendance(event) {
            this.clientError = '';
            const form = event.target;

            if (this.editableIds.length === 0) {
                event.preventDefault();
                this.clientError = 'Hiện không có buổi học nào trong thời gian được phép điểm danh.';
                return;
            }

            if (this.selectedSession !== 'all' && !this.editableIds.includes(this.selectedSession)) {
                event.preventDefault();
                this.clientError = 'Buổi học được chọn hiện chưa đến ngày học hoặc không thể chỉnh sửa.';
                return;
            }

            const targetIds = this.selectedSession === 'all'
                ? this.editableIds.filter(id => form.querySelector(`input[name^="attendance[${id}]["]:checked`))
                : [this.selectedSession];

            if (targetIds.length === 0) {
                event.preventDefault();
                this.clientError = 'Chưa điểm danh đủ danh sách. Vui lòng tích Đủ hoặc Vắng cho tất cả học viên trước khi xác nhận kết thúc.';
                return;
            }

            for (const sessionId of targetIds) {
                for (const studentId of this.studentIds) {
                    // Ô thuộc thời gian bảo lưu không có nút chọn -> bỏ qua
                    if (!form.querySelector(`input[name="attendance[${sessionId}][${studentId}]"]`)) continue;
                    const checked = form.querySelector(`input[name="attendance[${sessionId}][${studentId}]"]:checked`);
                    if (!checked) {
                        event.preventDefault();
                        this.clientError = 'Chưa điểm danh đủ danh sách. Vui lòng tích Đủ hoặc Vắng cho tất cả học viên trước khi xác nhận kết thúc.';
                        return;
                    }
                }
            }
        }
    };
};
</script>
@endpush
@endsection
