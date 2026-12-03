<?php

namespace App\Policies;

use App\Enums\ClassMemberStatus;
use App\Models\Material;
use App\Models\User;
use Illuminate\Support\Facades\DB;

// [M3 - Người 3] Chỉ thành viên được phép của lớp mới tải tài liệu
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

        // Giáo viên, trợ lý: status là NULL, chỉ cần là thành viên của lớp
        if (! $user->isStudent()) {
            return true;
        }

        $status = $row->status ? ClassMemberStatus::tryFrom($row->status) : null;

        // Học viên bị khóa: chỉ tải được tài liệu của lớp đã kết thúc (Hoàn thành, Không hoàn thành)
        if ($user->status === User::STATUS_INACTIVE) {
            return (bool) $status?->isFinished();
        }

        return (bool) $status?->canView();
    }
}
