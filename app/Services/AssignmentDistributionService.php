<?php

namespace App\Services;

use App\Enums\ClassMemberStatus;
use App\Models\Assignment;
use App\Models\AssignmentDistribution;
use App\Models\AssignmentType;
use App\Models\CourseClass;
use App\Models\LessonSession;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * [M3 - Người 3] Nghiệp vụ quy trình 2.1.11: Giao bài tập từ Ngân hàng đề cho lớp học.
 *  - Chỉ giao cho lớp giáo viên phụ trách và chưa kết thúc.
 *  - Loại bài tập chọn lúc giao (chỉ 1: Bài tập về nhà, 2: Bài tập trên lớp).
 *  - Kiểm tra open_time < close_time và (close_time - open_time) >= duration_minutes.
 *  - Thời gian mở bài / đóng bài không được ở trong quá khứ.
 *  - Số lần làm lại: nhập số >= 1 hoặc chọn "Không giới hạn" (lưu max_attempts = 0).
 *  - Nếu đã đến open_time: kích hoạt ngay ("Đang mở"), gửi thông báo tài khoản + email.
 *  - Nếu chưa đến open_time: lưu trạng thái "Chưa mở", chờ kích hoạt khi đến thời gian mở.
 */
class AssignmentDistributionService
{
    public function __construct(private NotificationService $notifications) {}

    /**
     * Lấy danh sách lớp học giáo viên đang phụ trách.
     *
     * @return Collection<int, CourseClass>
     */
    public function getTeacherClasses(User $teacher, bool $onlyRunning = true): Collection
    {
        $endedStatus = (string) config('lms.class_status_ended', 'Đã kết thúc');

        return CourseClass::query()
            ->whereHas('users', fn ($q) => $q->where('users.id', $teacher->id))
            ->when($onlyRunning, fn ($q) => $q->where('status', '!=', $endedStatus))
            ->with([
                'course',
                'lessonSessions' => fn ($q) => $q->orderBy('lesson_date', 'asc')->orderBy('id', 'asc'),
            ])
            ->orderBy('class_name')
            ->get();
    }

    /**
     * Tìm lớp học giáo viên phụ trách; chặn 403 nếu không phụ trách hoặc ném DomainException nếu đã kết thúc.
     */
    public function findAssignedClassOrFail(User $teacher, int $classId, bool $requireRunning = true): CourseClass
    {
        $class = CourseClass::with([
            'course',
            'lessonSessions' => fn ($q) => $q->orderBy('lesson_date', 'asc')->orderBy('id', 'asc'),
        ])->findOrFail($classId);

        abort_unless($this->teacherManagesClass($teacher, $class->id), 403, 'Bạn không có quyền thao tác trên lớp học này.');

        $endedStatus = (string) config('lms.class_status_ended', 'Đã kết thúc');
        if ($requireRunning && $class->status === $endedStatus) {
            throw new DomainException('Lớp học đã kết thúc, không thể giao bài tập mới.');
        }

        return $class;
    }

    /**
     * Danh sách loại bài tập hợp lệ (chỉ còn 1: Bài tập về nhà, 2: Bài tập trên lớp).
     *
     * @return Collection<int, AssignmentType>
     */
    public function getAssignmentTypes(): Collection
    {
        return AssignmentType::query()
            ->whereIn('id', [1, 2])
            ->orderBy('id')
            ->get();
    }

    /**
     * Lịch sử các lượt giao của một đề thuộc các lớp giáo viên phụ trách.
     *
     * @return Collection<int, AssignmentDistribution>
     */
    public function getExamDistributionsForTeacher(Assignment $exam, User $teacher): Collection
    {
        return AssignmentDistribution::query()
            ->with(['type', 'lessonSession.courseClass'])
            ->withCount('submissions')
            ->where('assignment_id', $exam->id)
            ->where('user_id', $teacher->id)
            ->latest()
            ->get();
    }

    /**
     * Danh sách bài tập đã giao của một lớp (HĐ xem bài nộp / lịch sử lớp).
     *
     * @return Collection<int, AssignmentDistribution>
     */
    public function getClassAssignments(CourseClass $class): Collection
    {
        return AssignmentDistribution::query()
            ->whereHas('lessonSession', fn ($q) => $q->where('course_class_id', $class->id))
            ->with(['assignment', 'type', 'lessonSession'])
            ->withCount('submissions')
            ->latest()
            ->get();
    }

    /**
     * Lịch sử giao bài của giáo viên (lọc theo lớp nếu có class_id).
     *
     * @return array{class: ?CourseClass, distributions: Collection<int, AssignmentDistribution>}
     */
    public function getTeacherHistory(User $teacher, ?int $classId = null): array
    {
        $class = null;
        if ($classId) {
            $class = $this->findAssignedClassOrFail($teacher, $classId, false);
        }

        $query = AssignmentDistribution::query()
            ->with(['assignment', 'type', 'lessonSession.courseClass'])
            ->withCount('submissions')
            ->where('user_id', $teacher->id);

        if ($class) {
            $query->whereHas('lessonSession', fn ($q) => $q->where('course_class_id', $class->id));
        }

        return [
            'class'         => $class,
            'distributions' => $query->latest()->get(),
        ];
    }

    /**
     * Kiểm tra các quy tắc nghiệp vụ cho form giao bài (HĐ10).
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string> [field => error_message]
     */
    public function validateBusinessRules(User $teacher, array $input): array
    {
        $errors = [];

        $classId = (int) ($input['course_class_id'] ?? 0);
        $sessionId = (int) ($input['lesson_session_id'] ?? 0);
        $openRaw = $input['open_time'] ?? null;
        $closeRaw = $input['close_time'] ?? null;
        $durationMinutes = isset($input['duration_minutes']) ? (int) $input['duration_minutes'] : 0;

        if ($classId > 0) {
            $class = CourseClass::find($classId);
            if (! $class || ! $this->teacherManagesClass($teacher, $classId)) {
                $errors['course_class_id'] = 'Bạn không phụ trách lớp học này.';
            } elseif ($class->status === (string) config('lms.class_status_ended', 'Đã kết thúc')) {
                $errors['course_class_id'] = 'Lớp học đã kết thúc, không thể giao bài tập mới.';
            } elseif ($sessionId > 0) {
                $sessionBelongsToClass = LessonSession::query()
                    ->where('id', $sessionId)
                    ->where('course_class_id', $classId)
                    ->exists();

                if (! $sessionBelongsToClass) {
                    $errors['lesson_session_id'] = 'Buổi học được chọn không thuộc lớp học đã chọn.';
                }
            }
        }

        if ($openRaw && $closeRaw) {
            try {
                $openTime = Carbon::parse($openRaw);
                $closeTime = Carbon::parse($closeRaw);

                // Không cho chọn thời gian mở bài trong quá khứ (chừa 5 phút cho bước xác nhận giao bài)
                if ($openTime->lt(now()->subMinutes(5)->startOfMinute())) {
                    $errors['open_time'] = 'Thời gian mở bài không được ở trong quá khứ.';
                }

                if ($closeTime->lte(now())) {
                    $errors['close_time'] = 'Thời gian đóng bài phải sau thời điểm hiện tại.';
                }

                if ($closeTime->gt($openTime) && $durationMinutes > 0) {
                    $availableSeconds = $closeTime->getTimestamp() - $openTime->getTimestamp();
                    if ($availableSeconds < ($durationMinutes * 60)) {
                        $availableMinutes = (int) floor($availableSeconds / 60);
                        $errors['duration_minutes'] = "Khoảng thời gian từ lúc mở đến lúc đóng bài ({$availableMinutes} phút) không được nhỏ hơn thời gian làm bài ({$durationMinutes} phút).";
                    }
                }
            } catch (\Throwable) {
                // Base date validation handles malformed date strings.
            }
        }

        return $errors;
    }

    /**
     * Lưu cấu hình giao bài (HĐ13) và kích hoạt/gửi thông báo nếu đã đến thời gian mở bài (HĐ14).
     *
     * @param  array<string, mixed>  $validated
     */
    public function distribute(Assignment $exam, User $teacher, array $validated): AssignmentDistribution
    {
        $class = $this->findAssignedClassOrFail($teacher, (int) $validated['course_class_id'], true);

        $session = LessonSession::query()
            ->where('id', (int) $validated['lesson_session_id'])
            ->where('course_class_id', $class->id)
            ->first();

        if (! $session) {
            throw new DomainException('Buổi học được chọn không thuộc lớp học đã chọn.');
        }

        $openTime = Carbon::parse($validated['open_time']);
        $closeTime = Carbon::parse($validated['close_time']);
        $isUnlimited = ! empty($validated['is_unlimited']);
        $maxAttempts = $isUnlimited ? 0 : (int) ($validated['max_attempts'] ?? 1);
        $isOpenNow = $openTime->lte(now());

        $distribution = DB::transaction(function () use ($exam, $teacher, $session, $validated, $openTime, $closeTime, $maxAttempts, $isOpenNow) {
            return AssignmentDistribution::create([
                'assignment_id'      => $exam->id,
                'assignment_type_id' => (int) $validated['assignment_type_id'],
                'user_id'            => $teacher->id,
                'lesson_session_id'  => $session->id,
                'duration_minutes'   => (int) $validated['duration_minutes'],
                'open_time'          => $openTime,
                'close_time'         => $closeTime,
                'max_attempts'       => $maxAttempts,
                'status'             => $isOpenNow
                    ? AssignmentDistribution::STATUS_OPEN
                    : AssignmentDistribution::STATUS_NOT_OPEN,
            ]);
        });

        if ($isOpenNow) {
            $this->notifyStudentsOnActivation($distribution, $class, $exam);
        }

        return $distribution;
    }

    /**
     * Kích hoạt các lượt giao bài đang "Chưa mở" đã đến thời gian mở bài và gửi thông báo + email cho học viên.
     */
    public function activateDueDistributions(): int
    {
        $now = now();

        $dueDistributions = AssignmentDistribution::query()
            ->where('status', AssignmentDistribution::STATUS_NOT_OPEN)
            ->whereNotNull('open_time')
            ->where('open_time', '<=', $now)
            ->with(['assignment', 'type', 'lessonSession.courseClass'])
            ->get();

        $activatedCount = 0;

        foreach ($dueDistributions as $distribution) {
            if ($distribution->close_time && $distribution->close_time->lt($now)) {
                AssignmentDistribution::query()
                    ->where('id', $distribution->id)
                    ->where('status', AssignmentDistribution::STATUS_NOT_OPEN)
                    ->update(['status' => AssignmentDistribution::STATUS_CLOSED]);
                continue;
            }

            $updated = AssignmentDistribution::query()
                ->where('id', $distribution->id)
                ->where('status', AssignmentDistribution::STATUS_NOT_OPEN)
                ->update(['status' => AssignmentDistribution::STATUS_OPEN]);

            if ($updated === 0) {
                continue;
            }

            $distribution->status = AssignmentDistribution::STATUS_OPEN;
            $activatedCount++;

            $class = $distribution->lessonSession?->courseClass;
            $exam = $distribution->assignment;

            if ($class && $exam) {
                $this->notifyStudentsOnActivation($distribution, $class, $exam);
            }
        }

        return $activatedCount;
    }

    /**
     * Gửi thông báo mở bài (tài khoản + email) cho học viên đang học nếu chưa từng gửi.
     */
    public function notifyStudentsIfOpened(AssignmentDistribution $distribution): void
    {
        if ($distribution->status === AssignmentDistribution::STATUS_NOT_OPEN) {
            return;
        }
        if ($distribution->open_time && $distribution->open_time->gt(now())) {
            return;
        }

        $distribution->loadMissing('assignment', 'type', 'lessonSession.courseClass');
        $class = $distribution->lessonSession?->courseClass;
        $exam = $distribution->assignment;

        if ($class && $exam) {
            $this->notifyStudentsOnActivation($distribution, $class, $exam);
        }
    }

    /**
     * Phiên bản an toàn cho web request (bỏ qua nếu schema chưa có bảng assignment_distributions).
     */
    public function activateDueDistributionsSafely(): int
    {
        try {
            if (! Schema::hasTable('assignment_distributions')) {
                return 0;
            }

            return $this->activateDueDistributions();
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Hủy lượt giao bài (chỉ khi chưa có học viên nào nộp bài).
     */
    public function cancelDistribution(AssignmentDistribution $distribution, User $teacher): void
    {
        if ($teacher->role !== 'admin' && (int) $distribution->user_id !== (int) $teacher->id) {
            abort(403, 'Bạn không có quyền hủy lượt giao bài này.');
        }

        if ($distribution->submissions()->exists()) {
            throw new DomainException('Bài tập đã có học viên nộp bài, không thể hủy giao.');
        }

        $distribution->delete();
    }

    private function notifyStudentsOnActivation(AssignmentDistribution $distribution, CourseClass $class, Assignment $exam): void
    {
        $distribution->loadMissing('type', 'lessonSession');

        $activeStudents = $class->students()
            ->wherePivotIn('status', [
                ClassMemberStatus::DangHoc->value,
                ClassMemberStatus::TiepTucHoc->value,
            ])
            ->get();

        if ($activeStudents->isEmpty()) {
            return;
        }

        $typeName = $distribution->type?->name ?? 'Bài tập';
        $sessionLabel = $distribution->lessonSession?->lesson_date
            ? ' (buổi ngày ' . Carbon::parse($distribution->lessonSession->lesson_date)->format('d/m/Y') . ')'
            : '';
        $closeLabel = $distribution->close_time ? $distribution->close_time->format('H:i d/m/Y') : '';
        $title = 'Bạn có bài tập mới: ' . ($exam->title ?? 'Bài tập');
        $content = "Bài tập \"{$exam->title}\" ({$typeName}){$sessionLabel} của lớp {$class->class_name} đã được mở. Hạn nộp bài: {$closeLabel}.";

        $this->notifications->send(
            $title,
            $content,
            $activeStudents,
            $distribution->user_id,
            "assignment_opened:{$distribution->id}",
            email: true,
            deduplicate: true,
            meta: ['class_id' => $class->id, 'distribution_id' => $distribution->id]
        );
    }

    private function teacherManagesClass(User $teacher, int $classId): bool
    {
        if ($teacher->role === 'admin') {
            return true;
        }

        return DB::table('class_user')
            ->where('course_class_id', $classId)
            ->where('user_id', $teacher->id)
            ->exists();
    }
}
