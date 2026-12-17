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
 * [M1 - Người 1] Quy trình 2.1.4: quản lý lớp học (tạo, sửa, xóa, ẩn, sinh mã lớp và tính ngày kết thúc).
 *  - Tên lớp tự sinh: "Tên khóa học - KX" (X là số thứ tự lớp trong khóa).
 *  - Lịch học: chọn các thứ trong tuần (số buổi/tuần = số thứ đã chọn) và giờ bắt đầu, mỗi buổi đúng 2 tiếng.
 *  - Lớp chưa có thành viên nào (kể cả giảng viên, trợ lý): Sửa, Xóa, Ẩn. Lớp đã kết thúc: chỉ Ẩn.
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
    public function listClasses(?int $courseId = null, string $search = '', int $perPage = 10, string $tab = 'open'): array
    {
        $hasClassCode = Schema::hasColumn('course_classes', 'class_code');
        $hasHidden = Schema::hasColumn('course_classes', 'is_hidden');

        $classes = CourseClass::with(['course', 'teacher'])
            ->withCount(['students', 'users as members_count'])
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->when($hasHidden, fn ($q) => $q->where('is_hidden', $tab === 'hidden'))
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

        $countQuery = fn (bool $hidden) => CourseClass::query()
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->when($hasHidden, fn ($q) => $q->where('is_hidden', $hidden))
            ->count();

        return [
            'classes' => $classes,
            'openCount' => $countQuery(false),
            'hiddenCount' => $hasHidden ? $countQuery(true) : 0,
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
                'next_class_name' => $this->generateClassName($course),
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
     * Sinh tên lớp học: "Tên khóa học - KX", X là số thứ tự lớp trong khóa (VD: IELTS Chuyên Sâu 6.5+ - K20).
     */
    public function generateClassName(Course $course): string
    {
        $seq = $course->courseClasses()->count() + 1;

        do {
            $name = trim($course->name).' - K'.$seq;
            $seq++;
        } while (CourseClass::where('course_id', $course->id)->where('class_name', $name)->exists());

        return $name;
    }

    /**
     * Chuẩn hóa danh sách thứ học: số nguyên 1..7 (1 = Thứ 2 ... 7 = Chủ nhật), không trùng, tăng dần.
     *
     * @return array<int, int>
     */
    public function normalizeStudyDays(mixed $days): array
    {
        $days = is_array($days) ? $days : explode(',', (string) $days);
        $days = array_unique(array_filter(
            array_map('intval', $days),
            fn ($d) => isset(CourseClass::DAY_LABELS[$d])
        ));
        sort($days);

        return array_values($days);
    }

    /** Giờ kết thúc = giờ bắt đầu + 2 tiếng (mỗi buổi học đúng 2 tiếng) */
    public function calculateEndTime(string $startTime): string
    {
        return Carbon::createFromFormat('H:i', substr($startTime, 0, 5))->addHours(2)->format('H:i');
    }

    /**
     * Ngày của từng buổi học: lần lượt các thứ đã chọn, tính từ ngày mở lớp.
     *
     * @param  array<int, int>  $studyDays
     * @return array<int, Carbon>
     */
    public function scheduleDates(Carbon|string $startDate, array $studyDays, int $totalSessions): array
    {
        $studyDays = $this->normalizeStudyDays($studyDays);
        if ($studyDays === [] || $totalSessions <= 0) {
            return [];
        }

        $dates = [];
        $date = Carbon::parse($startDate)->startOfDay();
        while (count($dates) < $totalSessions) {
            if (in_array($date->dayOfWeekIso, $studyDays, true)) {
                $dates[] = $date->copy();
            }
            $date->addDay();
        }

        return $dates;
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
     *  - Có chọn thứ học (mảng): ngày kết thúc = ngày của buổi học cuối cùng theo lịch.
     *  - Chỉ có số buổi/tuần (lớp cũ): Ngày bắt đầu + ceil(Tổng số buổi / Số buổi trong tuần) * 7 ngày.
     *
     * @param  int|array<int, int>  $schedule  số buổi/tuần hoặc danh sách thứ học
     */
    public function calculateEndDate(Course $course, Carbon|string $startDate, int|array $schedule): ?Carbon
    {
        $totalSessions = $this->totalSessionsForCourse($course);

        if (is_array($schedule)) {
            $dates = $this->scheduleDates($startDate, $schedule, $totalSessions);

            return $dates === [] ? null : end($dates)->copy();
        }

        $sessionsPerWeek = $schedule;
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

    /** Ẩn được khi: lớp chưa có thành viên nào (đủ điều kiện sửa/xóa) hoặc lớp đã kết thúc */
    public function canHide(CourseClass $class): bool
    {
        if ($class->is_hidden) {
            return false;
        }

        return $class->status === config('lms.class_status_ended') || $this->canEdit($class);
    }

    public function canUnhide(CourseClass $class): bool
    {
        return (bool) $class->is_hidden;
    }

    public function hide(CourseClass $class): void
    {
        if ($class->is_hidden) {
            throw new DomainException('Lớp học này đã ở trạng thái ẩn.');
        }
        if (! $this->canHide($class)) {
            throw new DomainException('Chỉ được ẩn lớp học chưa có thành viên nào hoặc lớp học đã kết thúc.');
        }

        $class->update(['is_hidden' => true]);
    }

    public function unhide(CourseClass $class): void
    {
        if (! $this->canUnhide($class)) {
            throw new DomainException('Lớp học này đang hiển thị.');
        }

        $class->update(['is_hidden' => false]);
    }

    /**
     * Trả về lý do chặn sửa/xóa lớp học (null nếu đủ điều kiện).
     */
    public function modificationBlockingReason(CourseClass $class): ?string
    {
        if ($class->status === config('lms.class_status_ended')) {
            return 'Không thể thao tác vì lớp học đã kết thúc.';
        }

        // Thành viên gồm cả giảng viên, trợ lý lớp học và học viên
        if ($class->users()->exists()) {
            return 'Không thể thao tác vì lớp học đã có thành viên tham gia.';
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
     * @return array<int, array{canEdit: bool, canDelete: bool, canHide: bool, canUnhide: bool}>
     */
    public function actionStates(iterable $classes): array
    {
        $states = [];
        foreach ($classes as $class) {
            $canModify = $this->canEdit($class);
            $states[$class->id] = [
                'canEdit' => $canModify,
                'canDelete' => $canModify,
                'canHide' => ! $class->is_hidden && ($canModify || $class->status === config('lms.class_status_ended')),
                'canUnhide' => $this->canUnhide($class),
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

        [$studyDays, $totalSessions, $endDate] = $this->resolveSchedule($course, $data);

        return DB::transaction(function () use ($course, $data, $studyDays, $totalSessions, $endDate) {
            $attributes = [
                'class_name' => $this->generateClassName($course),
                'start_date' => Carbon::parse($data['start_date'])->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'room' => isset($data['room']) && trim((string) $data['room']) !== '' ? trim((string) $data['room']) : null,
                'course_id' => $course->id,
                'status' => config('lms.class_status_running'),
            ];

            if (Schema::hasColumn('course_classes', 'class_code')) {
                $attributes['class_code'] = $this->generateClassCode($course);
            }
            $attributes += $this->scheduleAttributes($studyDays, $data);
            if (Schema::hasColumn('course_classes', 'description')) {
                $attributes['description'] = isset($data['description']) && trim((string) $data['description']) !== ''
                    ? trim((string) $data['description'])
                    : null;
            }

            $class = CourseClass::create($attributes);
            $this->syncLessonSessions($class, $totalSessions, $studyDays);

            return $class;
        });
    }

    public function update(CourseClass $class, array $data): CourseClass
    {
        if ($reason = $this->modificationBlockingReason($class)) {
            throw new DomainException($reason);
        }

        $course = $class->course()->firstOrFail();
        [$studyDays, $totalSessions, $endDate] = $this->resolveSchedule($course, $data);

        return DB::transaction(function () use ($class, $data, $studyDays, $totalSessions, $endDate) {
            // Tên lớp giữ nguyên (đã tự sinh theo khóa học lúc tạo, khóa học không đổi được)
            $attributes = [
                'start_date' => Carbon::parse($data['start_date'])->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'room' => isset($data['room']) && trim((string) $data['room']) !== '' ? trim((string) $data['room']) : null,
            ];

            $attributes += $this->scheduleAttributes($studyDays, $data);
            if (Schema::hasColumn('course_classes', 'description')) {
                $attributes['description'] = isset($data['description']) && trim((string) $data['description']) !== ''
                    ? trim((string) $data['description'])
                    : null;
            }

            $class->update($attributes);

            $class->lessonSessions()->delete();
            $this->syncLessonSessions($class, $totalSessions, $studyDays);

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

    /**
     * Kiểm tra lịch học và tính ngày kết thúc. Trả về [thứ học, tổng số buổi, ngày kết thúc].
     *
     * @return array{0: array<int, int>, 1: int, 2: Carbon}
     */
    private function resolveSchedule(Course $course, array $data): array
    {
        $studyDays = $this->normalizeStudyDays($data['study_days'] ?? []);
        if ($studyDays === []) {
            throw new DomainException('Vui lòng chọn ít nhất một thứ học trong tuần.');
        }

        $totalSessions = $this->totalSessionsForCourse($course);
        $calculatedEndDate = $this->calculateEndDate($course, $data['start_date'], $studyDays);

        if ($totalSessions <= 0 || $calculatedEndDate === null) {
            throw new DomainException('Khóa học này chưa có thời lượng hợp lệ để tính số buổi học.');
        }

        $endDate = isset($data['end_date']) && $data['end_date'] !== ''
            ? Carbon::parse($data['end_date'])->startOfDay()
            : $calculatedEndDate->copy();

        if ($endDate->lt($calculatedEndDate)) {
            throw new DomainException('Ngày kết thúc lớp học phải lớn hơn hoặc bằng ngày kết thúc hệ thống tự tính (' . $calculatedEndDate->format('d/m/Y') . ').');
        }

        return [$studyDays, $totalSessions, $endDate];
    }

    /** Cột lịch học: số buổi/tuần = số thứ đã chọn; giờ kết thúc = giờ bắt đầu + 2 tiếng */
    private function scheduleAttributes(array $studyDays, array $data): array
    {
        $attributes = [];
        if (Schema::hasColumn('course_classes', 'sessions_per_week')) {
            $attributes['sessions_per_week'] = count($studyDays);
        }
        if (Schema::hasColumn('course_classes', 'study_days')) {
            $attributes['study_days'] = implode(',', $studyDays);
        }
        if (Schema::hasColumn('course_classes', 'start_time') && ! empty($data['start_time'])) {
            $start = substr((string) $data['start_time'], 0, 5);
            $attributes['start_time'] = $start;
            $attributes['end_time'] = $this->calculateEndTime($start);
        }

        return $attributes;
    }

    /** @param  int|array<int, int>  $schedule  danh sách thứ học (hoặc số buổi/tuần với dữ liệu cũ) */
    private function syncLessonSessions(CourseClass $class, int $totalSessions, int|array $schedule): void
    {
        if (is_array($schedule)) {
            foreach ($this->scheduleDates($class->start_date, $schedule, $totalSessions) as $date) {
                $class->lessonSessions()->create(['lesson_date' => $date->format('Y-m-d')]);
            }

            return;
        }

        $startDate = $class->start_date->copy()->startOfDay();
        $frequency = max(1, $schedule);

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
