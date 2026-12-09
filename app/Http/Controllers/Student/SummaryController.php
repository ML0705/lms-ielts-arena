<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Services\OutputEvaluationService;
use App\Services\SummaryDashboardService;
use Illuminate\Support\Facades\Auth;

/**
 * [M4 - Người 4] Quy trình 2.1.15: Học viên xem kết quả tổng kết khóa học và Dashboard học tập cá nhân.
 * Route gắn 'role:student' và 'class.access:view'.
 */
class SummaryController extends Controller
{
    public function __construct(
        private OutputEvaluationService $evaluation,
        private SummaryDashboardService $dashboard,
    ) {}

    public function show(CourseClass $class)
    {
        $class->loadMissing('course');
        $student = Auth::user();
        $row = $this->evaluation->rows($class)->firstWhere('user_id', $student->id);
        $approved = $this->dashboard->isApproved($class) || $row?->approval_status === 'Đã duyệt';
        $courseTargets = $this->dashboard->courseTargets($class->course);
        $absentLimit = (int) config('lms.violation_absent', 5);
        $missingLimit = (int) config('lms.violation_missing', 9);

        return view('student.classes.summary', compact(
            'class',
            'student',
            'row',
            'approved',
            'courseTargets',
            'absentLimit',
            'missingLimit'
        ));
    }

    public function dashboard(CourseClass $class)
    {
        $studentId = Auth::id();
        $data = $this->dashboard->studentDashboard($class, $studentId);
        $approved = $this->dashboard->isApproved($class) || $data['row']?->approval_status === 'Đã duyệt';

        if (! $approved) {
            return redirect()
                ->route('student.classes.summary', $class)
                ->with('error', 'Kết quả tổng kết chưa được phê duyệt nên chưa thể xem Dashboard học tập cá nhân.');
        }

        return view('student.classes.summary_dashboard', $data);
    }
}
