<?php

namespace App\Http\Controllers\TA;

use App\Http\Controllers\Controller;
use App\Http\Requests\TA\ExamScoreRequest;
use App\Models\CourseClass;
use App\Models\LearningResult;
use App\Models\User;
use App\Services\LearningResultService;
use DomainException;

// [M2 - Người 2] Quy trình 2.1.17: Trợ lý nhập điểm giữa khóa / cuối khóa (thi ngoài hệ thống).
// Route gắn 'role:ta' và 'class.assigned'.
class ExamScoreController extends Controller
{
    public function __construct(private LearningResultService $results) {}

    public function index(CourseClass $class)
    {
        $tab = request('tab') === LearningResultService::FINAL ? LearningResultService::FINAL : LearningResultService::MIDTERM;
        $students = $class->students()->get();
        $results = LearningResult::where('course_class_id', $class->id)->get()->keyBy('user_id');

        return view('ta.classes.exam_scores', compact('class', 'students', 'results', 'tab'));
    }

    public function store(ExamScoreRequest $request, CourseClass $class, User $user)
    {
        try {
            $this->results->recordScores($class, $user, $request->type,
                $request->safe()->only(['listening', 'reading', 'writing', 'speaking']));
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Lưu điểm thành công');
    }
}
