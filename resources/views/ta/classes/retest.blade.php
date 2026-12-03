@extends('layouts.taclassroom')
{{-- [M2 - Người 2] 2.1.16 Form điểm test lại. Không có ô Overall: hệ thống tự tính. --}}

@section('title', 'Điểm test lại - TA')

@section('taclassroom_content')
<h5 class="fw-bold mb-3">ĐIỂM TEST LẠI - {{ $user->name }} - {{ $class->class_name }}</h5>

<form method="POST" action="{{ route('ta.classes.reservations.retest.store', [$class, $user]) }}" class="bg-white p-3 rounded">
    @csrf
    <div class="row g-3">
        @foreach (['re_l' => 'Listening', 're_r' => 'Reading', 're_w' => 'Writing', 're_s' => 'Speaking'] as $field => $label)
            <div class="col-md-3">
                <label class="form-label">{{ $label }}</label>
                <input type="number" name="{{ $field }}" value="{{ old($field) }}" min="0" max="9" step="0.5" class="form-control @error($field) is-invalid @enderror">
                @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        @endforeach
    </div>
    <p class="text-muted small mt-2">Điểm từ 0 đến 9, bước 0.5. Có thể để trống kỹ năng không thi. Overall do hệ thống tự tính.
        Đạt khi Overall ≥ mục tiêu Overall của khóa học − 0.5.</p>
    <button class="btn btn-primary">Lưu và xét kết quả</button>
    <a href="{{ route('ta.classes.reservations.index', $class) }}" class="btn btn-link">Quay lại</a>
</form>
@endsection
