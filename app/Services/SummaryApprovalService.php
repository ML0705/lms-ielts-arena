<?php

namespace App\Services;

use App\Enums\ClassMemberStatus as Status;
use App\Models\AssignmentDistribution;
use App\Models\AssignmentExtension;
use App\Models\CourseClass;
use App\Models\LearningResult;
use App\Models\LessonSession;
use App\Models\Submission;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * [M4 - Người 4] Quy trình 2.1.15: điều kiện bật nút Phê duyệt và việc phê duyệt tổng kết.
 * Phê duyệt: học viên Đạt -> Hoàn thành, Không đạt -> Không hoàn thành (Bảo lưu, Hủy giữ nguyên),
 * lớp -> "Đã kết thúc", khóa chỉnh sửa điểm/chuyên cần/kết quả, gửi thông báo cho học viên.
 */
class SummaryApprovalService
{
    public function __construct(
        private OutputEvaluationService $evaluation,
        private DeadlineService $deadlines,
        private NotificationService $notifications,
    ) {}

    /** Trả về danh sách lý do chưa phê duyệt được; mảng rỗng là đủ điều kiện */
    public function blockingReasons(CourseClass $class): array
    {
        $reasons = [];
        $sessions = LessonSession::where('course_class_id', $class->id)->get(['id', 'attendance_status']);
        if ($sessions->contains(fn ($s) => mb_strtolower((string) $s->attendance_status) !== 'đã điểm danh')) {
            $reasons[] = 'Còn buổi học chưa điểm danh';
        }

        $distributions = $sessions->isNotEmpty()
            ? AssignmentDistribution::whereIn('lesson_session_id', $sessions->pluck('id'))->get()
            : collect();
        $distributionIds = $distributions->pluck('id');

        if ($distributionIds->isNotEmpty() && Submission::whereIn('assignment_distribution_id', $distributionIds)
            ->where(function ($q) {
                $q->whereIn('status', ['Chờ chấm', 'submitted'])
                    ->orWhere(function ($q2) {
                        $q2->whereNotNull('submission_time')
                            ->whereNotIn('status', ['graded', 'Đã chấm']);
                    });
            })
            ->exists()) {
            $reasons[] = 'Còn bài nộp chờ chấm';
        }
        if ($distributionIds->isNotEmpty() && AssignmentExtension::whereIn('assignment_distribution_id', $distributionIds)
            ->where('status', AssignmentExtension::PENDING)->exists()) {
            $reasons[] = 'Còn yêu cầu gia hạn chờ duyệt';
        }
        foreach ($distributions as $distribution) {
            if (now()->lte($this->deadlines->latest($distribution))) {
                $reasons[] = 'Còn bài tập chưa hết hạn nộp (kể cả hạn được gia hạn)';
                break;
            }
        }

        foreach ($this->evaluation->rows($class) as $row) {
            $needsMidterm = $row->status !== Status::TiepTucHoc->value;   // Tiếp tục học chỉ cần điểm cuối khóa
            if ($row->final === null || ($needsMidterm && $row->midterm === null)) {
                $reasons[] = 'Còn học viên chưa đủ điểm giữa khóa/cuối khóa';
                break;
            }
        }

        return $reasons;
    }

    public function approve(CourseClass $class, User $assistant): int
    {
        if ($class->status === config('lms.class_status_ended')) {
            throw new DomainException('Lớp học đã kết thúc.');
        }
        if ($reasons = $this->blockingReasons($class)) {
            throw new DomainException('Chưa thể phê duyệt: '.implode('; ', $reasons).'.');
        }

        $rows = $this->evaluation->rows($class)
            ->filter(fn ($row) => Status::from($row->status)->canAttend());

        DB::transaction(function () use ($rows, $class, $assistant) {
            foreach ($rows as $row) {
                LearningResult::updateOrCreate(
                    ['user_id' => $row->user_id, 'course_class_id' => $class->id],
                    [
                        'total_absent' => $row->total_absent,
                        'total_missing' => $row->total_missing,
                        'guarantee_status' => $row->guarantee,
                        'outcome' => $row->outcome,
                        'approval_status' => 'Đã duyệt',
                        'approved_date' => today(),
                        'approver_id' => $assistant->id,
                    ]
                );
                $newStatus = $row->outcome === OutputEvaluationService::PASSED ? Status::HoanThanh : Status::KhongHoanThanh;
                $class->users()->updateExistingPivot($row->user_id, ['status' => $newStatus->value]);
            }
            $class->update(['status' => config('lms.class_status_ended')]);
        });

        foreach ($rows as $row) {
            $this->notifications->send(
                'Kết quả tổng kết khóa học',
                "Lớp {$class->class_name}: {$row->outcome}. {$row->guarantee}.",
                User::find($row->user_id), $assistant->id, 'summary', email: true,
                meta: ['class_id' => $class->id]
            );
        }

        return $rows->count();
    }
}
