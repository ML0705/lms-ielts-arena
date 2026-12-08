<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Services\OutputEvaluationService;
use App\Services\SummaryApprovalService;
use App\Services\SummaryDashboardService;

/**
 * [M4 - Người 4] Quy trình 2.1.15: Giáo viên xem kết quả tổng kết (chỉ xem, không có nút Phê duyệt)
 * và xem Dashboard tổng hợp sau khi Trợ lý lớp học đã phê duyệt.
 * Route gắn 'role:teacher' và 'class.assigned'.
 */
class ClassroomSummaryController extends Controller
{
    public function __construct(
        private OutputEvaluationService $evaluation,
        private SummaryApprovalService $approval,
        private SummaryDashboardService $dashboard,
    ) {}

    public function index(CourseClass $class)
    {
        $class->loadMissing('course');
        $rows = $this->evaluation->rows($class);
        $blockingReasons = $this->approval->blockingReasons($class);
        $approved = $this->dashboard->isApproved($class);
        $courseTargets = $this->dashboard->courseTargets($class->course);

        return view('teacher.classes.summary', compact('class', 'rows', 'blockingReasons', 'approved', 'courseTargets'));
    }

    public function dashboard(CourseClass $class)
    {
        if (! $this->dashboard->isApproved($class)) {
            return redirect()
                ->route('teacher.classroom.summary', $class)
                ->with('error', 'Kết quả tổng kết chưa được phê duyệt nên chưa thể xem Dashboard tổng hợp.');
        }

        return view('teacher.classes.summary_dashboard', $this->dashboard->classDashboard($class));
    }
}
