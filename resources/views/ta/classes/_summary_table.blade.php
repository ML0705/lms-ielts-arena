@php
    // Giáo viên xem đầy đủ điểm từng kỹ năng (L/R/W/S) của giữa khóa và cuối khóa
    $showSkills = $showSkills ?? false;
@endphp

@if ($showSkills)
<x-table>
    <x-slot:head>
        <tr>
            <th rowspan="2" class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider w-14">STT</th>
            <th rowspan="2" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider">Họ tên</th>
            <th rowspan="2" class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider">Trạng thái</th>
            <th rowspan="2" class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider">Buổi nghỉ</th>
            <th rowspan="2" class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider">Thiếu bài</th>
            <th colspan="5" class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider border-l border-white/30">Giữa khóa</th>
            <th colspan="5" class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider border-l border-white/30">Cuối khóa</th>
            <th rowspan="2" class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider border-l border-white/30">Đảm bảo đầu ra</th>
            <th rowspan="2" class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider">Kết quả</th>
        </tr>
        <tr>
            @foreach (['gk', 'ck'] as $phase)
                <th class="px-2 py-2 text-center text-[11px] font-semibold uppercase tracking-wider border-l border-white/30">L</th>
                <th class="px-2 py-2 text-center text-[11px] font-semibold uppercase tracking-wider">R</th>
                <th class="px-2 py-2 text-center text-[11px] font-semibold uppercase tracking-wider">W</th>
                <th class="px-2 py-2 text-center text-[11px] font-semibold uppercase tracking-wider">S</th>
                <th class="px-2 py-2 text-center text-[11px] font-semibold uppercase tracking-wider">Overall</th>
            @endforeach
        </tr>
    </x-slot:head>
    @forelse ($rows as $row)
        <tr class="hover:bg-slate-50">
            <td class="px-4 py-3 text-center text-slate-500">{{ $loop->iteration }}</td>
            <td class="px-4 py-3 font-medium text-slate-800 {{ $showSkills ? 'min-w-[180px]' : '' }}">{{ $row->name }}</td>
            <td class="px-4 py-3 text-center">
                <x-badge :status="$row->status" />
            </td>
            <td class="px-4 py-3 text-center">
                <span class="{{ $row->total_absent >= config('lms.violation_absent', 5) ? 'font-bold text-red-700' : 'text-slate-700' }}">
                    {{ $row->total_absent }}
                </span>
            </td>
            <td class="px-4 py-3 text-center">
                <span class="{{ $row->total_missing >= config('lms.violation_missing', 9) ? 'font-bold text-red-700' : 'text-slate-700' }}">
                    {{ $row->total_missing }}
                </span>
            </td>
            @if ($showSkills)
                @foreach (['gk_listening', 'gk_reading', 'gk_writing', 'gk_speaking'] as $skillKey)
                    <td class="px-2 py-3 text-center text-slate-700 {{ $loop->first ? 'border-l border-slate-200' : '' }}">
                        {{ $row->{$skillKey} !== null ? number_format($row->{$skillKey}, 1) : '—' }}
                    </td>
                @endforeach
            @endif
            <td class="px-4 py-3 text-center font-semibold text-slate-800 {{ $showSkills ? 'bg-slate-50' : '' }}">
                {{ $row->midterm !== null ? number_format($row->midterm, 1) : '—' }}
            </td>
            @if ($showSkills)
                @foreach (['ck_listening', 'ck_reading', 'ck_writing', 'ck_speaking'] as $skillKey)
                    <td class="px-2 py-3 text-center text-slate-700 {{ $loop->first ? 'border-l border-slate-200' : '' }}">
                        {{ $row->{$skillKey} !== null ? number_format($row->{$skillKey}, 1) : '—' }}
                    </td>
                @endforeach
            @endif
            <td class="px-4 py-3 text-center font-semibold text-sky-700 {{ $showSkills ? 'bg-sky-50/60 border-r border-slate-200' : '' }}">
                {{ $row->final !== null ? number_format($row->final, 1) : '—' }}
            </td>
            <td class="px-4 py-3 text-center">
                <x-badge :variant="$row->guarantee === \App\Services\OutputEvaluationService::GUARANTEED ? 'success' : 'danger'">
                    {{ $row->guarantee }}
                </x-badge>
            </td>
            <td class="px-4 py-3 text-center">
                <x-badge :status="$row->outcome" />
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="{{ $showSkills ? 17 : 9 }}" class="px-4 py-8 text-center text-slate-500">
                Chưa có học viên nào thuộc diện xét tổng kết trong lớp này.
            </td>
        </tr>
    @endforelse
</x-table>
@else
<x-table :headers="[
    ['label' => 'STT', 'class' => 'text-center w-14'],
    ['label' => 'Họ tên', 'class' => 'text-left'],
    ['label' => 'Trạng thái', 'class' => 'text-center'],
    ['label' => 'Buổi nghỉ', 'class' => 'text-center'],
    ['label' => 'Thiếu bài', 'class' => 'text-center'],
    ['label' => 'Giữa khóa', 'class' => 'text-center'],
    ['label' => 'Cuối khóa', 'class' => 'text-center'],
    ['label' => 'Đảm bảo đầu ra', 'class' => 'text-center'],
    ['label' => 'Kết quả', 'class' => 'text-center'],
]">
    @forelse ($rows as $row)
        <tr class="hover:bg-slate-50">
            <td class="px-4 py-3 text-center text-slate-500">{{ $loop->iteration }}</td>
            <td class="px-4 py-3 font-medium text-slate-800 {{ $showSkills ? 'min-w-[180px]' : '' }}">{{ $row->name }}</td>
            <td class="px-4 py-3 text-center">
                <x-badge :status="$row->status" />
            </td>
            <td class="px-4 py-3 text-center">
                <span class="{{ $row->total_absent >= config('lms.violation_absent', 5) ? 'font-bold text-red-700' : 'text-slate-700' }}">
                    {{ $row->total_absent }}
                </span>
            </td>
            <td class="px-4 py-3 text-center">
                <span class="{{ $row->total_missing >= config('lms.violation_missing', 9) ? 'font-bold text-red-700' : 'text-slate-700' }}">
                    {{ $row->total_missing }}
                </span>
            </td>
            @if ($showSkills)
                @foreach (['gk_listening', 'gk_reading', 'gk_writing', 'gk_speaking'] as $skillKey)
                    <td class="px-2 py-3 text-center text-slate-700 {{ $loop->first ? 'border-l border-slate-200' : '' }}">
                        {{ $row->{$skillKey} !== null ? number_format($row->{$skillKey}, 1) : '—' }}
                    </td>
                @endforeach
            @endif
            <td class="px-4 py-3 text-center font-semibold text-slate-800 {{ $showSkills ? 'bg-slate-50' : '' }}">
                {{ $row->midterm !== null ? number_format($row->midterm, 1) : '—' }}
            </td>
            @if ($showSkills)
                @foreach (['ck_listening', 'ck_reading', 'ck_writing', 'ck_speaking'] as $skillKey)
                    <td class="px-2 py-3 text-center text-slate-700 {{ $loop->first ? 'border-l border-slate-200' : '' }}">
                        {{ $row->{$skillKey} !== null ? number_format($row->{$skillKey}, 1) : '—' }}
                    </td>
                @endforeach
            @endif
            <td class="px-4 py-3 text-center font-semibold text-sky-700 {{ $showSkills ? 'bg-sky-50/60 border-r border-slate-200' : '' }}">
                {{ $row->final !== null ? number_format($row->final, 1) : '—' }}
            </td>
            <td class="px-4 py-3 text-center">
                <x-badge :variant="$row->guarantee === \App\Services\OutputEvaluationService::GUARANTEED ? 'success' : 'danger'">
                    {{ $row->guarantee }}
                </x-badge>
            </td>
            <td class="px-4 py-3 text-center">
                <x-badge :status="$row->outcome" />
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="{{ $showSkills ? 17 : 9 }}" class="px-4 py-8 text-center text-slate-500">
                Chưa có học viên nào thuộc diện xét tổng kết trong lớp này.
            </td>
        </tr>
    @endforelse
</x-table>
@endif
