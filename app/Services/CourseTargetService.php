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

    public const SKILL_LABELS = [
        'listening' => 'Listening',
        'reading' => 'Reading',
        'writing' => 'Writing',
        'speaking' => 'Speaking',
    ];

    public const SKILL_SHORT_LABELS = [
        'listening' => 'L',
        'reading' => 'R',
        'writing' => 'W',
        'speaking' => 'S',
    ];

    public function syncOverall(Course $course): void
    {
        $overall = IeltsScoreService::calculateOverall(
            array_map(fn ($skill) => $course->{"target_{$skill}"}, self::SKILLS)
        );

        $course->output_overall = $overall;
        $course->output_target = $this->formatTargetSummary($course, $overall);
        $course->save();
    }

    /** Mục tiêu Overall dùng để so sánh (test lại, xét đầu ra). NULL nếu khóa học chưa có mục tiêu nào */
    public function overallTarget(Course $course): ?float
    {
        return $course->output_overall !== null ? (float) $course->output_overall : null;
    }

    public function formatTargetSummary(Course $course, ?float $overall): ?string
    {
        if ($overall === null) {
            return null;
        }

        $parts = [];
        foreach (self::SKILLS as $skill) {
            $value = $course->{"target_{$skill}"};
            if ($value !== null) {
                $short = self::SKILL_SHORT_LABELS[$skill];
                $parts[] = "{$short}: " . number_format((float) $value, 1);
            }
        }

        $overallText = 'Overall ' . number_format($overall, 1);

        return empty($parts) ? $overallText : "{$overallText} (" . implode(', ', $parts) . ')';
    }
}
