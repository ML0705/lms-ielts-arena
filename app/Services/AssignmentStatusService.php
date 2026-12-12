<?php

namespace App\Services;

use App\Enums\ClassMemberStatus;
use App\Models\AssignmentDistribution;
use App\Models\CourseClass;
use App\Models\Submission;
use App\Models\SubmissionStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * [M4 - Người 4] Quy trình 2.1.12 và 2.1.13: tự nộp bài trắng, xét Đủ/Thiếu bài, đếm số bài thiếu.
 * MỌI chỗ đếm thiếu bài (cảnh báo, tổng kết, dashboard, trang học viên) phải gọi missingCount()
 * để tính giống nhau:
 *   - tính cả Bài tập về nhà và Bài tập trên lớp;
 *   - chỉ xét lượt đã quá HẠN CỦA HỌC VIÊN (có tính gia hạn);
 *   - bỏ qua lượt đang có yêu cầu gia hạn chờ duyệt;
 *   - bỏ qua lượt có hạn nằm trong thời gian bảo lưu;
 *   - Thiếu = chưa nộp HOẶC điểm = 0.
 */
class AssignmentStatusService
{
    public function __construct(
        private DeadlineService $deadlines,
        private NotificationService $notifications,
    ) {}

    public function missingCount(CourseClass $class, int $userId): int
    {
        $missing = 0;
        foreach ($this->distributionsOf($class) as $distribution) {
            if ($this->isMissing($class, $distribution, $userId) === true) {
                $missing++;
            }
        }

        return $missing;
    }

    /** Học viên đã có bài nộp (bất kỳ lượt nào) cho lượt giao bài này chưa */
    public function hasSubmitted(int $distributionId, int $userId): bool
    {
        return Submission::where('assignment_distribution_id', $distributionId)
            ->where('user_id', $userId)
            ->exists();
    }

    /** true = thiếu, false = đủ, null = chưa xét (chưa đến hạn, đang chờ gia hạn, trong bảo lưu) */
    public function isMissing(CourseClass $class, AssignmentDistribution $distribution, int $userId): ?bool
    {
        $deadline = $this->deadlines->forStudent($distribution, $userId);
        if (now()->lte($deadline) || $this->deadlines->hasPending($distribution, $userId)) {
            return null;
        }
        if ($this->deadlines->inReservation($class, $userId, $deadline)) {
            return null;
        }
        $best = Submission::where('assignment_distribution_id', $distribution->id)
            ->where('user_id', $userId)->whereNotNull('submission_time')->max('total_grade');

        return $best === null || (float) $best <= 0;
    }

    /** Ghi Đủ/Thiếu bài cho 1 học viên và gửi cảnh báo thiếu bài nếu tới ngưỡng (2.1.13 HĐ15-HĐ17) */
    public function evaluate(AssignmentDistribution $distribution, int $userId): void
    {
        $class = $distribution->lessonSession->courseClass;
        $missing = $this->isMissing($class, $distribution, $userId);
        if ($missing === null) {
            return;
        }

        SubmissionStatus::updateOrCreate(
            ['assignment_distribution_id' => $distribution->id, 'user_id' => $userId],
            ['status' => $missing ? SubmissionStatus::MISSING : SubmissionStatus::ENOUGH, 'evaluated_at' => now()]
        );

        if ($missing) {
            $total = $this->missingCount($class, $userId);
            $this->notifications->notifyMissingAssignmentWarning($class, User::find($userId), $total);
            // NotificationService đã chọn mức 1 (7-8) / mức 2 (> 8) theo config/lms.php và chống gửi trùng
        }
    }

    /** Quá hạn của học viên mà chưa làm thì tạo bài nộp trắng 0 điểm (tạm hoãn nếu đang chờ duyệt gia hạn, bỏ qua trong bảo lưu) */
    public function submitBlankIfMissing(AssignmentDistribution $distribution, int $userId): void
    {
        $class = $distribution->lessonSession?->courseClass;
        $deadline = $this->deadlines->forStudent($distribution, $userId);

        if (now()->lte($deadline) || $this->deadlines->hasPending($distribution, $userId)) {
            return;
        }
        if ($class && $this->deadlines->inReservation($class, $userId, $deadline)) {
            return;
        }

        $hasSubmitted = Submission::where('assignment_distribution_id', $distribution->id)
            ->where('user_id', $userId)
            ->whereNotNull('submission_time')
            ->exists();

        if (! $hasSubmitted) {
            $inProgress = Submission::where('assignment_distribution_id', $distribution->id)
                ->where('user_id', $userId)
                ->whereNull('submission_time')
                ->latest('id')
                ->first();

            if ($inProgress) {
                $inProgress->update([
                    'submission_time' => now(),
                    'submit_method' => 'Tự động - quá hạn',
                    'total_grade' => 0,
                    'status' => 'Đã chấm',
                ]);
            } else {
                Submission::create([
                    'assignment_distribution_id' => $distribution->id,
                    'user_id' => $userId,
                    'submission_time' => now(),
                    'submit_method' => 'Tự động - quá hạn',
                    'total_grade' => 0,
                    'attempt_number' => 1,
                    'status' => 'Đã chấm',
                ]);
            }
        }
    }

    /** Lệnh chạy định kỳ: tự nộp trắng rồi xét Đủ/Thiếu cho mọi học viên được học (ProcessOverdueSubmissions) */
    public function processOverdue(): void
    {
        AssignmentDistribution::with('lessonSession.courseClass')->chunkById(100, function ($distributions) {
            foreach ($distributions as $distribution) {
                $class = $distribution->lessonSession?->courseClass;
                if (! $class) {
                    continue;
                }
                $studentIds = DB::table('class_user')->where('course_class_id', $class->id)
                    ->whereIn('status', [ClassMemberStatus::DangHoc->value, ClassMemberStatus::TiepTucHoc->value])
                    ->pluck('user_id');
                foreach ($studentIds as $userId) {
                    $already = SubmissionStatus::where('assignment_distribution_id', $distribution->id)
                        ->where('user_id', $userId)->exists();
                    if ($already) {
                        continue;
                    }
                    $this->submitBlankIfMissing($distribution, $userId);
                    $this->evaluate($distribution, $userId);
                }
            }
        });
    }

    private function distributionsOf(CourseClass $class)
    {
        return AssignmentDistribution::whereHas('lessonSession', fn ($q) => $q->where('course_class_id', $class->id))->get();
    }
}
