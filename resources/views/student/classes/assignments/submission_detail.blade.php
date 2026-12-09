@extends('layouts.app')

@section('title', 'Chi tiết bài nộp')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-button :href="route('student.classes.assignments.detail', [$class->id, $distribution->id])" variant="outline" size="sm">
            ← Quay lại lịch sử bài làm
        </x-button>

        <x-button :href="route('student.classes.assignments.submissions.feedback', [$class->id, $distribution->id, $submission->id])" variant="primary" size="sm">
            Phản hồi với giáo viên
        </x-button>
    </div>

    @include('student.classes.assignments._submission_result_panel')

    <x-card class="text-center">
        <h3 class="text-base font-bold text-slate-800 mb-1">Bạn có thắc mắc hoặc phản hồi về bài chấm này?</h3>
        <p class="text-sm text-slate-500 mb-4">Hệ thống hỗ trợ trao đổi trực tiếp với Giảng viên phụ trách lớp học qua khung chat phản hồi.</p>
        <x-button :href="route('student.classes.assignments.submissions.feedback', [$class->id, $distribution->id, $submission->id])" variant="primary">
            Phản hồi
        </x-button>
    </x-card>
</div>
@endsection
