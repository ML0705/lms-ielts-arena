@extends('layouts.taclassroom')
{{-- [M4 - Người 4] 2.1.15 Kết quả tổng kết và Phê duyệt. Dữ liệu tính sẵn ở OutputEvaluationService, view chỉ hiển thị. --}}

@section('title', 'Kết quả tổng kết - TA')

@section('taclassroom_content')
<h5 class="fw-bold mb-3">KẾT QUẢ TỔNG KẾT - {{ $class->class_name }}</h5>

<table class="table bg-white align-middle">
    <thead>
        <tr><th>Họ tên</th><th>Trạng thái</th><th>Buổi nghỉ</th><th>Thiếu bài</th><th>Giữa khóa</th><th>Cuối khóa</th><th>Đảm bảo đầu ra</th><th>Kết quả</th></tr>
    </thead>
    <tbody>
    @foreach ($rows as $row)
        <tr>
            <td>{{ $row->name }}</td>
            <td>{{ $row->status }}</td>
            <td>{{ $row->total_absent }}</td>
            <td>{{ $row->total_missing }}</td>
            <td>{{ $row->midterm ?? '—' }}</td>
            <td>{{ $row->final ?? '—' }}</td>
            <td>{{ $row->guarantee }}</td>
            <td>{{ $row->outcome }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

@if ($approved)
    <div class="alert alert-success">Đã phê duyệt tổng kết. Lớp đã kết thúc.</div>
@else
    @if ($blockingReasons)
        <div class="alert alert-warning"><strong>Chưa thể phê duyệt:</strong>
            <ul class="mb-0">@foreach ($blockingReasons as $reason)<li>{{ $reason }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" action="{{ route('ta.classes.summary.approve', $class) }}"
          onsubmit="return confirm('Phê duyệt tổng kết? Lớp sẽ chuyển sang Đã kết thúc và khóa chỉnh sửa.')">
        @csrf
        <button class="btn btn-success" @disabled($blockingReasons)>Phê duyệt</button>
    </form>
@endif
@endsection
