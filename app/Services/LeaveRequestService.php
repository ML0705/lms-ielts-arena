<?php

namespace App\Services;

use App\Enums\ClassMemberStatus;
use App\Models\CourseClass;
use App\Models\LeaveRequest;
use App\Models\LessonSession;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * [M2 - Người 2] Quy trình 2.1.6: Học viên tạo, sửa, xóa, gửi và thu hồi đơn xin nghỉ học.
 */
class LeaveRequestService
{
    public function __construct(private NotificationService $notifications) {}

    /**
     * Danh sách tất cả lớp học viên tham gia kèm trạng thái, thông báo chặn (nếu có) và các buổi học.
     *
     * @return array<int, array<string, mixed>>
     */
    public function classOptions(User $student): array
    {
        $classes = $student->courseClasses()
            ->with([
                'course',
                'lessonSessions' => fn ($q) => $q->orderBy('lesson_date', 'desc'),
            ])
            ->get();

        return $classes->map(function (CourseClass $class) use ($student) {
            $memberStatus = $class->pivot?->status;
            $blockedMessage = $this->blockedReason($student, $class, $memberStatus);

            return [
                'id' => $class->id,
                'class_name' => $class->class_name,
                'course_name' => $class->course?->name ?? 'Chưa xác định',
                'member_status' => $memberStatus,
                'can_submit' => $blockedMessage === null,
                'blocked_message' => $blockedMessage,
                'sessions' => $class->lessonSessions->map(fn (LessonSession $session) => [
                    'id' => $session->id,
                    'label' => 'Buổi ngày ' . Carbon::parse($session->lesson_date)->format('d/m/Y'),
                ])->values()->all(),
            ];
        })->values()->all();
    }

    public function create(User $student, LessonSession $session, string $reason, ?UploadedFile $attachment, string $action): LeaveRequest
    {
        $this->assertCanApply($student, $session);

        $attachmentPath = $attachment?->store('leave_attachments', 'local');
        $status = $action === 'submit_now' ? 'Chờ duyệt' : 'Nháp';

        $leaveRequest = LeaveRequest::create([
            'reason' => $reason,
            'attachment' => $attachmentPath,
            'status' => $status,
            'user_id' => $student->id,
            'lesson_session_id' => $session->id,
            'submitted_at' => $status === 'Chờ duyệt' ? now() : null,
        ]);

        if ($status === 'Chờ duyệt') {
            $this->notifications->notifyLeaveRequestSubmitted($leaveRequest);
        }

        return $leaveRequest;
    }

    public function update(LeaveRequest $leaveRequest, User $student, LessonSession $session, string $reason, ?UploadedFile $attachment): LeaveRequest
    {
        if (! in_array($leaveRequest->status, ['Nháp', 'draft'], true)) {
            throw new DomainException('Chỉ có thể chỉnh sửa đơn ở trạng thái Nháp.');
        }

        $this->assertCanApply($student, $session);

        if ($attachment) {
            if ($leaveRequest->attachment) {
                Storage::disk('local')->delete($leaveRequest->attachment);
            }
            $leaveRequest->attachment = $attachment->store('leave_attachments', 'local');
        }

        $leaveRequest->lesson_session_id = $session->id;
        $leaveRequest->reason = $reason;
        $leaveRequest->save();

        return $leaveRequest;
    }

    public function submit(LeaveRequest $leaveRequest, User $student): LeaveRequest
    {
        if (! in_array($leaveRequest->status, ['Nháp', 'draft'], true)) {
            throw new DomainException('Đơn này đã được gửi hoặc xử lý trước đó.');
        }

        $leaveRequest->loadMissing('lessonSession.courseClass');
        $this->assertCanApply($student, $leaveRequest->lessonSession);

        $leaveRequest->update([
            'status' => 'Chờ duyệt',
            'submitted_at' => now(),
        ]);

        $this->notifications->notifyLeaveRequestSubmitted($leaveRequest);

        return $leaveRequest;
    }

    public function withdraw(LeaveRequest $leaveRequest): LeaveRequest
    {
        if (! in_array($leaveRequest->status, ['Chờ duyệt', 'pending'], true)) {
            throw new DomainException('Không thể thu hồi đơn đã được xét duyệt.');
        }

        $leaveRequest->update([
            'status' => 'Nháp',
            'submitted_at' => null,
        ]);

        return $leaveRequest;
    }

    public function delete(LeaveRequest $leaveRequest): void
    {
        if (in_array($leaveRequest->status, ['Đã duyệt', 'approved', 'Từ chối', 'rejected'], true)) {
            throw new DomainException('Không thể xóa đơn đã xét duyệt.');
        }

        if ($leaveRequest->attachment) {
            Storage::disk('local')->delete($leaveRequest->attachment);
        }

        $leaveRequest->delete();
    }

    public function assertCanApply(User $student, LessonSession $session): void
    {
        if ($student->status === User::STATUS_INACTIVE) {
            throw new DomainException('Tài khoản của bạn đang bị khóa. Bạn không thể tạo hoặc gửi đơn xin nghỉ học.');
        }

        $session->loadMissing('courseClass');
        $class = $session->courseClass;
        if (! $class) {
            throw new DomainException('Không tìm thấy lớp học của buổi học đã chọn.');
        }

        $row = DB::table('class_user')
            ->where('course_class_id', $class->id)
            ->where('user_id', $student->id)
            ->first(['status']);

        if (! $row) {
            throw new DomainException('Bạn không thuộc lớp học của buổi học đã chọn.');
        }

        $reason = $this->blockedReason($student, $class, $row->status);
        if ($reason !== null) {
            throw new DomainException($reason);
        }
    }

    private function blockedReason(User $student, CourseClass $class, ?string $memberStatusValue): ?string
    {
        if ($student->status === User::STATUS_INACTIVE) {
            return 'Tài khoản của bạn đang bị khóa. Bạn không thể tạo hoặc gửi đơn xin nghỉ học.';
        }

        $status = $memberStatusValue ? ClassMemberStatus::tryFrom($memberStatusValue) : null;
        if (! $status || ! $status->canAttend()) {
            return $status?->blockedMessage() ?? 'Bạn không thể tạo đơn xin nghỉ cho lớp học này.';
        }

        if ($class->status === config('lms.class_status_ended')) {
            return 'Lớp học đã kết thúc, bạn không thể tạo đơn xin nghỉ.';
        }

        return null;
    }
}
