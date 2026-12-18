<?php

namespace App\Services;

use App\Enums\ClassMemberStatus as Status;
use App\Models\CourseClass;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * [M2 - Người 2] Quy trình 2.1.16: Bảo lưu, Hủy và Test lại (Trợ lý lớp học thao tác).
 * Khóa quyền theo LỚP, không khóa tài khoản (EnsureClassAccess đọc class_user.status).
 *
 *   Đang học                          -> Bảo lưu       Trợ lý bấm "Bảo lưu" (mỗi lớp 1 lần, lưu reserved_at)
 *   Bảo lưu                           -> Tiếp tục học  test lại đạt: Re_Overall >= mục tiêu - 0.5 (lưu resumed_at)
 *   Bảo lưu                           -> Hủy           test lại không đạt
 *   Bảo lưu                           -> Hủy           quá ngày kết thúc lớp mà chưa quay lại (hằng ngày)
 *   Đang học / Tiếp tục học / Bảo lưu -> Hủy           Trợ lý bấm "Hủy" thủ công
 * Hoàn thành / Không hoàn thành do SummaryApprovalService (M4, 2.1.15) gán khi phê duyệt tổng kết.
 */
class ReservationService
{
    public function __construct(
        private CourseTargetService $targets,
        private NotificationService $notifications,
    ) {}

    public function listStudents(CourseClass $class): EloquentCollection
    {
        return $class->students()->orderBy('users.id')->get();
    }

    public function courseOverallTarget(CourseClass $class): ?float
    {
        $class->loadMissing('course');

        return $class->course ? $this->targets->overallTarget($class->course) : null;
    }

    public function ensureCanRetest(CourseClass $class, User $student): void
    {
        $this->ensureRunning($class);

        if ($this->currentStatus($class, $student) !== Status::BaoLuu) {
            throw new DomainException('Học viên không ở trạng thái Bảo lưu.');
        }
    }

    public function reserve(CourseClass $class, User $student): void
    {
        $this->ensureRunning($class);
        if (! $this->currentStatus($class, $student)?->canReserve()) {
            throw new DomainException('Chỉ học viên đang học mới được bảo lưu.');
        }
        $this->update($class, $student, ['status' => Status::BaoLuu->value, 'reserved_at' => today()]);
        $this->notify($student, 'Bạn đã được chuyển sang trạng thái Bảo lưu', "Lớp {$class->class_name}: bạn tạm thời không vào được lớp này.", Auth::id(), ['no_link' => true]);
    }

    public function cancel(CourseClass $class, User $student): void
    {
        $this->ensureRunning($class);
        if (! $this->currentStatus($class, $student)?->canCancel()) {
            throw new DomainException('Chỉ hủy được học viên đang học, tiếp tục học hoặc bảo lưu.');
        }
        $this->update($class, $student, ['status' => Status::Huy->value]);
        $this->notify($student, 'Bạn đã bị hủy khỏi lớp', "Bạn không còn học lớp {$class->class_name}. Tài khoản của bạn không bị khóa.", Auth::id(), ['no_link' => true]);
    }

    /**
     * Test lại: $scores = ['re_l' =>, 're_r' =>, 're_w' =>, 're_s' =>] (được để trống kỹ năng không thi).
     * Overall luôn do hệ thống tính (không nhận Overall nhập tay).
     */
    public function recordRetest(CourseClass $class, User $student, array $scores): Status
    {
        $this->ensureCanRetest($class, $student);

        $skills = array_map(
            fn ($k) => isset($scores[$k]) && $scores[$k] !== '' ? (float) $scores[$k] : null,
            ['re_l', 're_r', 're_w', 're_s']
        );
        $overall = IeltsScoreService::calculateOverall($skills);
        if ($overall === null) {
            throw new DomainException('Nhập ít nhất một kỹ năng.');
        }

        $target = $this->courseOverallTarget($class);
        if ($target === null) {
            throw new DomainException('Khóa học chưa có mục tiêu đầu ra.');
        }

        $tolerance = (float) config('lms.retest_tolerance', 0.5);
        $passed = round($overall, 1) >= round($target - $tolerance, 1);
        $result = $passed ? Status::TiepTucHoc : Status::Huy;

        $this->update($class, $student, [
            're_l' => $skills[0], 're_r' => $skills[1],
            're_w' => $skills[2], 're_s' => $skills[3],
            're_overall' => $overall,
            'status' => $result->value,
            'resumed_at' => $passed ? today() : null,
        ]);

        $fmt = fn ($v) => $v === null ? '—' : number_format((float) $v, 1);
        $scoreText = "Listening {$fmt($skills[0])}, Reading {$fmt($skills[1])}, Writing {$fmt($skills[2])}, Speaking {$fmt($skills[3])}, Overall {$fmt($overall)}";
        $content = $passed
            ? "Lớp {$class->class_name}: Điểm test lại: {$scoreText}. Kết quả: Tiếp tục học (bạn đã có thể vào lại lớp)."
            : "Lớp {$class->class_name}: Điểm test lại: {$scoreText}. Kết quả: Hủy khỏi lớp, vui lòng liên hệ trung tâm để chuyển sang lớp học khác phù hợp.";
        // Thông báo kết quả test lại chỉ để đọc, không kèm nút "Xem chi tiết"
        $this->notify($student, 'Kết quả test lại', $content, Auth::id(), ['class_id' => $class->id, 'no_link' => true]);

        return $result;
    }

    /** Chạy hằng ngày: Bảo lưu thuộc lớp đã quá ngày kết thúc -> Hủy. Trả về số học viên đã hủy */
    public function cancelExpired(): int
    {
        $rows = DB::table('class_user')
            ->join('course_classes', 'course_classes.id', '=', 'class_user.course_class_id')
            ->where('class_user.status', Status::BaoLuu->value)
            ->whereNotNull('course_classes.end_date')
            ->whereDate('course_classes.end_date', '<', today())
            ->get(['class_user.id', 'class_user.user_id', 'course_classes.class_name']);

        if ($rows->isEmpty()) {
            return 0;
        }

        $students = User::whereIn('id', $rows->pluck('user_id')->unique())->get()->keyBy('id');

        foreach ($rows as $row) {
            DB::table('class_user')->where('id', $row->id)->update(['status' => Status::Huy->value, 'updated_at' => now()]);
            $this->notify(
                $students->get($row->user_id),
                'Hết hạn bảo lưu',
                "Lớp {$row->class_name} đã kết thúc, bạn chưa quay lại nên đã bị hủy khỏi lớp. Tài khoản của bạn không bị khóa.",
                null,
                ['no_link' => true]
            );
        }

        return $rows->count();
    }

    public function currentStatus(CourseClass $class, User $student): ?Status
    {
        $value = DB::table('class_user')->where('course_class_id', $class->id)
            ->where('user_id', $student->id)->value('status');

        return $value ? Status::tryFrom($value) : null;
    }

    private function ensureRunning(CourseClass $class): void
    {
        if ($class->status === config('lms.class_status_ended')) {
            throw new DomainException('Lớp học đã kết thúc, không thể thao tác.');
        }
    }

    private function update(CourseClass $class, User $student, array $values): void
    {
        $class->users()->updateExistingPivot($student->id, $values);
    }

    private function notify(?User $student, string $title, string $content, ?int $senderId = null, array $meta = []): void
    {
        if ($student) {
            $this->notifications->send($title, $content, $student, $senderId, 'reservation', email: true, meta: $meta);
        }
    }
}
