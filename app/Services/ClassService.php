<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseClass;
use App\Models\LessonSession;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * [M1 - Người 1] Quy trình 2.1.4: quản lý lớp học (tạo, sửa, xóa, sinh mã lớp và tính ngày kết thúc).
 */
class ClassService
{
    /**
     * Lấy danh sách lớp học phân trang theo khóa học / từ khóa tìm kiếm và trạng thái nút thao tác.
     *
     * @return array{
     *     classes: \Illuminate\Contracts\Pagination\LengthAwarePaginator,
     *     courses: \Illuminate\Database\Eloquent\Collection<int, Course>,
     *     selectedCourse: ?Course,
     *     actionStates: array<int, array{canEdit: bool, canDelete: bool}>
     * }
     */
    public function listClasses(?int $courseId = null, string $search = '', int $perPage = 10): array
    {
        $hasClassCode = Schema::hasColumn('course_classes', 'class_code');

        $classes = CourseClass::with(['course', 'teacher'])
            ->withCount('students')
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->when($search !== '', function ($q) use ($search, $hasClassCode) {
                $q->where(function ($sub) use ($search, $hasClassCode) {
                    $sub->where('class_name', 'like', "%{$search}%");
                    if ($hasClassCode) {
                        $sub->orWhere('class_code', 'like', "%{$search}%");
                    }
                });
            })
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'classes' => $classes,
            'courses' => Course::orderBy('name')->get(),
            'selectedCourse' => $courseId ? Course::find($courseId) : null,
            'actionStates' => $this->actionStates($classes->items()),
        ];
    }

    /**
     * Danh sách khóa học đang mở để Admin chọn khi tạo lớp học.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Course>
     */
    public function visibleCourses()
    {
        return Course::visible()->orderBy('name')->get();
    }

    /**
     * Chuẩn bị dữ liệu meta theo khóa học phục vụ tính mã lớp và ngày kết thúc tự động trên giao diện.
     *
     * @param  iterable<int, Course>  $courses
     * @return array<int, array{id: int, name: string, duration_hours: int, total_sessions: int, next_class_code: string}>
     */
    public function courseFormMetadata(iterable $courses): array
    {
        $metadata = [];

        foreach ($courses as $course) {
            $metadata[$course->id] = [
                'id' => (int) $course->id,
                'name' => $course->name,
                'duration_hours' => (int) $course->duration,
                'total_sessions' => $this->totalSessionsForCourse($course),
                'next_class_code' => $this->generateClassCode($course),
            ];
        }

        return $metadata;
    }

    /**
     * Sinh mã lớp học theo quy tắc: chữ cái đầu các từ của tên khóa học + số thứ tự lớp trong khóa.
     */
    public function generateClassCode(Course $course): string
    {
        $prefix = $this->courseInitials($course->name);
        $seq = $course->courseClasses()->count() + 1;
        $hasClassCode = Schema::hasColumn('course_classes', 'class_code');

        do {
            $code = sprintf('%s%02d', $prefix, $seq);
            $seq++;
        } while ($hasClassCode && CourseClass::where('class_code', $code)->exists());

        return $code;
    }

    /**
     * Quy đổi thời lượng khóa học (giờ) sang tổng số buổi học (2 giờ/buổi, làm tròn lên).
     */
    public function totalSessionsForCourse(Course $course): int
    {
        $totalHours = (int) $course->duration;

        return $totalHours > 0 ? (int) ceil($totalHours / 2) : 0;
    }

    /**
     * Tự động tính ngày kết thúc lớp:
     * Số ngày kéo dài = ceil(Tổng số buổi / Số buổi trong tuần) * 7
     * Ngày kết thúc = Ngày bắt đầu + Số ngày kéo dài
     */
    public function calculateEndDate(Course $course, Carbon|string $startDate, int $sessionsPerWeek): ?Carbon
    {
        $totalSessions = $this->totalSessionsForCourse($course);
        if ($totalSessions <= 0 || $sessionsPerWeek <= 0) {
            return null;
        }

        $weeks = (int) ceil($totalSessions / $sessionsPerWeek);
        $durationDays = $weeks * 7;

        return Carbon::parse($startDate)->startOfDay()->addDays($durationDays);
    }

    public function canEdit(CourseClass $class): bool
    {
        return $this->modificationBlockingReason($class) === null;
    }

    public function canDelete(CourseClass $class): bool
    {
        return $this->modificationBlockingReason($class) === null;
    }

    /**
     * Trả về lý do chặn sửa/xóa lớp học (null nếu đủ điều kiện).
     */
    public function modificationBlockingReason(CourseClass $class): ?string
    {
        if ($class->status === config('lms.class_status_ended')) {
            return 'Không thể thao tác vì lớp học đã kết thúc.';
        }

        if (! $class->start_date || ! $class->start_date->copy()->startOfDay()->gt(today())) {
            return 'Chỉ được sửa hoặc xóa lớp học khi chưa đến thời gian mở lớp.';
        }

        if ($class->students()->exists()) {
            return 'Không thể thao tác vì lớp học đã có học viên tham gia.';
        }

        $sessionIds = $class->lessonSessions()->pluck('id');

        if ($sessionIds->isNotEmpty()) {
            if (Schema::hasTable('assignment_distributions')
                && DB::table('assignment_distributions')->whereIn('lesson_session_id', $sessionIds)->exists()) {
                return 'Không thể thao tác vì lớp học đã phát sinh bài tập hoặc bài kiểm tra.';
            }

            $hasAttendanceRecord = Schema::hasTable('attendances')
                && DB::table('attendances')->whereIn('lesson_session_id', $sessionIds)->exists();
            $hasMarkedSession = Schema::hasColumn('lesson_sessions', 'attendance_status')
                && LessonSession::where('course_class_id', $class->id)
                    ->where('attendance_status', 'Đã điểm danh')
                    ->exists();

            if ($hasAttendanceRecord || $hasMarkedSession) {
                return 'Không thể thao tác vì lớp học đã có dữ liệu điểm danh.';
            }
        }

        if (Schema::hasTable('learning_results')
            && DB::table('learning_results')->where('course_class_id', $class->id)->exists()) {
            return 'Không thể thao tác vì lớp học đã có dữ liệu điểm số.';
        }

        return null;
    }

    /**
     * @param  iterable<int, CourseClass>  $classes
     * @return array<int, array{canEdit: bool, canDelete: bool}>
     */
    public function actionStates(iterable $classes): array
    {
        $states = [];
        foreach ($classes as $class) {
            $canModify = $this->canEdit($class);
            $states[$class->id] = [
                'canEdit' => $canModify,
                'canDelete' => $canModify,
            ];
        }

        return $states;
    }

    public function create(array $data): CourseClass
    {
        $course = Course::findOrFail($data['course_id']);
        if ($course->is_hidden) {
            throw new DomainException('Khóa học này đang bị ẩn, không thể tạo lớp học mới.');
        }

        $sessionsPerWeek = (int) $data['sessions_per_week'];
        $totalSessions = $this->totalSessionsForCourse($course);
        $calculatedEndDate = $this->calculateEndDate($course, $data['start_date'], $sessionsPerWeek);

        if ($totalSessions <= 0 || $calculatedEndDate === null) {
            throw new DomainException('Khóa học này chưa có thời lượng hợp lệ để tính số buổi học.');
        }

        $endDate = isset($data['end_date']) && $data['end_date'] !== ''
            ? Carbon::parse($data['end_date'])->startOfDay()
            : $calculatedEndDate->copy();

        if ($endDate->lt($calculatedEndDate)) {
            throw new DomainException('Ngày kết thúc lớp học phải lớn hơn hoặc bằng ngày kết thúc hệ thống tự tính (' . $calculatedEndDate->format('d/m/Y') . ').');
        }

        return DB::transaction(function () use ($course, $data, $sessionsPerWeek, $totalSessions, $endDate) {
            $attributes = [
                'class_name' => trim((string) $data['class_name']),
                'start_date' => Carbon::parse($data['start_date'])->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'room' => isset($data['room']) && trim((string) $data['room']) !== '' ? trim((string) $data['room']) : null,
                'course_id' => $course->id,
                'status' => config('lms.class_status_running'),
            ];

            if (Schema::hasColumn('course_classes', 'class_code')) {
                $attributes['class_code'] = $this->generateClassCode($course);
            }
            if (Schema::hasColumn('course_classes', 'sessions_per_week')) {
                $attributes['sessions_per_week'] = $sessionsPerWeek;
            }
            if (Schema::hasColumn('course_classes', 'description')) {
                $attributes['description'] = isset($data['description']) && trim((string) $data['description']) !== ''
                    ? trim((string) $data['description'])
                    : null;
            }

            $class = CourseClass::create($attributes);
            $this->syncLessonSessions($class, $totalSessions, $sessionsPerWeek);

            return $class;
        });
    }

    public function update(CourseClass $class, array $data): CourseClass
    {
        if ($reason = $this->modificationBlockingReason($class)) {
            throw new DomainException($reason);
        }

        $course = $class->course()->firstOrFail();
        $sessionsPerWeek = (int) $data['sessions_per_week'];
        $totalSessions = $this->totalSessionsForCourse($course);
        $calculatedEndDate = $this->calculateEndDate($course, $data['start_date'], $sessionsPerWeek);

        if ($totalSessions <= 0 || $calculatedEndDate === null) {
            throw new DomainException('Khóa học này chưa có thời lượng hợp lệ để tính số buổi học.');
        }

        $endDate = isset($data['end_date']) && $data['end_date'] !== ''
            ? Carbon::parse($data['end_date'])->startOfDay()
            : $calculatedEndDate->copy();

        if ($endDate->lt($calculatedEndDate)) {
            throw new DomainException('Ngày kết thúc lớp học phải lớn hơn hoặc bằng ngày kết thúc hệ thống tự tính (' . $calculatedEndDate->format('d/m/Y') . ').');
        }

        return DB::transaction(function () use ($class, $data, $sessionsPerWeek, $totalSessions, $endDate) {
            $attributes = [
                'class_name' => trim((string) $data['class_name']),
                'start_date' => Carbon::parse($data['start_date'])->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'room' => isset($data['room']) && trim((string) $data['room']) !== '' ? trim((string) $data['room']) : null,
            ];

            if (Schema::hasColumn('course_classes', 'sessions_per_week')) {
                $attributes['sessions_per_week'] = $sessionsPerWeek;
            }
            if (Schema::hasColumn('course_classes', 'description')) {
                $attributes['description'] = isset($data['description']) && trim((string) $data['description']) !== ''
                    ? trim((string) $data['description'])
                    : null;
            }

            $class->update($attributes);

            $class->lessonSessions()->delete();
            $this->syncLessonSessions($class, $totalSessions, $sessionsPerWeek);

            return $class->fresh();
        });
    }

    public function delete(CourseClass $class): void
    {
        if ($reason = $this->modificationBlockingReason($class)) {
            throw new DomainException($reason);
        }

        DB::transaction(function () use ($class) {
            $class->lessonSessions()->delete();
            $class->delete();
        });
    }

    private function syncLessonSessions(CourseClass $class, int $totalSessions, int $sessionsPerWeek): void
    {
        $startDate = $class->start_date->copy()->startOfDay();
        $frequency = max(1, $sessionsPerWeek);

        for ($i = 0; $i < $totalSessions; $i++) {
            $week = intdiv($i, $frequency);
            $slot = $i % $frequency;
            $dayOffset = ($week * 7) + (int) floor(($slot * 7) / $frequency);

            $class->lessonSessions()->create([
                'lesson_date' => $startDate->copy()->addDays($dayOffset)->format('Y-m-d'),
            ]);
        }
    }

    private function courseInitials(string $courseName): string
    {
        $normalized = str_replace(['đ', 'Đ'], ['d', 'D'], $courseName);
        $ascii = Str::ascii($normalized);
        $words = preg_split('/[\s\-_\/]+/', trim($ascii)) ?: [];

        $initials = '';
        foreach ($words as $word) {
            if (preg_match('/([A-Za-z])/', $word, $matches)) {
                $initials .= strtoupper($matches[1]);
            }
        }

        return $initials !== '' ? $initials : 'LH';
    }
}
