<?php

namespace App\Http\Controllers\TA;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\LeaveRequest;
use App\Services\LeaveRequestService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LeaveRequestController extends Controller
{
    public function __construct(private LeaveRequestService $leaveRequests) {}

    /**
     * Xem đơn xin nghỉ của một lớp học cụ thể do TA phụ trách
     */
    public function index($classId)
    {
        $ta = Auth::user();
        $class = CourseClass::findOrFail($classId);

        abort_unless($ta->classes()->where('course_classes.id', $class->id)->exists(), 403, 'Bạn không có quyền truy cập dữ liệu lớp học này.');

        $requests = LeaveRequest::whereHas('lessonSession', function ($q) use ($classId) {
            $q->where('course_class_id', $classId);
        })
            ->with(['student', 'lessonSession.courseClass', 'approver'])
            ->latest()
            ->get();

        $pendingRequests  = $requests->filter(fn ($r) => in_array($r->status, ['pending', 'Chờ duyệt'], true));
        $approvedRequests = $requests->filter(fn ($r) => in_array($r->status, ['approved', 'Đã duyệt'], true));
        $rejectedRequests = $requests->filter(fn ($r) => in_array($r->status, ['rejected', 'Từ chối'], true));
        $rejectReasons = $this->leaveRequests->rejectReasonsFor($rejectedRequests);

        return view('ta.classes.leave_requests', compact('class', 'pendingRequests', 'approvedRequests', 'rejectedRequests', 'rejectReasons'));
    }

    /**
     * Xử lý Duyệt hoặc Từ chối đơn xin nghỉ
     */
    public function update(Request $request, $id)
    {
        $leaveRequest = LeaveRequest::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:approved,rejected,Đã duyệt,Từ chối',
            'reject_reason' => 'required_if:status,rejected,Từ chối|nullable|string|max:1000',
        ], [
            'reject_reason.required_if' => 'Vui lòng nhập lý do từ chối.',
            'reject_reason.max' => 'Lý do từ chối không được vượt quá 1000 ký tự.',
        ]);

        try {
            $tab = $this->leaveRequests->taReview(
                $leaveRequest,
                Auth::user(),
                $validated['status'],
                $validated['reject_reason'] ?? null
            );
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()
            ->with('tab', $tab)
            ->with('success', 'Cập nhật trạng thái đơn xin nghỉ thành công!');
    }

    /**
     * Hoàn tác đơn đã duyệt / đã từ chối quay về Chờ duyệt và xóa trạng thái điểm danh buổi đó
     */
    public function revert($id)
    {
        $leaveRequest = LeaveRequest::findOrFail($id);

        try {
            $this->leaveRequests->taRevert($leaveRequest, Auth::user());
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()
            ->with('tab', 'pending')
            ->with('success', 'Hoàn tác đơn thành công');
    }

    /**
     * Xem / tải file minh chứng của học viên trên đĩa local
     */
    public function attachment(Request $request, CourseClass $class, LeaveRequest $leaveRequest)
    {
        $leaveRequest->loadMissing('lessonSession');
        abort_unless((int) $leaveRequest->lessonSession?->course_class_id === (int) $class->id, 404);
        $this->leaveRequests->assertTaOwnsLeaveRequest($leaveRequest, Auth::user());
        abort_unless($leaveRequest->attachment && Storage::disk('local')->exists($leaveRequest->attachment), 404);

        $ext = pathinfo($leaveRequest->attachment, PATHINFO_EXTENSION);
        $filename = $ext !== '' ? "minh-chung-don-nghi.{$ext}" : 'minh-chung-don-nghi';

        return $request->boolean('download')
            ? Storage::disk('local')->download($leaveRequest->attachment, $filename)
            : Storage::disk('local')->response($leaveRequest->attachment, $filename);
    }
}
