@extends('layouts.taclassroom')
{{-- [M2 - Người 2] 2.1.16 Học viên của lớp: Bảo lưu / Hủy / Test lại. View chỉ hiển thị, không truy vấn. --}}

@section('title', 'Học viên của lớp - TA')

@section('taclassroom_content')
<h5 class="fw-bold mb-3">HỌC VIÊN CỦA LỚP - {{ $class->class_name }}</h5>

<table class="table table-hover bg-white align-middle">
    <thead>
        <tr><th>Mã học viên</th><th>Họ tên</th><th>Trạng thái</th><th>Ngày bảo lưu</th><th>Điểm test lại</th><th class="text-end">Hành động</th></tr>
    </thead>
    <tbody>
    @forelse ($students as $student)
        @php($status = $student->pivot->status)
        <tr>
            <td>{{ $student->code ?? $student->id }}</td>
            <td>{{ $student->name }}</td>
            <td><span class="badge bg-secondary">{{ $status }}</span></td>
            <td>{{ $student->pivot->reserved_at ? \Illuminate\Support\Carbon::parse($student->pivot->reserved_at)->format('d/m/Y') : '—' }}</td>
            <td>{{ $student->pivot->re_overall ?? '—' }}</td>
            <td class="text-end">
                @unless ($ended)
                    @if ($status === 'Đang học')
                        <form method="POST" action="{{ route('ta.classes.reservations.reserve', [$class, $student]) }}" class="d-inline"
                              onsubmit="return confirm('Chuyển học viên sang trạng thái Bảo lưu? Học viên sẽ không vào được lớp này trong thời gian bảo lưu.')">
                            @csrf
                            <button class="btn btn-sm btn-outline-warning">Bảo lưu</button>
                        </form>
                    @endif
                    @if ($status === 'Bảo lưu')
                        <a href="{{ route('ta.classes.reservations.retest', [$class, $student]) }}" class="btn btn-sm btn-outline-primary">Nhập điểm test lại</a>
                    @endif
                    @if (in_array($status, ['Đang học', 'Tiếp tục học', 'Bảo lưu'], true))
                        <form method="POST" action="{{ route('ta.classes.reservations.cancel', [$class, $student]) }}" class="d-inline"
                              onsubmit="return confirm('Hủy học viên khỏi lớp học? Tài khoản học viên không bị khóa.')">
                            @csrf
                            <button class="btn btn-sm btn-outline-danger">Hủy</button>
                        </form>
                    @endif
                @endunless
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-center text-muted">Lớp chưa có học viên.</td></tr>
    @endforelse
    </tbody>
</table>
@endsection
