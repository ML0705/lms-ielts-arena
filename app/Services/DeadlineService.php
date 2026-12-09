<?php

namespace App\Services;

use App\Models\AssignmentDistribution;
use App\Models\AssignmentExtension;
use App\Models\CourseClass;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * [M3 - Người 3 sở hữu; M4 dùng nhiều] Các hàm thời hạn dùng chung (xem mục "Các hàm dùng chung" trong giả mã).
 *  - forStudent():     Hạn nộp của học viên = hạn gia hạn "Đã duyệt" mới nhất, nếu không có thì là hạn chung.
 *  - latest():         Hạn muộn nhất của lượt giao bài (tính cả gia hạn) -> mốc mở xem đáp án (2.1.14).
 *  - hasPending():     Có yêu cầu gia hạn đang chờ duyệt -> tạm hoãn tự nộp trắng và xét Đủ/Thiếu bài.
 *  - inReservation():  Thời điểm có nằm trong thời gian bảo lưu của học viên ở lớp đó không.
 */
class DeadlineService
{
    public function forStudent(AssignmentDistribution $distribution, int $userId): CarbonInterface
    {
        $approved = AssignmentExtension::where('assignment_distribution_id', $distribution->id)
            ->where('user_id', $userId)
            ->where('status', AssignmentExtension::APPROVED)
            ->latest('processed_at')
            ->latest('id')
            ->value('approved_deadline');

        return $approved ? \Illuminate\Support\Carbon::parse($approved) : $distribution->close_time;
    }

    public function latest(AssignmentDistribution $distribution): CarbonInterface
    {
        $maxExtension = AssignmentExtension::where('assignment_distribution_id', $distribution->id)
            ->where('status', AssignmentExtension::APPROVED)
            ->max('approved_deadline');

        $close = $distribution->close_time;
        if ($maxExtension && \Illuminate\Support\Carbon::parse($maxExtension)->gt($close)) {
            return \Illuminate\Support\Carbon::parse($maxExtension);
        }

        return $close;
    }

    public function hasPending(AssignmentDistribution $distribution, ?int $userId = null): bool
    {
        return AssignmentExtension::where('assignment_distribution_id', $distribution->id)
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->where('status', AssignmentExtension::PENDING)
            ->exists();
    }

    /** Học viên được xem chi tiết bài và đáp án khi hạn muộn nhất đã qua và không còn yêu cầu chờ duyệt */
    public function canRevealAnswers(AssignmentDistribution $distribution): bool
    {
        return now()->gt($this->latest($distribution)) && ! $this->hasPending($distribution);
    }

    public function inReservation(CourseClass $class, int $userId, CarbonInterface $moment): bool
    {
        $row = DB::table('class_user')
            ->where('course_class_id', $class->id)->where('user_id', $userId)
            ->first(['reserved_at', 'resumed_at']);

        if (! $row || ! $row->reserved_at) {
            return false;
        }

        $from = \Illuminate\Support\Carbon::parse($row->reserved_at)->startOfDay();
        $to = $row->resumed_at ? \Illuminate\Support\Carbon::parse($row->resumed_at)->startOfDay() : now();

        return $moment->gte($from) && $moment->lt($to);
    }
}
