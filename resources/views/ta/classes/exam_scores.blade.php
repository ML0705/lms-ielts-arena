@extends('layouts.taclassroom')
{{-- [M2 - Người 2] 2.1.17 Điểm giữa khóa / cuối khóa: 2 tab, ô nhập bị khóa với Bảo lưu, Hủy hoặc đã phê duyệt. --}}

@section('title', 'Điểm giữa khóa / cuối khóa - TA')

@section('taclassroom_content')
<h5 class="fw-bold mb-3">ĐIỂM GIỮA KHÓA / CUỐI KHÓA - {{ $class->class_name }}</h5>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link {{ $tab === 'midterm' ? 'active' : '' }}" href="?tab=midterm">Giữa khóa</a></li>
    <li class="nav-item"><a class="nav-link {{ $tab === 'final' ? 'active' : '' }}" href="?tab=final">Cuối khóa</a></li>
</ul>

@php($prefix = $tab === 'midterm' ? 'gk' : 'ck')
<table class="table bg-white align-middle">
    <thead>
        <tr><th>Mã HV</th><th>Họ tên</th><th>Listening</th><th>Reading</th><th>Writing</th><th>Speaking</th><th>Overall</th><th>Phê duyệt</th><th></th></tr>
    </thead>
    <tbody>
    @foreach ($students as $student)
        @php($result = $results->get($student->id))
        @php($locked = ! in_array($student->pivot->status, ['Đang học', 'Tiếp tục học'], true) || ($result?->approval_status === 'Đã duyệt'))
        <tr>
            <td>{{ $student->code ?? $student->id }}</td>
            <td>{{ $student->name }}</td>
            @foreach (['listening', 'reading', 'writing', 'speaking'] as $skill)
                <td><input type="number" name="{{ $skill }}" form="score-{{ $student->id }}" min="0" max="9" step="0.5"
                           class="form-control form-control-sm" value="{{ $result?->{$prefix.'_'.$skill} }}" @disabled($locked)></td>
            @endforeach
            <td>{{ $tab === 'midterm' ? ($result?->midterm_grade ?? '—') : ($result?->final_grade ?? '—') }}</td>
            <td>{{ $result?->approval_status ?? 'Chờ' }}</td>
            <td>
                @unless ($locked)
                    {{-- form tách khỏi bảng, các ô nhập gắn vào bằng thuộc tính form="..." (HTML hợp lệ) --}}
                    <form id="score-{{ $student->id }}" method="POST" action="{{ route('ta.classes.exam-scores.store', [$class, $student]) }}">
                        @csrf
                        <input type="hidden" name="type" value="{{ $tab }}">
                        <button class="btn btn-sm btn-primary">Lưu</button>
                    </form>
                @endunless
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
<p class="text-muted small">Điểm từ 0 đến 9, bước 0.5. Có thể để trống kỹ năng không thi. Lần lưu sau ghi đè lần trước.</p>
@endsection
