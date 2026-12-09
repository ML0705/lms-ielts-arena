<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AnswerSpeaking;
use App\Models\AssignmentDistribution;
use App\Models\CourseClass;
use App\Models\Submission;
use App\Services\DeadlineService;
use App\Services\StudentExamService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * [M4 - Người 4] Quy trình 2.1.12 & 2.1.14: Nộp bài (thủ công, tự động hết giờ / thoát màn hình) và xem chi tiết bài đã nộp.
 */
class SubmissionController extends Controller
{
    public function __construct(
        private StudentExamService $examService,
        private DeadlineService $deadlines,
    ) {}

    public function submit(Request $request, CourseClass $class, AssignmentDistribution $distribution)
    {
        try {
            $submission = $this->examService->submitExam(
                $class,
                $distribution,
                Auth::user(),
                $request->all(),
                $request->file('answers_speaking', [])
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('student.classes.assignments.detail', [$class->id, $distribution->id])
                ->with('error', $e->getMessage());
        }

        $message = match ($submission->submit_method) {
            StudentExamService::SUBMIT_TIMEOUT => 'Nộp bài thành công! Hệ thống đã tự động nộp bài do hết giờ làm bài.',
            StudentExamService::SUBMIT_EXIT => 'Nộp bài thành công! Hệ thống đã tự động nộp bài do thoát màn hình làm bài.',
            default => $submission->status === 'submitted'
                ? 'Nộp bài thành công! Bài làm đã được chuyển sang bước chấm Writing/Speaking.'
                : 'Nộp bài thành công! Bài làm đã được chấm tự động và tính Overall.',
        };

        return redirect()
            ->route('student.classes.assignments.detail', [$class->id, $distribution->id])
            ->with('success', $message);
    }

    public function show(CourseClass $class, AssignmentDistribution $distribution, Submission $submission)
    {
        if (! $this->deadlines->canRevealAnswers($distribution)) {
            return redirect()
                ->route('student.classes.assignments.detail', [$class->id, $distribution->id])
                ->with('error', 'Chỉ xem được chi tiết bài làm sau khi hết hạn nộp muộn nhất và không còn yêu cầu gia hạn chờ duyệt.');
        }

        $data = $this->examService->submissionDetailData($class, $distribution, $submission, Auth::user());

        return view('student.classes.assignments.submission_detail', $data);
    }

    public function speakingAudio(
        CourseClass $class,
        AssignmentDistribution $distribution,
        Submission $submission,
        AnswerSpeaking $answerSpeaking
    ) {
        if (! $this->deadlines->canRevealAnswers($distribution)) {
            abort(403);
        }

        $distribution->loadMissing('lessonSession');
        abort_unless(
            (int) $distribution->lessonSession?->course_class_id === (int) $class->id
                && (int) $submission->assignment_distribution_id === (int) $distribution->id
                && (int) $submission->user_id === (int) Auth::id()
                && (int) $answerSpeaking->submission_id === (int) $submission->id,
            404
        );

        $path = $answerSpeaking->audio_file_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
