<?php

namespace App\Http\Controllers\TA;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Services\OutputEvaluationService;
use App\Services\SummaryApprovalService;
use DomainException;
use Illuminate\Support\Facades\Auth;

// [M4 - Người 4] Quy trình 2.1.15: Kết quả tổng kết và Phê duyệt của Trợ lý lớp học.
// THAY cho TAClassController::summary() và approveSummary() (chuyển logic sang Service, bỏ gửi cảnh báo mỗi lần mở trang).
// Route gắn 'role:ta' và 'class.assigned'.
class SummaryController extends Controller
{
    public function __construct(
        private OutputEvaluationService $evaluation,
        private SummaryApprovalService $approval,
    ) {}

    public function show(CourseClass $class)
    {
        $rows = $this->evaluation->rows($class);
        $blockingReasons = $this->approval->blockingReasons($class);
        $approved = $class->status === config('lms.class_status_ended');

        return view('ta.classes.summary', compact('class', 'rows', 'blockingReasons', 'approved'));
    }

    public function approve(CourseClass $class)
    {
        try {
            $count = $this->approval->approve($class, Auth::user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Phê duyệt tổng kết thành công cho {$count} học viên. Lớp đã kết thúc.");
    }
}
