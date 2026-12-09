<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseClass;
use Illuminate\Support\Collection;

/**
 * [M4 - Người 4] Quy trình 2.1.15: Tổng hợp số liệu và dữ liệu biểu đồ cho
 * Dashboard tổng hợp lớp học (Trợ lý / Giáo viên) và Dashboard cá nhân (Học viên).
 */
class SummaryDashboardService
{
    public const SKILL_LABELS = [
        'listening' => 'Listening',
        'reading' => 'Reading',
        'writing' => 'Writing',
        'speaking' => 'Speaking',
    ];

    public function __construct(
        private OutputEvaluationService $evaluation,
        private CourseTargetService $targets,
    ) {}

    public function isApproved(CourseClass $class): bool
    {
        return $class->status === config('lms.class_status_ended');
    }

    /** Thông tin mục tiêu khóa học (tổng quan và từng kỹ năng có cấu hình). */
    public function courseTargets(?Course $course): array
    {
        if (! $course) {
            return ['overall' => null, 'skills' => []];
        }

        $skills = [];
        foreach (CourseTargetService::SKILLS as $skill) {
            $value = $course->{"target_{$skill}"};
            if ($value !== null) {
                $skills[$skill] = [
                    'label' => self::SKILL_LABELS[$skill],
                    'target' => (float) $value,
                ];
            }
        }

        return [
            'overall' => $this->targets->overallTarget($course),
            'skills' => $skills,
        ];
    }

    /** Số liệu và dữ liệu biểu đồ cho Dashboard tổng hợp của lớp (HĐ20, HĐ21). */
    public function classDashboard(CourseClass $class): array
    {
        $class->loadMissing('course');
        $rows = $this->evaluation->rows($class);
        $totalStudents = $rows->count();

        $passedCount = $rows->where('outcome', OutputEvaluationService::PASSED)->count();
        $failedCount = $rows->where('outcome', OutputEvaluationService::FAILED)->count();
        $guaranteedCount = $rows->where('guarantee', OutputEvaluationService::GUARANTEED)->count();
        $notGuaranteedCount = $rows->where('guarantee', OutputEvaluationService::NOT_GUARANTEED)->count();

        $passRate = $totalStudents > 0 ? round(($passedCount / $totalStudents) * 100, 1) : 0.0;
        $failRate = $totalStudents > 0 ? round(($failedCount / $totalStudents) * 100, 1) : 0.0;
        $guaranteedRate = $totalStudents > 0 ? round(($guaranteedCount / $totalStudents) * 100, 1) : 0.0;
        $notGuaranteedRate = $totalStudents > 0 ? round(($notGuaranteedCount / $totalStudents) * 100, 1) : 0.0;

        $midtermAverages = $this->skillAverages($rows, 'gk_', 'midterm');
        $finalAverages = $this->skillAverages($rows, 'ck_', 'final');
        $classAverage = $finalAverages['overall'];

        $absentWarn = (int) config('lms.attendance_warning_level1', 3);
        $missingWarn = (int) config('lms.missing_warning_level1', 7);

        $studentsMissingCount = $rows->where('total_missing', '>', 0)->count();
        $studentsWarnedCount = $rows->filter(
            fn ($r) => $r->total_absent >= $absentWarn || $r->total_missing >= $missingWarn
        )->count();

        $totalAbsentSum = (int) $rows->sum('total_absent');
        $totalMissingSum = (int) $rows->sum('total_missing');
        $courseTargets = $this->courseTargets($class->course);

        $chartData = [
            'labels' => $rows->pluck('name')->values()->all(),
            'absents' => $rows->pluck('total_absent')->values()->all(),
            'missings' => $rows->pluck('total_missing')->values()->all(),
            'midterms' => $rows->map(fn ($r) => $r->midterm !== null ? (float) $r->midterm : null)->values()->all(),
            'finals' => $rows->map(fn ($r) => $r->final !== null ? (float) $r->final : null)->values()->all(),
            'outcome' => [
                'passed' => $passedCount,
                'failed' => $failedCount,
            ],
            'guarantee' => [
                'guaranteed' => $guaranteedCount,
                'not_guaranteed' => $notGuaranteedCount,
            ],
            'targetOverall' => $courseTargets['overall'],
        ];

        return [
            'class' => $class,
            'rows' => $rows,
            'courseTargets' => $courseTargets,
            'totalStudents' => $totalStudents,
            'passedCount' => $passedCount,
            'failedCount' => $failedCount,
            'passRate' => $passRate,
            'failRate' => $failRate,
            'guaranteedCount' => $guaranteedCount,
            'notGuaranteedCount' => $notGuaranteedCount,
            'guaranteedRate' => $guaranteedRate,
            'notGuaranteedRate' => $notGuaranteedRate,
            'classAverage' => $classAverage,
            'midtermAverages' => $midtermAverages,
            'finalAverages' => $finalAverages,
            'studentsMissingCount' => $studentsMissingCount,
            'studentsWarnedCount' => $studentsWarnedCount,
            'totalAbsentSum' => $totalAbsentSum,
            'totalMissingSum' => $totalMissingSum,
            'chartData' => $chartData,
        ];
    }

    /** Số liệu và dữ liệu biểu đồ cho Dashboard học tập cá nhân (HĐ23). */
    public function studentDashboard(CourseClass $class, int $userId): array
    {
        $class->loadMissing('course');
        $row = $this->evaluation->rows($class)->firstWhere('user_id', $userId);
        $courseTargets = $this->courseTargets($class->course);

        $absentLimit = (int) config('lms.violation_absent', 5);
        $missingLimit = (int) config('lms.violation_missing', 9);

        $skillLabels = ['Listening', 'Reading', 'Writing', 'Speaking', 'Overall'];
        $midtermSeries = $row ? [
            $row->gk_listening,
            $row->gk_reading,
            $row->gk_writing,
            $row->gk_speaking,
            $row->midterm,
        ] : [null, null, null, null, null];
        $finalSeries = $row ? [
            $row->ck_listening,
            $row->ck_reading,
            $row->ck_writing,
            $row->ck_speaking,
            $row->final,
        ] : [null, null, null, null, null];
        $targetSeries = [
            $courseTargets['skills']['listening']['target'] ?? null,
            $courseTargets['skills']['reading']['target'] ?? null,
            $courseTargets['skills']['writing']['target'] ?? null,
            $courseTargets['skills']['speaking']['target'] ?? null,
            $courseTargets['overall'],
        ];

        $chartData = [
            'skills' => [
                'labels' => $skillLabels,
                'midterm' => $midtermSeries,
                'final' => $finalSeries,
                'target' => $targetSeries,
            ],
            'discipline' => [
                'absent' => $row?->total_absent ?? 0,
                'absentLimit' => $absentLimit,
                'missing' => $row?->total_missing ?? 0,
                'missingLimit' => $missingLimit,
            ],
        ];

        return [
            'class' => $class,
            'row' => $row,
            'courseTargets' => $courseTargets,
            'absentLimit' => $absentLimit,
            'missingLimit' => $missingLimit,
            'chartData' => $chartData,
        ];
    }

    private function skillAverages(Collection $rows, string $prefix, string $overallKey): array
    {
        $result = [];
        foreach (CourseTargetService::SKILLS as $skill) {
            $values = $rows->pluck("{$prefix}{$skill}")->filter(fn ($v) => $v !== null);
            $result[$skill] = $values->isNotEmpty() ? round((float) $values->avg(), 2) : null;
        }

        $overallValues = $rows->pluck($overallKey)->filter(fn ($v) => $v !== null);
        $result['overall'] = $overallValues->isNotEmpty() ? round((float) $overallValues->avg(), 2) : null;

        return $result;
    }
}
