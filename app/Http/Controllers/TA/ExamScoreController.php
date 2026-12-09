<?php

namespace App\Http\Controllers\TA;

use App\Http\Controllers\Controller;
use App\Http\Requests\TA\ExamScoreRequest;
use App\Models\CourseClass;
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
        $scoreboard = $this->results->getScoreboard($class);
        $students = $scoreboard['students'];
        $results = $scoreboard['results'];
        $ended = $class->status === config('lms.class_status_ended');

        return view('ta.classes.exam_scores', compact('class', 'students', 'results', 'tab', 'ended'));
    }

    public function store(ExamScoreRequest $request, CourseClass $class, User $user)
    {
        $tab = $request->validated('type');

        try {
            $this->results->recordScores(
                $class,
                $user,
                $tab,
                $request->safe()->only(['listening', 'reading', 'writing', 'speaking'])
            );
        } catch (DomainException $e) {
            return redirect()->route('ta.classes.exam-scores.index', ['class' => $class, 'tab' => $tab])
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->route('ta.classes.exam-scores.index', ['class' => $class, 'tab' => $tab])
            ->with('success', 'Lưu điểm thành công');
    }
}
