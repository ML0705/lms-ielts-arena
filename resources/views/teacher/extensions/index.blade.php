@extends('layouts.classroom')
{{-- [M3 - Người 3] 2.1.18 Yêu cầu gia hạn nộp bài của lớp: 3 tab, duyệt (chốt hạn mới) / từ chối (nhập lý do) --}}

@section('title', 'Yêu cầu gia hạn')

@section('classroom_content')
<h5 class="fw-bold mb-3">YÊU CẦU GIA HẠN - {{ $class->class_name }}</h5>
<ul class="nav nav-tabs mb-3">
    @foreach (['Chờ duyệt', 'Đã duyệt', 'Từ chối'] as $name)
        <li class="nav-item"><a class="nav-link {{ $tab === $name ? 'active' : '' }}" href="?tab={{ urlencode($name) }}">{{ $name }}</a></li>
    @endforeach
</ul>
<table class="table bg-white align-middle">
    <thead><tr><th>Học viên</th><th>Bài tập</th><th>Hạn xin</th><th>Lý do</th><th>Minh chứng</th><th>Ngày gửi</th><th></th></tr></thead>
    <tbody>
    @forelse ($extensions as $ext)
        <tr>
            <td>{{ $ext->student->name }}</td>
            <td>{{ $ext->distribution->assignment->title }}</td>
            <td>{{ $ext->desired_deadline->format('d/m/Y H:i') }}</td>
            <td>{{ $ext->reason }}</td>
            <td>@if ($ext->evidence_path)<a href="{{ route('files.extension-evidence', $ext) }}">Xem</a>@else — @endif</td>
            <td>{{ $ext->requested_at->format('d/m/Y H:i') }}</td>
            <td>
                @if ($tab === 'Chờ duyệt')
                    <form method="POST" action="{{ route('teacher.classes.extensions.approve', [$class, $ext]) }}" class="d-inline-flex gap-1">
                        @csrf
                        <input type="datetime-local" name="approved_deadline" class="form-control form-control-sm"
                               value="{{ $ext->desired_deadline->format('Y-m-d\TH:i') }}">
                        <button class="btn btn-sm btn-success">Duyệt</button>
                    </form>
                    <form method="POST" action="{{ route('teacher.classes.extensions.reject', [$class, $ext]) }}" class="d-inline-flex gap-1 mt-1">
                        @csrf
                        <input type="text" name="reject_reason" placeholder="Lý do từ chối" class="form-control form-control-sm" required>
                        <button class="btn btn-sm btn-outline-danger">Từ chối</button>
                    </form>
                @elseif ($tab === 'Đã duyệt')
                    Hạn mới: {{ $ext->approved_deadline->format('d/m/Y H:i') }}
                @else
                    {{ $ext->reject_reason }}
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-center text-muted">Không có yêu cầu.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $extensions->withQueryString()->links() }}
@endsection
