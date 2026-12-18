<?php

namespace App\Services;

use App\Enums\ClassMemberStatus;
use App\Models\AssignmentDistribution;
use App\Models\AssignmentExtension;
use App\Models\CourseClass;
use App\Models\Notification;
use App\Models\User;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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

    public function reasonCannotRequest(AssignmentDistribution $distribution, User $student): ?string
    {
        $distribution->loadMissing('lessonSession.courseClass');
        $class = $distribution->lessonSession?->courseClass;
        if (! $class || $class->status === config('lms.class_status_ended', 'Đã kết thúc')) {
            return 'Bạn không có quyền thao tác trên lớp học này.';
        }

        $status = DB::table('class_user')
            ->where('course_class_id', $class->id)
            ->where('user_id', $student->id)
            ->value('status');

        if (! ClassMemberStatus::tryFrom((string) $status)?->canAttend() || ! $student->isActive()) {
            return 'Bạn không có quyền thao tác trên lớp học này.';
        }

        $currentDeadline = $this->deadlines->forStudent($distribution, $student->id);
        if (! $currentDeadline || now()->gte($currentDeadline)) {
            return 'Đã quá hạn nộp bài, không thể xin gia hạn.';
        }

        $used = $distribution->submissions()->where('user_id', $student->id)->count();
        if ((int) $distribution->max_attempts > 0 && $used >= (int) $distribution->max_attempts) {
            return 'Bạn đã hết lượt làm bài.';
        }

        if ($this->deadlines->hasPending($distribution, $student->id)) {
            return 'Bạn đang có yêu cầu gia hạn chờ duyệt cho bài này.';
        }

        return null;
    }

    public function request(AssignmentDistribution $distribution, User $student, array $data, ?UploadedFile $evidence): AssignmentExtension
    {
        if ($reason = $this->reasonCannotRequest($distribution, $student)) {
            throw new DomainException($reason);
        }

        $distribution->loadMissing('lessonSession.courseClass', 'assignment', 'teacher');
        $class = $distribution->lessonSession->courseClass;
        $current = $this->deadlines->forStudent($distribution, $student->id);
        $desired = Carbon::parse($data['desired_deadline']);
        $reasonText = trim((string) ($data['reason'] ?? ''));

        if ($reasonText === '') {
            throw new DomainException('Vui lòng nhập lý do xin gia hạn.');
        }
        if ($desired->lte($current)) {
            throw new DomainException('Hạn muốn gia hạn phải sau hạn nộp hiện tại.');
        }
        if ($class->end_date && $desired->gt(Carbon::parse($class->end_date)->endOfDay())) {
            throw new DomainException('Hạn muốn gia hạn không được sau ngày kết thúc lớp.');
        }

        $extension = AssignmentExtension::create([
            'reason' => $reasonText,
            'evidence_path' => $evidence?->store('extension-evidence', 'local'),
            'requested_at' => now(),
            'desired_deadline' => $desired,
            'status' => AssignmentExtension::PENDING,
            'assignment_distribution_id' => $distribution->id,
            'user_id' => $student->id,
        ]);

        if ($distribution->teacher) {
            $this->notifications->send(
                'Yêu cầu gia hạn nộp bài',
                "{$student->name} (lớp {$class->class_name}) xin gia hạn bài \"{$distribution->assignment->title}\" đến {$desired->format('d/m/Y H:i')}.",
                $distribution->teacher,
                $student->id,
                'extension',
                meta: [
                    'class_id' => $class->id,
                    'distribution_id' => $distribution->id,
                    'extension_id' => $extension->id,
                    'target' => 'teacher_extensions',
                ]
            );
        }

        return $extension;
    }

    /** Học viên xóa yêu cầu gia hạn của chính mình khi còn Chờ duyệt; báo cho giáo viên biết */
    public function cancel(AssignmentExtension $extension, User $student): void
    {
        abort_unless((int) $extension->user_id === (int) $student->id, 403);
        if ($extension->status !== AssignmentExtension::PENDING) {
            throw new DomainException('Chỉ xóa được yêu cầu gia hạn đang chờ duyệt.');
        }

        $extension->loadMissing('distribution.lessonSession.courseClass', 'distribution.assignment', 'distribution.teacher');
        $distribution = $extension->distribution;

        DB::transaction(function () use ($extension) {
            // Thông báo "xin gia hạn" đã gửi cho giáo viên không còn yêu cầu để mở -> bỏ link
            Notification::where('type', 'extension')
                ->where('meta', 'like', '%"extension_id":' . (int) $extension->id . '%')
                ->get()
                ->filter(fn (Notification $n) => (int) ($n->meta['extension_id'] ?? 0) === (int) $extension->id)
                ->each(function (Notification $n) {
                    $n->meta = array_merge(is_array($n->meta) ? $n->meta : [], ['no_link' => true]);
                    $n->save();
                });
            $extension->delete();
        });

        if ($extension->evidence_path) {
            Storage::disk('local')->delete($extension->evidence_path);
        }

        if ($distribution?->teacher) {
            $class = $distribution->lessonSession?->courseClass;
            $this->notifications->send(
                'Học viên đã hủy yêu cầu gia hạn',
                "{$student->name}" . ($class ? " (lớp {$class->class_name})" : '') . " đã hủy yêu cầu gia hạn bài \"{$distribution->assignment?->title}\".",
                $distribution->teacher,
                $student->id,
                'extension',
                meta: ['no_link' => true]
            );
        }
    }

    public function approve(AssignmentExtension $extension, User $teacher, string $newDeadline): void
    {
        $extension->loadMissing('distribution.lessonSession.courseClass', 'distribution.assignment', 'student');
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
            $extension->student,
            $teacher->id,
            'extension',
            email: true,
            meta: [
                'class_id' => $class->id,
                'distribution_id' => $distribution->id,
                'extension_id' => $extension->id,
                'target' => 'student_assignment',
            ]
        );
    }

    public function reject(AssignmentExtension $extension, User $teacher, string $reason): void
    {
        $extension->loadMissing('distribution.lessonSession.courseClass', 'distribution.assignment', 'student');
        $this->ensurePendingAndOwner($extension, $teacher);

        $reasonText = trim($reason);
        if ($reasonText === '') {
            throw new DomainException('Vui lòng nhập lý do từ chối.');
        }

        DB::transaction(function () use ($extension, $teacher, $reasonText) {
            $extension->update([
                'status' => AssignmentExtension::REJECTED,
                'reject_reason' => $reasonText,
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

        $assignmentTitle = $extension->distribution->assignment?->title ?? 'Bài tập';
        $this->notifications->send(
            'Yêu cầu gia hạn bị từ chối',
            "Yêu cầu gia hạn bài \"{$assignmentTitle}\" bị từ chối. Lý do: {$reasonText}",
            $extension->student,
            $teacher->id,
            'extension',
            email: true,
            meta: [
                'class_id' => $extension->distribution->lessonSession?->course_class_id,
                'distribution_id' => $extension->assignment_distribution_id,
                'extension_id' => $extension->id,
                'target' => 'student_assignment',
            ]
        );
    }

    /**
     * Dữ liệu màn hình Yêu cầu gia hạn của giáo viên (2.1.18 HĐ11):
     * - Chỉ lấy yêu cầu thuộc các lượt giao bài của chính giáo viên đó trong lớp.
     * - Đếm số lượng từng tab và tính sẵn Hạn nộp hiện tại cho từng dòng.
     */
    public function getTeacherClassExtensions(CourseClass $class, User $teacher, string $tab): array
    {
        $baseQuery = AssignmentExtension::query()
            ->whereHas('distribution.lessonSession', fn ($q) => $q->where('course_class_id', $class->id))
            ->whereHas('distribution', fn ($q) => $q->where('user_id', $teacher->id));

        $countsByStatus = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $counts = [
            AssignmentExtension::PENDING => (int) ($countsByStatus[AssignmentExtension::PENDING] ?? 0),
            AssignmentExtension::APPROVED => (int) ($countsByStatus[AssignmentExtension::APPROVED] ?? 0),
            AssignmentExtension::REJECTED => (int) ($countsByStatus[AssignmentExtension::REJECTED] ?? 0),
        ];

        $extensions = (clone $baseQuery)
            ->with(['student', 'distribution.assignment', 'distribution.lessonSession.courseClass', 'approver'])
            ->where('status', $tab)
            ->latest('requested_at')
            ->latest('id')
            ->paginate(20);

        $currentDeadlines = [];
        foreach ($extensions as $ext) {
            $currentDeadlines[$ext->id] = $this->deadlineAtExtension($ext);
        }

        return [
            'extensions' => $extensions,
            'counts' => $counts,
            'currentDeadlines' => $currentDeadlines,
        ];
    }

    public function deadlineAtExtension(AssignmentExtension $extension): CarbonInterface
    {
        $extension->loadMissing('distribution');
        $distribution = $extension->distribution;

        if ($extension->status === AssignmentExtension::PENDING) {
            return $this->deadlines->forStudent($distribution, $extension->user_id);
        }

        $previousApproved = AssignmentExtension::where('assignment_distribution_id', $distribution->id)
            ->where('user_id', $extension->user_id)
            ->where('status', AssignmentExtension::APPROVED)
            ->where('id', '!=', $extension->id)
            ->when($extension->processed_at, function ($q) use ($extension) {
                $q->where(function ($sub) use ($extension) {
                    $sub->where('processed_at', '<', $extension->processed_at)
                        ->orWhere(function ($tie) use ($extension) {
                            $tie->where('processed_at', '=', $extension->processed_at)
                                ->where('id', '<', $extension->id);
                        });
                });
            })
            ->latest('processed_at')
            ->latest('id')
            ->value('approved_deadline');

        return $previousApproved ? Carbon::parse($previousApproved) : $distribution->close_time;
    }

    private function ensurePendingAndOwner(AssignmentExtension $extension, User $teacher): void
    {
        if ($extension->status !== AssignmentExtension::PENDING) {
            throw new DomainException('Yêu cầu này đã được xử lý.');
        }
        if ((int) $extension->distribution->user_id !== (int) $teacher->id) {
            throw new DomainException('Chỉ giáo viên đã giao bài mới được xử lý yêu cầu gia hạn.');
        }
    }
}
