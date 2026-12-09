<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AnswerSpeaking;
use App\Models\AssignmentDistribution;
use App\Models\CourseClass;
use App\Models\Submission;
use App\Services\FeedbackService;
use App\Services\TeacherGradingService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * [M4 - Người 4] Quy trình 2.1.13 & 2.1.14: Danh sách bài nộp, chấm điểm / sửa điểm,
 * phát audio Speaking trên đĩa local và trao đổi phản hồi với học viên.
 * Route gắn 'role:teacher' và 'class.assigned'.
 */
class SubmissionController extends Controller
{
    public function __construct(
        private TeacherGradingService $grading,
        private FeedbackService $feedback,
    ) {}

    public function index(Request $request, CourseClass $class, AssignmentDistribution $distribution)
    {
        $data = $this->grading->listSubmissions($class, $distribution, $request->query('status'));

        return view('teacher.submissions.index', $data);
    }

    public function grade(CourseClass $class, Submission $submission)
    {
        $data = $this->grading->gradeFormData($class, $submission);

        return view('teacher.submissions.grade', $data);
    }

    public function postGrade(Request $request, CourseClass $class, Submission $submission)
    {
        try {
            $this->grading->gradeSubmission($class, $submission, Auth::user(), $request->all());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('teacher.submissions.index', [$class->id, $submission->assignment_distribution_id])
            ->with('success', 'Đã lưu điểm chấm bài và cập nhật IELTS Band Score thành công!');
    }

    public function speakingAudio(CourseClass $class, Submission $submission, AnswerSpeaking $answerSpeaking)
    {
        return $this->grading->streamSpeakingAudio($class, $submission, $answerSpeaking);
    }

    public function feedbackChat(CourseClass $class, Submission $submission)
    {
        $data = $this->feedback->teacherFeedbackData($class, $submission);

        return view('teacher.submissions.feedback', $data);
    }

    public function sendFeedback(Request $request, CourseClass $class, Submission $submission)
    {
        $validated = $request->validate([
            'content' => 'required|string|max:1000',
        ], [
            'content.required' => 'Vui lòng nhập nội dung phản hồi.',
        ]);

        $this->feedback->sendTeacherFeedback($class, $submission, Auth::user(), $validated['content']);

        return redirect()->back()->with('success', 'Gửi phản hồi thành công!');
    }
}
