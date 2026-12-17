<?php

namespace App\Services;

use App\Models\Course;
use DomainException;

/**
 * [M1 - Người 1] Quy trình 2.1.3: quản lý khóa học (tạo, sửa, xóa, ẩn, bỏ ẩn).
 *  - Khóa học chưa có lớp nào: Sửa, Xóa, Ẩn.
 *  - Khóa học chỉ còn lớp đã kết thúc: chỉ Ẩn.
 *  - Khóa học còn lớp chưa kết thúc: không Sửa, Xóa, Ẩn.
 */
class CourseService
{
    public function __construct(
        protected CourseTargetService $targetService,
    ) {}

    /**
     * Lấy danh sách khóa học phân trang theo tab (open/hidden), từ khóa tìm kiếm và trạng thái nút thao tác.
     *
     * @return array{
     *     courses: \Illuminate\Contracts\Pagination\LengthAwarePaginator,
     *     openCount: int,
     *     hiddenCount: int,
     *     actionStates: array<int, array{canEdit: bool, canDelete: bool, canHide: bool, canUnhide: bool}>
     * }
     */
    public function listCourses(string $tab, string $search = '', int $perPage = 15): array
    {
        $isHiddenTab = $tab === 'hidden';
        $endedStatus = config('lms.class_status_ended');

        $query = Course::query()
            ->withCount('courseClasses')
            ->withCount([
                'courseClasses as active_classes_count' => fn ($q) => $q->where('status', '!=', $endedStatus),
            ])
            ->where('is_hidden', $isHiddenTab);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%");
            });
        }

        $courses = $query->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'courses' => $courses,
            'openCount' => Course::visible()->count(),
            'hiddenCount' => Course::hidden()->count(),
            'actionStates' => $this->actionStates($courses->items()),
        ];
    }

    public function nextCourseCodePreview(): int
    {
        return (int) (Course::max('id') ?? 0) + 1;
    }

    public function canEdit(Course $course): bool
    {
        return $this->hasNoClasses($course);
    }

    public function canDelete(Course $course): bool
    {
        return $this->hasNoClasses($course);
    }

    public function canHide(Course $course): bool
    {
        return ! $course->is_hidden && $this->hasOnlyEndedOrNoClasses($course);
    }

    public function canUnhide(Course $course): bool
    {
        return (bool) $course->is_hidden;
    }

    /**
     * @param  iterable<int, Course>  $courses
     * @return array<int, array{canEdit: bool, canDelete: bool, canHide: bool, canUnhide: bool}>
     */
    public function actionStates(iterable $courses): array
    {
        $states = [];
        foreach ($courses as $course) {
            $states[$course->id] = [
                'canEdit' => $this->canEdit($course),
                'canDelete' => $this->canDelete($course),
                'canHide' => $this->canHide($course),
                'canUnhide' => $this->canUnhide($course),
            ];
        }

        return $states;
    }

    public function create(array $data): Course
    {
        $course = Course::create([
            ...$this->extractAttributes($data),
            'is_hidden' => false,
        ]);

        $this->targetService->syncOverall($course);

        return $course;
    }

    public function update(Course $course, array $data): Course
    {
        if (! $this->canEdit($course)) {
            throw new DomainException('Chỉ được sửa khóa học khi khóa học chưa có lớp nào.');
        }

        $course->update($this->extractAttributes($data));
        $this->targetService->syncOverall($course);

        return $course;
    }

    public function delete(Course $course): void
    {
        if (! $this->canDelete($course)) {
            throw new DomainException('Không thể xóa khóa học vì đã có lớp học thuộc khóa học này.');
        }

        $course->delete();
    }

    public function hide(Course $course): void
    {
        if ($course->is_hidden) {
            throw new DomainException('Khóa học này đã ở trạng thái ẩn.');
        }

        if (! $this->canHide($course)) {
            throw new DomainException('Chỉ được ẩn khóa học khi chưa có lớp hoặc toàn bộ lớp đã kết thúc.');
        }

        $course->update(['is_hidden' => true]);
    }

    public function unhide(Course $course): void
    {
        if (! $this->canUnhide($course)) {
            throw new DomainException('Khóa học này đang ở trạng thái mở.');
        }

        $course->update(['is_hidden' => false]);
    }

    private function hasNoClasses(Course $course): bool
    {
        if ($course->getAttribute('course_classes_count') !== null) {
            return (int) $course->getAttribute('course_classes_count') === 0;
        }

        return $course->courseClasses()->doesntExist();
    }

    private function hasOnlyEndedOrNoClasses(Course $course): bool
    {
        if ($course->getAttribute('active_classes_count') !== null) {
            return (int) $course->getAttribute('active_classes_count') === 0;
        }

        return $course->courseClasses()
            ->where('status', '!=', config('lms.class_status_ended'))
            ->doesntExist();
    }

    private function extractAttributes(array $data): array
    {
        $attributes = [
            'name' => trim((string) $data['name']),
            'description' => trim((string) $data['description']),
            'duration' => (string) (int) $data['duration'],
        ];

        foreach (CourseTargetService::SKILLS as $skill) {
            $field = "target_{$skill}";
            $raw = $data[$field] ?? null;
            $attributes[$field] = ($raw === null || $raw === '') ? null : (float) $raw;
        }

        return $attributes;
    }
}
