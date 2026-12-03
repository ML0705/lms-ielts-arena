<?php

namespace App\Services;

use App\Enums\ClassMemberStatus;
use App\Models\AssignmentDistribution;
use App\Models\AssignmentExtension;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * [M3 - Người 3] Quy trình 2.1.18: xin và duyệt gia hạn nộp bài cho RIÊNG một học viên.
 *  - Học viên xin trước khi hết hạn của mình, còn lượt làm, không có yêu cầu nào đang chờ.
 *  - Giáo viên đã giao bài duyệt (chốt hạn mới, không sau ngày kết thúc lớp) hoặc từ chối kèm lý do.
 *  - Từ chối khi hạn cũ đã qua: gọi AssignmentStatusService để tự nộp bài trắng và xét Đủ/Thiếu bài ngay.
 * Số lần làm bài giữ nguyên.
 */
class ExtensionService
{
    public function __construct(
        private DeadlineService $deadlines,
        private NotificationService $notifications,
    ) {}

    /** Điều kiện hiện nút "Xin gia hạn" (2.1.18 HĐ4) */
    public function canRequest(AssignmentDistribution $distribution, User $student): bool
    {
        return $this->reasonCannotRequest($distribution, $student) === null;
    }

    public function request(AssignmentDistribution $distribution, User $student, array $data, ?UploadedFile $evidence): AssignmentExtension
    {
        if ($reason = $this->reasonCannotRequest($distribution, $student)) {
            throw new DomainException($reason);
        }

        $class = $distribution->lessonSession->courseClass;
        $current = $this->deadlines->forStudent($distribution, $student->id);
        $desired = Carbon::parse($data['desired_deadline']);
        if ($desired->lte($current)) {
            throw new DomainException('Hạn muốn gia hạn phải sau hạn nộp hiện tại.');
        }
        if ($class->end_date && $desired->gt(Carbon::parse($class->end_date)->endOfDay())) {
            throw new DomainException('Hạn muốn gia hạn không được sau ngày kết thúc lớp.');
        }

        $extension = AssignmentExtension::create([
            'reason' => $data['reason'],
            'evidence_path' => $evidence?->store('extension-evidence', 'local'),
            'requested_at' => now(),
            'desired_deadline' => $desired,
            'status' => AssignmentExtension::PENDING,
            'assignment_distribution_id' => $distribution->id,
            'user_id' => $student->id,
        ]);

        $this->notifications->send(
            'Yêu cầu gia hạn nộp bài',
            "{$student->name} xin gia hạn bài \"{$distribution->assignment->title}\" đến {$desired->format('d/m/Y H:i')}.",
            $distribution->teacher, $student->id, 'extension'
        );

        return $extension;
    }

    public function approve(AssignmentExtension $extension, User $teacher, string $newDeadline): void
    {
        $this->ensurePendingAndOwner($extension, $teacher);
        $distribution = $extension->distribution;
        $class = $distribution->lessonSession->courseClass;
        $current = $this->deadlines->forStudent($distribution, $extension->user_id);
        $deadline = Carbon::parse($newDeadline);

        if ($deadline->lte($current) || $deadline->lte(now())) {
            throw new DomainException('Hạn nộp mới phải sau hạn nộp hiện tại và sau thời điểm hiện tại.');
        }
        if ($class->end_date && $deadline->gt(Carbon::parse($class->end_date)->endOfDay())) {
            throw new DomainException('Hạn nộp mới không được sau ngày kết thúc lớp.');
        }

        $extension->update([
            'status' => AssignmentExtension::APPROVED,
            'approved_deadline' => $deadline,
            'approver_id' => $teacher->id,
            'processed_at' => now(),
        ]);

        $this->notifications->send(
            'Yêu cầu gia hạn đã được duyệt',
            "Hạn nộp mới của bài \"{$distribution->assignment->title}\": {$deadline->format('d/m/Y H:i')}.",
            $extension->student, $teacher->id, 'extension', email: true
        );
    }

    public function reject(AssignmentExtension $extension, User $teacher, string $reason): void
    {
        $this->ensurePendingAndOwner($extension, $teacher);

        DB::transaction(function () use ($extension, $teacher, $reason) {
            $extension->update([
                'status' => AssignmentExtension::REJECTED,
                'reject_reason' => $reason,
                'approver_id' => $teacher->id,
                'processed_at' => now(),
            ]);

            // Hạn cũ đã qua: tự nộp bài trắng (nếu chưa làm) và xét Đủ/Thiếu bài ngay (2.1.18 HĐ18)
            $distribution = $extension->distribution;
            if (now()->gt($this->deadlines->forStudent($distribution, $extension->user_id))) {
                $status = app(AssignmentStatusService::class);
                $status->submitBlankIfMissing($distribution, $extension->user_id);
                $status->evaluate($distribution, $extension->user_id);
            }
        });

        $this->notifications->send(
            'Yêu cầu gia hạn bị từ chối',
            "Lý do: {$reason}",
            $extension->student, $teacher->id, 'extension', email: true
        );
    }

    private function reasonCannotRequest(AssignmentDistribution $distribution, User $student): ?string
    {
        $class = $distribution->lessonSession->courseClass;
        $status = DB::table('class_user')->where('course_class_id', $class->id)
            ->where('user_id', $student->id)->value('status');

        if (! ClassMemberStatus::tryFrom((string) $status)?->canAttend() || ! $student->isActive()) {
            return 'Bạn không có quyền thao tác trên lớp học này.';
        }
        if (now()->gte($this->deadlines->forStudent($distribution, $student->id))) {
            return 'Đã quá hạn nộp bài, không thể xin gia hạn.';
        }
        $used = $distribution->submissions()->where('user_id', $student->id)->count();
        if ($distribution->max_attempts && $used >= $distribution->max_attempts) {
            return 'Bạn đã hết lượt làm bài.';
        }
        if ($this->deadlines->hasPending($distribution, $student->id)) {
            return 'Bạn đang có yêu cầu gia hạn chờ duyệt cho bài này.';
        }

        return null;
    }

    private function ensurePendingAndOwner(AssignmentExtension $extension, User $teacher): void
    {
        if ($extension->status !== AssignmentExtension::PENDING) {
            throw new DomainException('Yêu cầu này đã được xử lý.');
        }
        if ($extension->distribution->user_id !== $teacher->id) {
            throw new DomainException('Chỉ giáo viên đã giao bài mới được xử lý yêu cầu gia hạn.');
        }
    }
}
