<?php

namespace App\Services;

use App\Enums\ClassMemberStatus;
use App\Models\Attendance;
use App\Models\CourseClass;
use App\Models\LearningResult;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * [M4 - Người 4] Quy trình 2.1.15: xét đầu ra cho TỪNG học viên của TỪNG lớp.
 * Chỉ xét học viên có trạng thái khác Bảo lưu và Hủy. Hai tiêu chí độc lập:
 *  1) Nhãn đảm bảo: nghỉ >= 5 buổi HOẶC thiếu >= 9 bài -> "Không được đảm bảo chất lượng đầu ra".
 *  2) Đạt / Không đạt: CHỈ dựa trên điểm cuối khóa so với mục tiêu Overall (tự tính) của khóa học.
 * Buổi và bài trong thời gian bảo lưu không tính (AssignmentStatusService đã bỏ qua; học viên bảo lưu không bị điểm danh).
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
    ) {}

    /** Một dòng cho mỗi học viên được xét: dùng cho bảng tổng kết, dashboard và khi phê duyệt */
    public function rows(CourseClass $class): Collection
    {
        $target = $this->targets->overallTarget($class->course);
        $results = LearningResult::where('course_class_id', $class->id)->get()->keyBy('user_id');

        return DB::table('class_user')
            ->join('users', 'users.id', '=', 'class_user.user_id')
            ->where('class_user.course_class_id', $class->id)
            ->whereNotNull('class_user.status')
            ->get(['users.id', 'users.name', 'class_user.status'])
            ->filter(fn ($row) => ClassMemberStatus::from($row->status)->isEvaluated())
            ->map(function ($row) use ($class, $results, $target) {
                $absent = $this->absentCount($class, $row->id);
                $missing = $this->assignments->missingCount($class, $row->id);
                $result = $results->get($row->id);
                $final = $result?->final_grade !== null ? (float) $result->final_grade : null;

                return (object) [
                    'user_id' => $row->id,
                    'name' => $row->name,
                    'status' => $row->status,
                    'total_absent' => $absent,
                    'total_missing' => $missing,
                    'midterm' => $result?->midterm_grade,
                    'final' => $final,
                    'guarantee' => $this->guaranteeLabel($absent, $missing),
                    'outcome' => $this->outcome($final, $target),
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
        return Attendance::where('user_id', $userId)
            ->whereHas('lessonSession', fn ($q) => $q->where('course_class_id', $class->id))
            ->whereIn('status', ['Vắng', 'absent'])
            ->count();
    }
}
