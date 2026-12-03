@extends('layouts.student')

@section('title', 'Học viên - Trang chủ')

@section('student_content')
<div class="text-center mb-5">
    <h3 class="fw-bold" style="letter-spacing: 1px; color: #990000;">BẢNG ĐIỀU KHIỂN HỌC VIÊN</h3>
    <p class="text-muted fw-medium">Học kỳ II - Năm học 2026 | Hôm nay là ngày {{ date('d/m/Y') }}</p>
</div>

@if(!empty($isAccountLocked))
    <div class="alert alert-warning border-0 shadow-sm mb-4" role="alert">
        <i class="bi bi-lock-fill me-2"></i>
        Tài khoản của bạn đang bị khóa. Bạn chỉ xem được kết quả các lớp đã kết thúc
    </div>
@endif

<div class="d-flex justify-content-between align-items-center mb-4">
    <form action="{{ route('student.dashboard') }}" method="GET" class="position-relative" style="width: 320px;">
        <span class="position-absolute top-50 start-0 translate-middle-y ps-3 text-muted">
            <i class="bi bi-search"></i>
        </span>
        <input type="text" name="search" value="{{ request('search') }}" class="form-control ps-5 border-secondary-subtle" placeholder="Tìm nhanh tên lớp..." style="border-radius: 6px; height: 42px;">
    </form>
    <div class="text-muted fw-semibold">Học viên: <span class="text-dark">{{ Auth::user()->name }}</span></div>
</div>

<div class="table-responsive shadow-sm rounded" style="border-radius: 8px;">
    <table class="table table-bordered text-center align-middle">
        <thead style="background-color: #7A0C0C; color: white;">
            <tr>
                <th>STT</th>
                <th>Tên lớp</th>
                <th>Số học viên</th>
                <th>Khóa học</th>
                <th>Trạng thái</th>
                <th>Hành động</th>
            </tr>
        </thead>

        <tbody>
            @forelse($classes as $key => $class)
            @php
                $memberStatus = $class->pivot?->status
                    ? \App\Enums\ClassMemberStatus::tryFrom($class->pivot->status)
                    : null;
                $isReserved = $memberStatus === \App\Enums\ClassMemberStatus::BaoLuu;
                $isFinished = (bool) $memberStatus?->isFinished();
            @endphp
            @continue($memberStatus === \App\Enums\ClassMemberStatus::Huy)
            <tr class="{{ $isReserved ? 'opacity-50' : '' }}">
                <td>{{ $key + 1 }}</td>

                <td>{{ $class->class_name }}</td>

                <td>{{ $class->students_count }}</td>

                <td>{{ $class->course->name ?? '' }}</td>

                <td>
                    @if($isReserved)
                        <span class="badge"
                            style="background-color: #E2E3E5; color: #41464B; padding: 8px 16px; border-radius: 20px;">
                            Đang bảo lưu
                        </span>
                    @elseif($isFinished)
                        <span class="badge"
                            style="background-color: #F8D7DA; color: #721C24; padding: 8px 16px; border-radius: 20px;">
                            Đã kết thúc
                        </span>
                    @else
                        <span class="badge"
                            style="background-color: #D4EDDA; color: #155724; padding: 8px 16px; border-radius: 20px;">
                            {{ $memberStatus?->value ?? $class->status }}
                        </span>
                    @endif
                </td>

                <td>
                    @if($isReserved)
                        <button type="button" class="btn btn-sm btn-secondary px-3" style="border-radius: 5px;" disabled>
                            Chi tiết
                        </button>
                    @elseif($isFinished)
                        <a href="{{ route('student.classes.show', $class->id) }}"
                        class="btn btn-sm btn-outline-secondary px-3"
                        style="border-radius: 5px;">
                            Chỉ xem
                        </a>
                    @else
                        <a href="{{ route('student.classes.show', $class->id) }}"
                        class="btn btn-sm text-white px-3"
                        style="background-color: #4A90E2; border-radius: 5px;">
                            Chi tiết
                        </a>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-muted py-4">Bạn chưa được xếp vào lớp học nào.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection