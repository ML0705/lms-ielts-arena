<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LessonSession;
use App\Models\User;
use App\Services\LeaveRequestService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LeaveRequestController extends Controller
{
    public function __construct(private LeaveRequestService $leaveRequests) {}

    /**
     * Hiển thị danh sách đơn xin nghỉ và form tạo mới
     */
    public function index()
    {
        $student = Auth::user();

        $requests = LeaveRequest::where('user_id', $student->id)
            ->with(['lessonSession.courseClass.course', 'approver'])
            ->latest()
            ->get();

        $draftRequests    = $requests->filter(fn ($r) => in_array($r->status, ['Nháp', 'draft'], true));
        $pendingRequests  = $requests->filter(fn ($r) => in_array($r->status, ['Chờ duyệt', 'pending'], true));
        $approvedRequests = $requests->filter(fn ($r) => in_array($r->status, ['Đã duyệt', 'approved'], true));
        $rejectedRequests = $requests->filter(fn ($r) => in_array($r->status, ['Từ chối', 'rejected'], true));

        $classOptions = $this->leaveRequests->classOptions($student);
        $isAccountLocked = $student->status === User::STATUS_INACTIVE;
        $rejectReasons = $this->leaveRequests->rejectReasonsFor($rejectedRequests);

        return view('student.leave_requests.index', compact(
            'draftRequests',
            'pendingRequests',
            'approvedRequests',
            'rejectedRequests',
            'classOptions',
            'isAccountLocked',
            'rejectReasons'
        ));
    }

    /**
     * Thêm mới đơn xin nghỉ (Lưu nháp hoặc Gửi luôn)
     */
    public function store(Request $request)
    {
        $validated = $request->validate(
            $this->rules() + ['action' => 'nullable|in:save_draft,submit_now'],
            $this->messages()
        );

        $session = LessonSession::findOrFail($validated['lesson_session_id']);
        $action = $validated['action'] ?? 'save_draft';

        try {
            $leaveRequest = $this->leaveRequests->create(
                Auth::user(),
                $session,
                $validated['reason'],
                $request->file('attachment'),
                $action
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->back()->with(
            'success',
            $leaveRequest->status === 'Chờ duyệt' ? 'Gửi đơn xin nghỉ thành công!' : 'Lưu đơn thành công'
        );
    }

    /**
     * Cập nhật thông tin đơn (Dành cho đơn Nháp)
     */
    public function update(Request $request, $id)
    {
        $leaveRequest = LeaveRequest::where('user_id', Auth::id())->findOrFail($id);
        $validated = $request->validate($this->rules(), $this->messages());
        $session = LessonSession::findOrFail($validated['lesson_session_id']);

        try {
            $this->leaveRequests->update(
                $leaveRequest,
                Auth::user(),
                $session,
                $validated['reason'],
                $request->file('attachment')
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Cập nhật đơn thành công');
    }

    /**
     * Gửi đơn từ trạng thái Nháp sang Chờ duyệt
     */
    public function submit($id)
    {
        $leaveRequest = LeaveRequest::where('user_id', Auth::id())->findOrFail($id);

        try {
            $this->leaveRequests->submit($leaveRequest, Auth::user());
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Gửi đơn xin nghỉ thành công!');
    }

    /**
     * Thu hồi đơn từ Chờ duyệt quay về Nháp
     */
    public function withdraw($id)
    {
        $leaveRequest = LeaveRequest::where('user_id', Auth::id())->findOrFail($id);

        try {
            $this->leaveRequests->withdraw($leaveRequest);
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Thu hồi đơn thành công');
    }

    /**
     * Xóa đơn (Chỉ áp dụng với đơn Nháp hoặc đơn đang Chờ duyệt)
     */
    public function destroy($id)
    {
        $leaveRequest = LeaveRequest::where('user_id', Auth::id())->findOrFail($id);

        try {
            $this->leaveRequests->delete($leaveRequest);
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Xóa đơn thành công');
    }

    /**
     * Xem / tải file minh chứng của chính học viên trên đĩa local
     */
    public function attachment(Request $request, LeaveRequest $leaveRequest)
    {
        abort_unless((int) $leaveRequest->user_id === (int) Auth::id(), 403);
        abort_unless($leaveRequest->attachment && Storage::disk('local')->exists($leaveRequest->attachment), 404);

        $ext = pathinfo($leaveRequest->attachment, PATHINFO_EXTENSION);
        $filename = $ext !== '' ? "minh-chung-don-nghi.{$ext}" : 'minh-chung-don-nghi';

        return $request->boolean('download')
            ? Storage::disk('local')->download($leaveRequest->attachment, $filename)
            : Storage::disk('local')->response($leaveRequest->attachment, $filename);
    }

    private function rules(): array
    {
        $mimes = config('lms.upload.evidence_mimes', 'pdf,jpg,jpeg,png');
        $maxKb = (int) config('lms.upload.evidence_max_kb', 2048);

        return [
            'lesson_session_id' => 'required|exists:lesson_sessions,id',
            'reason'            => 'required|string|max:1000',
            'attachment'        => ['nullable', 'file', "mimes:{$mimes}", "max:{$maxKb}"],
        ];
    }

    private function messages(): array
    {
        $mimes = strtoupper(str_replace(',', ', ', config('lms.upload.evidence_mimes', 'pdf,jpg,jpeg,png')));
        $maxMb = round(((int) config('lms.upload.evidence_max_kb', 2048)) / 1024, 1);

        return [
            'lesson_session_id.required' => 'Vui lòng chọn lớp học.',
            'reason.required'            => 'Vui lòng nhập lý do nghỉ học.',
            'attachment.mimes'           => "File minh chứng không đúng định dạng (chỉ chấp nhận {$mimes}). Vui lòng tải lại file.",
            'attachment.max'             => "File minh chứng vượt quá dung lượng cho phép (tối đa {$maxMb}MB). Vui lòng tải lại file.",
        ];
    }
}
