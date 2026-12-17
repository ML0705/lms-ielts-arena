<?php

namespace App\Services;

use App\Enums\ClassMemberStatus;
use App\Models\CourseClass;
use App\Models\LearningResult;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * [M2 - Người 2] Quy trình 2.1.17: Trợ lý lớp học nhập điểm giữa khóa / cuối khóa.
 * Thi giữa kỳ, cuối khóa làm NGOÀI hệ thống (giáo viên "Tải đề" để in) nên chỉ có một đường ghi điểm là Trợ lý nhập.
 * Bắt buộc nhập đủ điểm cả 4 kỹ năng; Overall tính từ 4 kỹ năng; lần lưu sau ghi đè lần trước.
 */
class LearningResultService
{
    public const MIDTERM = 'midterm';
    public const FINAL = 'final';
    private const SKILLS = ['listening', 'reading', 'writing', 'speaking'];

    public function getScoreboard(CourseClass $class): array
    {
        return [
            'students' => $class->students()->orderBy('users.id')->get(),
            'results' => LearningResult::where('course_class_id', $class->id)->get()->keyBy('user_id'),
        ];
    }

    /** @param array $skills ['listening' =>, 'reading' =>, 'writing' =>, 'speaking' =>] (bắt buộc đủ 4 kỹ năng) */
    public function recordScores(CourseClass $class, User $student, string $type, array $skills): LearningResult
    {
        if ($class->status === config('lms.class_status_ended')) {
            throw new DomainException('Lớp học đã kết thúc, không thể chỉnh sửa điểm.');
        }

        $status = DB::table('class_user')->where('course_class_id', $class->id)
            ->where('user_id', $student->id)->value('status');
        if (! ClassMemberStatus::tryFrom((string) $status)?->canAttend()) {
            throw new DomainException('Chỉ ghi nhận điểm cho học viên đang học.');
        }

        $values = array_map(
            fn ($s) => isset($skills[$s]) && $skills[$s] !== '' ? (float) $skills[$s] : null,
            self::SKILLS
        );
        if (in_array(null, $values, true)) {
            throw new DomainException('Vui lòng nhập đủ điểm cả 4 kỹ năng.');
        }
        $overall = IeltsScoreService::calculateOverall($values);

        $result = LearningResult::firstOrNew(['user_id' => $student->id, 'course_class_id' => $class->id]);
        if ($result->approval_status === 'Đã duyệt') {
            throw new DomainException('Kết quả đã được phê duyệt, không thể chỉnh sửa điểm.');
        }

        $prefix = $type === self::MIDTERM ? 'gk' : 'ck';
        $data = array_combine(array_map(fn ($s) => "{$prefix}_{$s}", self::SKILLS), $values);
        $data[$type === self::MIDTERM ? 'midterm_grade' : 'final_grade'] = $overall;
        $result->approval_status ??= 'Chờ';
        $result->forceFill($data)->save();

        return $result;
    }
}
