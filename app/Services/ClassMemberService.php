<?php

namespace App\Services;

use App\Enums\ClassMemberStatus;
use App\Models\CourseClass;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * [M1 - Người 1] Quy trình 2.1.5: thêm / xóa thành viên lớp.
 *  - Mọi chỗ thêm thành viên (thêm lẻ, import Excel) gọi addMember(): học viên -> "Đang học", vai trò khác -> NULL.
 *  - Học viên đã có bản ghi trong lớp (kể cả Hủy) không được thêm lại vào chính lớp đó.
 *  - Cảnh báo mềm theo config/lms.php (vẫn cho thêm nếu Admin xác nhận).
 *  - Xóa khỏi lớp chỉ khi thành viên chưa phát sinh dữ liệu; học viên đã học thì Trợ lý dùng "Hủy" (2.1.16).
 */
class ClassMemberService
{
    public function addMember(CourseClass $class, User $user): void
    {
        if ($class->users()->where('users.id', $user->id)->exists()) {
            throw new DomainException('Tài khoản đã có trong lớp học.');
        }
        if (! $user->isActive()) {
            throw new DomainException('Tài khoản đã bị khóa.');
        }
        $class->users()->attach($user->id, [
            'status' => $user->isStudent() ? ClassMemberStatus::DangHoc->value : null,
        ]);
    }

    /** @param User[] $newMembers  @return string[] danh sách câu cảnh báo (rỗng = không cảnh báo) */
    public function softWarnings(CourseClass $class, array $newMembers): array
    {
        $cfg = config('lms.soft_warning');
        // Tên vai trò trong bảng roles: student / teacher / assistant (xem CheckRole)
        $checks = ['student' => 'isStudent', 'teacher' => 'isTeacher', 'assistant' => 'isTA'];
        $count = fn (string $role) => $class->users()->whereHas('roleRelation', fn ($q) => $q->where('name', $role))->count()
            + count(array_filter($newMembers, fn (User $u) => $u->{$checks[$role]}()));

        $warnings = [];
        if ($count('student') >= $cfg['max_students']) {
            $warnings[] = "Lớp có từ {$cfg['max_students']} học viên.";
        }
        if ($count('teacher') >= $cfg['max_teachers']) {
            $warnings[] = "Lớp có từ {$cfg['max_teachers']} giáo viên.";
        }
        if ($count('assistant') >= $cfg['max_assistants']) {
            $warnings[] = "Lớp có từ {$cfg['max_assistants']} trợ lý.";
        }
        foreach ($newMembers as $member) {
            if (! $member->isStudent() && $this->parallelClasses($member, $class) + 1 >= $cfg['max_parallel_classes']) {
                $warnings[] = "{$member->name} đang phụ trách từ {$cfg['max_parallel_classes']} lớp cùng thời gian.";
            }
        }

        return $warnings;
    }

    public function canRemove(CourseClass $class, User $user): bool
    {
        $sessionIds = DB::table('lesson_sessions')->where('course_class_id', $class->id)->pluck('id');
        $hasAttendance = DB::table('attendances')->where('user_id', $user->id)
            ->whereIn('lesson_session_id', $sessionIds)->whereNotNull('status')->exists();
        $hasLeave = DB::table('leave_requests')->where('user_id', $user->id)
            ->whereIn('lesson_session_id', $sessionIds)->exists();
        $hasSubmission = DB::table('submissions')
            ->join('assignment_distributions', 'assignment_distributions.id', '=', 'submissions.assignment_distribution_id')
            ->where('submissions.user_id', $user->id)
            ->whereIn('assignment_distributions.lesson_session_id', $sessionIds)->exists();

        return ! $hasAttendance && ! $hasLeave && ! $hasSubmission;
    }

    public function remove(CourseClass $class, User $user): void
    {
        if (! $this->canRemove($class, $user)) {
            throw new DomainException('Thành viên đã có dữ liệu học tập, vui lòng để Trợ lý lớp học Hủy.');
        }
        $class->users()->detach($user->id);
    }

    private function parallelClasses(User $user, CourseClass $class): int
    {
        return DB::table('class_user')
            ->join('course_classes', 'course_classes.id', '=', 'class_user.course_class_id')
            ->where('class_user.user_id', $user->id)
            ->where('course_classes.status', '!=', config('lms.class_status_ended'))
            ->where('course_classes.start_date', '<=', $class->end_date)
            ->where('course_classes.end_date', '>=', $class->start_date)
            ->count();
    }
}
