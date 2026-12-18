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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * [M2 - Người 2] Quy trình 2.1.8: Điểm danh học viên và cảnh báo chuyên cần.
 * - Chỉ điểm danh học viên có trạng thái Đang học / Tiếp tục học.
 * - Đồng bộ sẵn kết quả đơn xin nghỉ đã duyệt (Đủ) / từ chối (Vắng).
 * - Bắt buộc tích chọn đầy đủ tất cả học viên trước khi Xác nhận kết thúc.
 * - Bỏ qua buổi học nằm trong thời gian bảo lưu khi tính tổng buổi nghỉ.
 * - Buổi học trong thời gian bảo lưu của học viên: ẩn ô Đủ/Vắng, không bắt buộc điểm danh khi xác nhận.
 * - Thống kê tổng số đơn xin nghỉ đã xử lý (Đã duyệt / Từ chối) của từng học viên trong lớp.
 * - Ngưỡng cảnh báo lấy từ config('lms.attendance_warning_level1' / 'level2').
 */
class AttendanceService
{
    public function __construct(
        private DeadlineService $deadlines,
        private NotificationService $notifications,
    ) {}

    public function assertTaAssigned(CourseClass $class, User $ta): void
    {
        $assigned = DB::table('class_user')
            ->where('course_class_id', $class->id)
            ->where('user_id', $ta->id)
            ->exists();

        abort_unless($assigned, 403, 'Bạn không có quyền truy cập dữ liệu lớp học này.');
    }

    /**
     * Chuẩn bị toàn bộ dữ liệu cho màn hình ma trận điểm danh.
     *
     * @return array<string, mixed>
     */
    public function getMatrixData(CourseClass $class, User $ta): array
    {
        $this->assertTaAssigned($class, $ta);

        $class->loadMissing([
            'course',
            'students' => fn ($q) => $q->orderBy('users.id'),
            'lessonSessions' => fn ($q) => $q->orderBy('lesson_date', 'asc')->orderBy('id', 'asc'),
        ]);

        $isClassEnded = $class->status === config('lms.class_status_ended');
        $students = $this->filterDisplayStudents($class, $isClassEnded);
        $lessonSessions = $this->annotateSessions($class->lessonSessions, $isClassEnded);
        $today = Carbon::today();

        $attendanceMatrix = $this->buildAttendanceMatrix($lessonSessions);
        $absentCounts = $this->calculateAbsentCounts($class, $students, $lessonSessions, $attendanceMatrix);
        $reservedCells = $this->buildReservedCells($class, $students, $lessonSessions);
        $leaveRequestCounts = $this->countProcessedLeaveRequests($students, $lessonSessions);

        return [
            'class' => $class,
            'students' => $students,
            'lessonSessions' => $lessonSessions,
            'attendanceMatrix' => $attendanceMatrix,
            'absentCounts' => $absentCounts,
            'reservedCells' => $reservedCells,
            'leaveRequestCounts' => $leaveRequestCounts,
            'today' => $today,
            'isClassEnded' => $isClassEnded,
            'hasEditableSession' => $lessonSessions->contains('is_editable', true),
            'warningLevel1' => (int) config('lms.attendance_warning_level1', 3),
            'warningLevel2' => (int) config('lms.attendance_warning_level2', 5),
        ];
    }

    /**
     * Lưu dữ liệu điểm danh khi Trợ lý nhấn "Xác nhận kết thúc" và gửi cảnh báo mức 1 / mức 2 nếu đạt ngưỡng.
     */
    public function confirmAndSave(
        CourseClass $class,
        User $ta,
        array $attendanceInput,
        ?string $selectedSessionId = null
    ): int {
        $this->assertTaAssigned($class, $ta);

        if ($class->status === config('lms.class_status_ended')) {
            throw new DomainException('Lớp học đã kết thúc, không thể chỉnh sửa điểm danh.');
        }

        $class->loadMissing([
            'students' => fn ($q) => $q->orderBy('users.id'),
            'lessonSessions' => fn ($q) => $q->orderBy('lesson_date', 'asc')->orderBy('id', 'asc'),
        ]);

        $students = $this->filterAttendingStudents($class->students);
        if ($students->isEmpty()) {
            throw new DomainException('Lớp hiện chưa có học viên đang học để điểm danh.');
        }

        $lessonSessions = $this->annotateSessions($class->lessonSessions, false);
        $editableSessions = $lessonSessions->filter(fn ($s) => $s->is_editable)->values();

        if ($editableSessions->isEmpty()) {
            throw new DomainException('Hiện không có buổi học nào trong thời gian được phép điểm danh.');
        }

        $targetSessions = $this->resolveTargetSessions($editableSessions, $attendanceInput, $selectedSessionId);
        $studentIds = $students->pluck('id')->all();
        // Buổi học nằm trong thời gian bảo lưu của học viên: không bắt buộc và không lưu điểm danh
        $reservedCells = $this->buildReservedCells($class, $students, $lessonSessions);

        foreach ($targetSessions as $session) {
            $statusesForSession = $attendanceInput[$session->id] ?? [];
            if (! is_array($statusesForSession)) {
                throw new DomainException('Chưa điểm danh đủ danh sách.');
            }

            foreach ($studentIds as $studentId) {
                if (isset($reservedCells[$studentId][$session->id])) {
                    continue;
                }
                $status = $statusesForSession[$studentId] ?? null;
                if (! in_array($status, ['present', 'absent'], true)) {
                    throw new DomainException('Chưa điểm danh đủ danh sách.');
                }
            }
        }

        DB::transaction(function () use ($targetSessions, $studentIds, $attendanceInput, $reservedCells) {
            foreach ($targetSessions as $session) {
                foreach ($studentIds as $studentId) {
                    if (isset($reservedCells[$studentId][$session->id])) {
                        continue;
                    }
                    Attendance::updateOrCreate(
                        [
                            'lesson_session_id' => $session->id,
                            'user_id' => $studentId,
                        ],
                        ['status' => $attendanceInput[$session->id][$studentId]]
                    );
                }

                LessonSession::where('id', $session->id)
                    ->update(['attendance_status' => 'Đã điểm danh']);
            }
        });

        // Sau khi lưu, tính lại tổng số buổi nghỉ và gửi cảnh báo mức 1 / mức 2 theo config('lms.*')
        $attendanceMatrix = $this->buildAttendanceMatrix($lessonSessions);
        $absentCounts = $this->calculateAbsentCounts($class, $students, $lessonSessions, $attendanceMatrix);
        $level1 = (int) config('lms.attendance_warning_level1', 3);
        $level2 = (int) config('lms.attendance_warning_level2', 5);

        foreach ($students as $student) {
            $this->dispatchAttendanceWarning(
                $class,
                $student,
                $absentCounts[$student->id] ?? 0,
                $level1,
                $level2,
                $ta->id
            );
        }

        return $targetSessions->count();
    }

    private function filterDisplayStudents(CourseClass $class, bool $isClassEnded): Collection
    {
        if ($isClassEnded) {
            return $class->students->filter(function (User $student) {
                $status = ClassMemberStatus::tryFrom((string) $student->pivot?->status);

                return $status?->canView() ?? false;
            })->values();
        }

        return $this->filterAttendingStudents($class->students);
    }

    private function filterAttendingStudents(Collection $students): Collection
    {
        return $students->filter(function (User $student) {
            $status = ClassMemberStatus::tryFrom((string) $student->pivot?->status);

            return $status?->canAttend() ?? false;
        })->values();
    }

    private function annotateSessions(Collection $lessonSessions, bool $isClassEnded): Collection
    {
        $today = Carbon::today();
        $ordered = $lessonSessions->values();

        foreach ($ordered as $session) {
            $sessionDate = Carbon::parse($session->lesson_date)->startOfDay();
            $isEditable = ! $isClassEnded && ! $today->lt($sessionDate);

            $session->start_valid_date = $sessionDate;
            $session->is_editable = $isEditable;
            $session->is_completed_attendance = mb_strtolower((string) $session->attendance_status) === 'đã điểm danh';
        }

        return $ordered;
    }

    private function resolveTargetSessions(
        Collection $editableSessions,
        array $attendanceInput,
        ?string $selectedSessionId
    ): Collection {
        if ($selectedSessionId !== null && $selectedSessionId !== '' && $selectedSessionId !== 'all') {
            $matched = $editableSessions->firstWhere('id', (int) $selectedSessionId);
            if (! $matched) {
                throw new DomainException('Buổi học được chọn hiện chưa đến ngày học hoặc không thể chỉnh sửa.');
            }

            return collect([$matched]);
        }

        $touched = $editableSessions->filter(
            fn ($session) => ! empty($attendanceInput[$session->id]) && is_array($attendanceInput[$session->id])
        )->values();

        if ($touched->isEmpty()) {
            throw new DomainException('Chưa điểm danh đủ danh sách.');
        }

        return $touched;
    }

    /**
     * Trả về ma trận [user_id][session_id] => 'present'|'absent'|...
     * Nếu buổi chưa có dòng Attendance nhưng học viên có đơn xin nghỉ Đã duyệt/Từ chối thì đồng bộ sẵn theo giả mã.
     */
    private function buildAttendanceMatrix(Collection $lessonSessions): array
    {
        $matrix = [];
        $sessionIds = $lessonSessions->pluck('id')->all();

        if (empty($sessionIds)) {
            return $matrix;
        }

        $attendances = Attendance::whereIn('lesson_session_id', $sessionIds)->get(['user_id', 'lesson_session_id', 'status']);
        foreach ($attendances as $attendance) {
            $matrix[$attendance->user_id][$attendance->lesson_session_id] = $attendance->status;
        }

        $processedLeaveRequests = LeaveRequest::whereIn('lesson_session_id', $sessionIds)
            ->whereIn('status', ['Đã duyệt', 'approved', 'Từ chối', 'rejected'])
            ->get(['user_id', 'lesson_session_id', 'status']);

        foreach ($processedLeaveRequests as $leave) {
            if (isset($matrix[$leave->user_id][$leave->lesson_session_id])) {
                continue;
            }

            $matrix[$leave->user_id][$leave->lesson_session_id] = in_array($leave->status, ['Đã duyệt', 'approved'], true)
                ? 'present'
                : 'absent';
        }

        return $matrix;
    }

    /**
     * Đánh dấu các buổi học nằm trong thời gian bảo lưu của từng học viên.
     * Khoảng bảo lưu: từ ngày bảo lưu (reserved_at) đến trước ngày tiếp tục học (resumed_at), giống DeadlineService::inReservation.
     *
     * @return array<int, array<int, true>> [user_id][session_id] => true
     */
    private function buildReservedCells(CourseClass $class, Collection $students, Collection $lessonSessions): array
    {
        $cells = [];
        if ($students->isEmpty() || $lessonSessions->isEmpty()) {
            return $cells;
        }

        $windows = DB::table('class_user')
            ->where('course_class_id', $class->id)
            ->whereIn('user_id', $students->pluck('id')->all())
            ->whereNotNull('reserved_at')
            ->get(['user_id', 'reserved_at', 'resumed_at']);

        foreach ($windows as $window) {
            $from = Carbon::parse($window->reserved_at)->startOfDay();
            $to = $window->resumed_at ? Carbon::parse($window->resumed_at)->startOfDay() : Carbon::now();

            foreach ($lessonSessions as $session) {
                if (! $session->lesson_date) {
                    continue;
                }
                $date = Carbon::parse($session->lesson_date)->startOfDay();
                if ($date->gte($from) && $date->lt($to)) {
                    $cells[(int) $window->user_id][(int) $session->id] = true;
                }
            }
        }

        return $cells;
    }

    /**
     * Đếm số đơn xin nghỉ đã được xử lý (Đã duyệt / Từ chối) của từng học viên trong các buổi học của lớp.
     *
     * @return array<int, array{approved: int, rejected: int, total: int}>
     */
    private function countProcessedLeaveRequests(Collection $students, Collection $lessonSessions): array
    {
        $counts = [];
        foreach ($students as $student) {
            $counts[$student->id] = ['approved' => 0, 'rejected' => 0, 'total' => 0];
        }

        $sessionIds = $lessonSessions->pluck('id')->all();
        if (empty($counts) || empty($sessionIds)) {
            return $counts;
        }

        $rows = LeaveRequest::whereIn('lesson_session_id', $sessionIds)
            ->whereIn('user_id', array_keys($counts))
            ->whereIn('status', ['Đã duyệt', 'approved', 'Từ chối', 'rejected'])
            ->get(['user_id', 'status']);

        foreach ($rows as $row) {
            $key = in_array($row->status, ['Đã duyệt', 'approved'], true) ? 'approved' : 'rejected';
            $counts[$row->user_id][$key]++;
            $counts[$row->user_id]['total']++;
        }

        return $counts;
    }

    /**
     * Đếm tổng số buổi vắng cho từng học viên, bỏ qua các buổi thuộc khoảng thời gian bảo lưu.
     *
     * @return array<int, int>
     */
    private function calculateAbsentCounts(
        CourseClass $class,
        Collection $students,
        Collection $lessonSessions,
        array $attendanceMatrix
    ): array {
        $counts = [];

        foreach ($students as $student) {
            $absent = 0;
            foreach ($lessonSessions as $session) {
                $status = $attendanceMatrix[$student->id][$session->id] ?? null;
                if (! in_array($status, ['absent', 'Vắng'], true)) {
                    continue;
                }

                if ($session->lesson_date && $this->deadlines->inReservation($class, $student->id, Carbon::parse($session->lesson_date))) {
                    continue;
                }

                $absent++;
            }
            $counts[$student->id] = $absent;
        }

        return $counts;
    }

    /**
     * Đồng bộ lại trạng thái cảnh báo khi số buổi vắng thay đổi ngoài màn hình điểm danh (ví dụ duyệt/hoàn tác đơn xin nghỉ).
     * Không xóa thông báo lịch sử của học viên, chỉ đánh dấu đã xử lý để lần vi phạm thật tiếp theo vẫn gửi lại được cả thông báo và email.
     */
    public function reconcileStudentWarnings(CourseClass $class, User $student): void
    {
        $class->loadMissing([
            'lessonSessions' => fn ($q) => $q->orderBy('lesson_date', 'asc')->orderBy('id', 'asc'),
        ]);

        $attendanceMatrix = $this->buildAttendanceMatrix($class->lessonSessions);
        $absentCounts = $this->calculateAbsentCounts($class, collect([$student]), $class->lessonSessions, $attendanceMatrix);
        $level1 = (int) config('lms.attendance_warning_level1', 3);
        $level2 = (int) config('lms.attendance_warning_level2', 5);

        $this->resolveClearedWarnings($class, $student, $absentCounts[$student->id] ?? 0, $level1, $level2);
    }

    private function resolveClearedWarnings(
        CourseClass $class,
        User $student,
        int $totalAbsent,
        int $level1,
        int $level2
    ): void {
        $levelsToResolve = [];
        if ($totalAbsent < $level1) {
            $levelsToResolve = [1, 2];
        } elseif ($totalAbsent < $level2) {
            $levelsToResolve = [2];
        }

        foreach ($levelsToResolve as $level) {
            $activeType = "attendance_warning_level_{$level}";
            $title = "Cảnh báo vắng học mức {$level} - {$class->class_name}";

            Notification::query()
                ->where('type', $activeType)
                ->where('title', $title)
                ->whereHas('recipients', fn ($q) => $q->where('user_id', $student->id))
                ->update(['type' => "{$activeType}_resolved"]);
        }
    }

    private function dispatchAttendanceWarning(
        CourseClass $class,
        User $student,
        int $totalAbsent,
        int $level1,
        int $level2,
        int $senderId
    ): void {
        $this->resolveClearedWarnings($class, $student, $totalAbsent, $level1, $level2);

        if ($totalAbsent < $level1) {
            return;
        }

        $level = $totalAbsent >= $level2 ? 2 : 1;
        $message = $level === 1
            ? "Bạn đã vắng {$totalAbsent} buổi tại lớp {$class->class_name}. Đây là cảnh báo học tập mức 1."
            : "Bạn đã vắng {$totalAbsent} buổi tại lớp {$class->class_name}. Cảnh báo mức 2: mất quyền bảo đảm đầu ra.";

        $this->notifications->send(
            "Cảnh báo vắng học mức {$level} - {$class->class_name}",
            $message,
            $student,
            $senderId,
            "attendance_warning_level_{$level}",
            true,
            true,
            ['class_id' => $class->id]
        );
    }
}
