<?php

namespace App\Services;

use App\Models\Course;

/**
 * [M1 - Người 1] Quy trình 2.1.3: mục tiêu đầu ra của khóa học.
 * Admin chỉ nhập mục tiêu từng kỹ năng (ít nhất 1 kỹ năng). Mục tiêu Overall do hệ thống tự tính
 * từ các kỹ năng có mục tiêu (bỏ qua kỹ năng để trống, làm tròn IELTS). Gọi syncOverall() mỗi khi lưu khóa học.
 */
class CourseTargetService
{
    public const SKILLS = ['listening', 'reading', 'writing', 'speaking'];

    public function syncOverall(Course $course): void
    {
        $course->output_overall = IeltsScoreService::calculateOverall(
            array_map(fn ($skill) => $course->{"target_{$skill}"}, self::SKILLS)
        );
        $course->save();
    }

    /** Mục tiêu Overall dùng để so sánh (test lại, xét đầu ra). NULL nếu khóa học chưa có mục tiêu nào */
    public function overallTarget(Course $course): ?float
    {
        return $course->output_overall !== null ? (float) $course->output_overall : null;
    }
}
