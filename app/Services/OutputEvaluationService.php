<?php

namespace App\Services;

use App\Enums\ClassMemberStatus;
use App\Models\Attendance;
use App\Models\CourseClass;
use App\Models\LearningResult;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * [M4 - Người 4] Quy trình 2.1.15: xét đầu ra cho TỪNG học viên của TỪNG lớp.
 * Chỉ xét học viên có trạng thái khác Bảo lưu và Hủy. Hai tiêu chí độc lập:
 *  1) Nhãn đảm bảo: nghỉ >= 5 buổi HOẶC thiếu >= 9 bài -> "Không được đảm bảo chất lượng đầu ra".
 *  2) Đạt / Không đạt: CHỈ dựa trên điểm cuối khóa so với mục tiêu Overall (tự tính) của khóa học.
 * Buổi và bài trong thời gian bảo lưu không tính (AssignmentStatusService và absentCount đều bỏ qua).
 */
class OutputEvaluationService
{
    public const GUARANTEED = 'Được đảm bảo chất lượng đầu ra';
    public const NOT_GUARANTEED = 'Không được đảm bảo chất lượng đầu ra';
    public const PASSED = 'Đạt';
    public const FAILED = 'Không đạt';

    public function __construct(
        private AssignmentStatusService $assignments,
        private CourseTargetService $targets,
        private DeadlineService $deadlines,
    ) {}

    /** Một dòng cho mỗi học viên được xét: dùng cho bảng tổng kết, dashboard và khi phê duyệt */
    public function rows(CourseClass $class): Collection
    {
        $class->loadMissing('course');
        $target = $class->course ? $this->targets->overallTarget($class->course) : null;
        $results = LearningResult::where('course_class_id', $class->id)->get()->keyBy('user_id');

        return DB::table('class_user')
            ->join('users', 'users.id', '=', 'class_user.user_id')
            ->where('class_user.course_class_id', $class->id)
            ->whereNotNull('class_user.status')
            ->orderBy('users.id')
            ->get(['users.id', 'users.name', 'users.email', 'class_user.status'])
            ->filter(fn ($row) => ClassMemberStatus::from($row->status)->isEvaluated())
            ->map(function ($row) use ($class, $results, $target) {
                $result = $results->get($row->id);
                $isApprovedResult = $result?->approval_status === 'Đã duyệt';

                $absent = ($isApprovedResult && $result?->total_absent !== null)
                    ? (int) $result->total_absent
                    : $this->absentCount($class, $row->id);
                $missing = ($isApprovedResult && $result?->total_missing !== null)
                    ? (int) $result->total_missing
                    : $this->assignments->missingCount($class, $row->id);

                $midterm = $result?->midterm_grade !== null ? (float) $result->midterm_grade : null;
                $final = $result?->final_grade !== null ? (float) $result->final_grade : null;

                $guarantee = ($isApprovedResult && $result?->guarantee_status)
                    ? $result->guarantee_status
                    : $this->guaranteeLabel($absent, $missing);
                $outcome = ($isApprovedResult && $result?->outcome)
                    ? $result->outcome
                    : $this->outcome($final, $target);

                return (object) [
                    'user_id' => $row->id,
                    'name' => $row->name,
                    'email' => $row->email,
                    'status' => $row->status,
                    'total_absent' => $absent,
                    'total_missing' => $missing,
                    'midterm' => $midterm,
                    'final' => $final,
                    'gk_listening' => $result?->gk_listening !== null ? (float) $result->gk_listening : null,
                    'gk_reading' => $result?->gk_reading !== null ? (float) $result->gk_reading : null,
                    'gk_writing' => $result?->gk_writing !== null ? (float) $result->gk_writing : null,
                    'gk_speaking' => $result?->gk_speaking !== null ? (float) $result->gk_speaking : null,
                    'ck_listening' => $result?->ck_listening !== null ? (float) $result->ck_listening : null,
                    'ck_reading' => $result?->ck_reading !== null ? (float) $result->ck_reading : null,
                    'ck_writing' => $result?->ck_writing !== null ? (float) $result->ck_writing : null,
                    'ck_speaking' => $result?->ck_speaking !== null ? (float) $result->ck_speaking : null,
                    'guarantee' => $guarantee,
                    'outcome' => $outcome,
                    'approval_status' => $result?->approval_status ?? 'Chờ',
                    'approved_date' => $result?->approved_date,
                    'approver_id' => $result?->approver_id,
                ];
            })->values();
    }

    public function guaranteeLabel(int $absent, int $missing): string
    {
        $violated = $absent >= config('lms.violation_absent', 5) || $missing >= config('lms.violation_missing', 9);

        return $violated ? self::NOT_GUARANTEED : self::GUARANTEED;
    }

    /** Vi phạm nhưng điểm cuối khóa đạt vẫn là Đạt */
    public function outcome(?float $final, ?float $target): string
    {
        return $final !== null && $target !== null && $final >= $target ? self::PASSED : self::FAILED;
    }

    private function absentCount(CourseClass $class, int $userId): int
    {
        return Attendance::with('lessonSession:id,course_class_id,lesson_date')
            ->where('user_id', $userId)
            ->whereHas('lessonSession', fn ($q) => $q->where('course_class_id', $class->id))
            ->whereIn('status', ['Vắng', 'absent'])
            ->get()
            ->filter(function (Attendance $attendance) use ($class, $userId) {
                $date = $attendance->lessonSession?->lesson_date;
                if (! $date) {
                    return true;
                }

                return ! $this->deadlines->inReservation($class, $userId, Carbon::parse($date));
            })
            ->count();
    }
}
