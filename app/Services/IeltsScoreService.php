<?php

namespace App\Services;

class IeltsScoreService
{
    /**
     * Tự động làm tròn điểm số theo quy tắc IELTS (.25 và .75)
     */
    public static function roundIelts(float $score): float
    {
        $floor = floor($score);
        $remainder = $score - $floor;

        if ($remainder < 0.25) {
            return $floor; // Ví dụ: 6.20 -> 6.0
        } elseif ($remainder >= 0.25 && $remainder < 0.75) {
            return $floor + 0.5; // Ví dụ: 6.30 hoặc 6.70 -> 6.5
        } else {
            return $floor + 1.0; // Ví dụ: 6.80 -> 7.0
        }
    }

    /**
     * Tính điểm Band tự động cho Reading / Listening dựa trên tỷ lệ câu đúng
     */
    public static function calculateSkillBand(int $correctCount, int $totalQuestions): ?float
    {
        if ($totalQuestions === 0) {
            return null;
        }

        // Tính điểm thô trên thang 9
        $rawBand = ($correctCount / $totalQuestions) * 9;

        // Trả về điểm đã làm tròn
        return self::roundIelts($rawBand);
    }

    /**
     * Tính điểm Band tự động theo tổng điểm các câu đúng / tổng điểm tối đa của kỹ năng (2.1.12)
     */
    public static function calculateSkillBandByPoints(float $earnedPoints, float $totalPoints): ?float
    {
        if ($totalPoints <= 0) {
            return null;
        }

        return self::roundIelts(($earnedPoints / $totalPoints) * 9);
    }

    /**
     * Tính điểm Overall trung bình cộng của 4 kỹ năng
     */
    public static function calculateOverall(array $scores): ?float
    {
        $validScores = array_values(array_filter($scores, fn ($score) => $score !== null));

        if (count($validScores) === 0) {
            return null;
        }

        $average = array_sum($validScores) / count($validScores);
        
        return self::roundIelts($average);
    }
}
