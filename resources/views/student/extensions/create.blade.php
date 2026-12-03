@extends('layouts.student_classroom')
{{-- [M3 - Người 3] 2.1.18 Form xin gia hạn nộp bài --}}

@section('title', 'Xin gia hạn nộp bài')

@section('class_content')
<h5 class="fw-bold mb-3">XIN GIA HẠN NỘP BÀI</h5>
<form method="POST" enctype="multipart/form-data" class="bg-white p-3 rounded"
      action="{{ route('student.classes.extensions.store', [$class, $distribution]) }}">
    @csrf
    <p><strong>Bài tập:</strong> {{ $distribution->assignment->title }}</p>
    <p><strong>Hạn nộp hiện tại:</strong> {{ $currentDeadline->format('d/m/Y H:i') }}</p>
    <div class="mb-3">
        <label class="form-label">Hạn muốn gia hạn đến</label>
        <input type="datetime-local" name="desired_deadline" value="{{ old('desired_deadline') }}" class="form-control @error('desired_deadline') is-invalid @enderror">
        @error('desired_deadline')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label class="form-label">Lý do xin nộp muộn</label>
        <textarea name="reason" rows="3" class="form-control @error('reason') is-invalid @enderror">{{ old('reason') }}</textarea>
        @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label class="form-label">File minh chứng (tùy chọn; .pdf, .jpg, .jpeg, .png; tối đa 2MB)</label>
        <input type="file" name="evidence" accept=".pdf,.jpg,.jpeg,.png" class="form-control @error('evidence') is-invalid @enderror">
        @error('evidence')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <button class="btn btn-primary">Gửi yêu cầu</button>
</form>
@endsection
