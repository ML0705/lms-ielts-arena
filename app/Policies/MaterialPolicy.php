<?php

namespace App\Policies;

use App\Enums\ClassMemberStatus;
use App\Models\CourseClass;
use App\Models\Material;
use App\Models\User;
use Illuminate\Support\Facades\DB;

// [M3 - Người 3] Phân quyền tài liệu lớp học (2.1.9)
class MaterialPolicy
{
    public function download(User $user, Material $material): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $row = DB::table('class_user')
            ->where('course_class_id', $material->course_class_id)
            ->where('user_id', $user->id)
            ->first(['status']);

        if (! $row) {
            return false; // không phải thành viên của lớp
        }

        // Giáo viên, trợ lý: status là NULL, chỉ cần là thành viên của lớp và tài khoản không bị khóa
        if (! $user->isStudent()) {
            return $user->status !== User::STATUS_INACTIVE;
        }

        $status = $row->status ? ClassMemberStatus::tryFrom($row->status) : null;

        // Học viên bị khóa: chỉ tải được tài liệu của lớp đã kết thúc (Hoàn thành, Không hoàn thành)
        if ($user->status === User::STATUS_INACTIVE) {
            return (bool) $status?->isFinished();
        }

        return (bool) $status?->canView();
    }

    public function createForClass(User $user, CourseClass $class): bool
    {
        return $user->isTeacher()
            && $user->status !== User::STATUS_INACTIVE
            && $this->isAssignedToClass($user, $class->id);
    }

    /**
     * Bảng 19 HĐ7: Nút "Xóa" chỉ hiển thị/cho phép với tài liệu do chính giáo viên tải lên.
     */
    public function delete(User $user, Material $material): bool
    {
        return $user->isTeacher()
            && $user->status !== User::STATUS_INACTIVE
            && (int) $material->user_id === (int) $user->id
            && $this->isAssignedToClass($user, $material->course_class_id);
    }

    private function isAssignedToClass(User $user, int $classId): bool
    {
        return DB::table('class_user')
            ->where('course_class_id', $classId)
            ->where('user_id', $user->id)
            ->exists();
    }
}
