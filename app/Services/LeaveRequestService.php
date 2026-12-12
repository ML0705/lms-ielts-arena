<?php

namespace App\Services;

use App\Enums\ClassMemberStatus;
use App\Models\Attendance;
use App\Models\CourseClass;
use App\Models\LeaveRequest;
use App\Models\LessonSession;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * [M2 - Người 2] Quy trình 2.1.6: Học viên tạo, sửa, xóa, gửi và thu hồi đơn xin nghỉ học.
 */
class LeaveRequestService
{
    private const REJECT_TYPE_PREFIX = 'leave_request_rejected:';

    private const REJECT_MARKER = 'Lý do: ';

    public function __construct(
        private NotificationService $notifications,
        private AttendanceService $attendance,
    ) {}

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

        if (! $leaveRequest->lesson_session_id) {
            throw new DomainException('Vui lòng chọn lớp học.');
        }

        if (trim((string) $leaveRequest->reason) === '') {
            throw new DomainException('Vui lòng nhập lý do nghỉ học.');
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

    /**
     * [M2 - 2.1.7] Trợ lý duyệt hoặc từ chối đơn xin nghỉ, đồng thời tích điểm danh và gửi thông báo + email.
     *
     * @return string Tab đích để giao diện chuyển tới ('approved' | 'rejected')
     */
    public function taReview(LeaveRequest $leaveRequest, User $ta, string $decision, ?string $rejectReason = null): string
    {
        $leaveRequest->loadMissing('student', 'lessonSession.courseClass');
        $this->assertTaOwnsLeaveRequest($leaveRequest, $ta);

        if (! in_array($leaveRequest->status, ['Chờ duyệt', 'pending'], true)) {
            throw new DomainException('Chỉ có thể xử lý đơn đang ở trạng thái Chờ duyệt.');
        }

        $isApproved = in_array($decision, ['approved', 'Đã duyệt'], true);
        $cleanRejectReason = $rejectReason !== null ? trim($rejectReason) : '';
        if (! $isApproved && $cleanRejectReason === '') {
            throw new DomainException('Vui lòng nhập lý do từ chối.');
        }

        $newStatus = $isApproved ? 'Đã duyệt' : 'Từ chối';
        $attendanceStatus = $isApproved ? 'present' : 'absent';
        $tab = $isApproved ? 'approved' : 'rejected';

        DB::transaction(function () use ($leaveRequest, $ta, $newStatus, $attendanceStatus) {
            $leaveRequest->update([
                'status' => $newStatus,
                'approver_id' => $ta->id,
            ]);

            Attendance::updateOrCreate(
                [
                    'lesson_session_id' => $leaveRequest->lesson_session_id,
                    'user_id' => $leaveRequest->user_id,
                ],
                ['status' => $attendanceStatus]
            );
        });

        $className = $leaveRequest->lessonSession?->courseClass?->class_name ?? '';
        $date = $leaveRequest->lessonSession?->lesson_date
            ? Carbon::parse($leaveRequest->lessonSession->lesson_date)->format('d/m/Y')
            : '';
        $statusLabel = $isApproved ? 'đã được duyệt' : 'đã bị từ chối';
        $content = "Đơn xin nghỉ học của bạn tại lớp {$className} (buổi ngày {$date}) {$statusLabel}.";
        $notificationType = 'leave_request_updated';
        if (! $isApproved) {
            $content .= ' ' . self::REJECT_MARKER . $cleanRejectReason;
            $notificationType = self::REJECT_TYPE_PREFIX . $leaveRequest->id;
        }

        $this->notifications->send(
            'Kết quả đơn xin nghỉ học',
            $content,
            $leaveRequest->student,
            $ta->id,
            $notificationType,
            true,
            meta: [
                'class_id' => $leaveRequest->lessonSession?->course_class_id,
                'leave_request_id' => $leaveRequest->id,
            ]
        );

        if ($isApproved && $leaveRequest->lessonSession?->courseClass && $leaveRequest->student) {
            $this->attendance->reconcileStudentWarnings($leaveRequest->lessonSession->courseClass, $leaveRequest->student);
        }

        return $tab;
    }

    /**
     * Lấy ghi chú lý do từ chối mới nhất của từng đơn (lưu trong notifications để không phải sửa CSDL).
     *
     * @return array<int, string>
     */
    public function rejectReasonsFor(Collection $rejectedRequests): array
    {
        $ids = $rejectedRequests->pluck('id')->filter()->values();
        if ($ids->isEmpty()) {
            return [];
        }

        $types = $ids->map(fn ($id) => self::REJECT_TYPE_PREFIX . $id)->all();

        $notifications = Notification::whereIn('type', $types)
            ->orderByDesc('id')
            ->get(['id', 'type', 'content']);

        $reasons = [];
        foreach ($notifications as $notification) {
            $requestId = (int) Str::after((string) $notification->type, self::REJECT_TYPE_PREFIX);
            if ($requestId <= 0 || array_key_exists($requestId, $reasons)) {
                continue;
            }

            if (Str::contains($notification->content, self::REJECT_MARKER)) {
                $reasons[$requestId] = trim(Str::after($notification->content, self::REJECT_MARKER));
            }
        }

        return $reasons;
    }

    /**
     * [M2 - 2.1.7] Trợ lý hoàn tác đơn đã duyệt / từ chối về Chờ duyệt và xóa tích điểm danh của buổi đó.
     */
    public function taRevert(LeaveRequest $leaveRequest, User $ta): void
    {
        $leaveRequest->loadMissing('student', 'lessonSession.courseClass');
        $this->assertTaOwnsLeaveRequest($leaveRequest, $ta);

        if (! in_array($leaveRequest->status, ['Đã duyệt', 'approved', 'Từ chối', 'rejected'], true)) {
            throw new DomainException('Chỉ có thể hoàn tác đơn ở trạng thái Đã duyệt hoặc Đã từ chối.');
        }

        DB::transaction(function () use ($leaveRequest) {
            $leaveRequest->update([
                'status' => 'Chờ duyệt',
                'approver_id' => null,
            ]);

            Attendance::where('lesson_session_id', $leaveRequest->lesson_session_id)
                ->where('user_id', $leaveRequest->user_id)
                ->delete();
        });

        if ($leaveRequest->lessonSession?->courseClass && $leaveRequest->student) {
            $this->attendance->reconcileStudentWarnings($leaveRequest->lessonSession->courseClass, $leaveRequest->student);
        }

        $className = $leaveRequest->lessonSession?->courseClass?->class_name ?? '';
        $date = $leaveRequest->lessonSession?->lesson_date
            ? Carbon::parse($leaveRequest->lessonSession->lesson_date)->format('d/m/Y')
            : '';

        $this->notifications->send(
            'Hoàn tác xử lý đơn xin nghỉ học',
            "Đơn xin nghỉ học của bạn tại lớp {$className} (buổi ngày {$date}) đã được chuyển lại về trạng thái Chờ duyệt.",
            $leaveRequest->student,
            $ta->id,
            'leave_request_reverted',
            true,
            meta: [
                'class_id' => $leaveRequest->lessonSession?->course_class_id,
                'leave_request_id' => $leaveRequest->id,
            ]
        );
    }

    public function assertTaOwnsLeaveRequest(LeaveRequest $leaveRequest, User $ta): void
    {
        $leaveRequest->loadMissing('lessonSession');
        $classId = $leaveRequest->lessonSession?->course_class_id;

        $assigned = $classId && DB::table('class_user')
            ->where('course_class_id', $classId)
            ->where('user_id', $ta->id)
            ->exists();

        abort_unless($assigned, 403, 'Bạn không có quyền truy cập đơn xin nghỉ của lớp học này.');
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
