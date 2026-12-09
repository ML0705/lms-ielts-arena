<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AssignmentDistribution;
use App\Models\CourseClass;
use App\Models\Submission;
use App\Services\DeadlineService;
use App\Services\FeedbackService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * [M4 - Người 4] Quy trình 2.1.14: Học viên xem chi tiết kết quả cùng khung chat phản hồi và gửi thắc mắc cho giáo viên.
 */
class FeedbackController extends Controller
{
    public function __construct(
        private FeedbackService $feedback,
        private DeadlineService $deadlines,
    ) {}

    public function show(CourseClass $class, AssignmentDistribution $distribution, Submission $submission)
    {
        if (! $this->deadlines->canRevealAnswers($distribution)) {
            return redirect()
                ->route('student.classes.assignments.detail', [$class->id, $distribution->id])
                ->with('error', 'Chỉ xem được chi tiết bài làm và phản hồi sau khi hết hạn nộp muộn nhất và không còn yêu cầu gia hạn chờ duyệt.');
        }

        $data = $this->feedback->studentFeedbackData($class, $distribution, $submission, Auth::user());

        return view('student.classes.assignments.feedback', $data);
    }

    public function send(Request $request, CourseClass $class, AssignmentDistribution $distribution, Submission $submission)
    {
        if (! $this->deadlines->canRevealAnswers($distribution)) {
            return redirect()
                ->route('student.classes.assignments.detail', [$class->id, $distribution->id])
                ->with('error', 'Chỉ gửi được phản hồi sau khi hết hạn nộp muộn nhất và không còn yêu cầu gia hạn chờ duyệt.');
        }

        $validated = $request->validate([
            'content' => 'required|string|max:1000',
        ], [
            'content.required' => 'Vui lòng nhập nội dung phản hồi.',
        ]);

        try {
            $this->feedback->sendStudentFeedback(
                $class,
                $distribution,
                $submission,
                Auth::user(),
                $validated['content']
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Gửi phản hồi đến giảng viên thành công!');
    }
}
