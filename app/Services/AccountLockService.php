<?php

namespace App\Services;

use App\Enums\ClassMemberStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * [M1 - Người 1] Quy trình 2.1.2: ràng buộc khi Admin khóa / xóa tài khoản.
 * KHÓA:
 *  - Admin: nút Khóa không hiển thị (theo tài liệu Word).
 *  - Học viên: chặn khi còn lớp Đang học, Bảo lưu, Tiếp tục học.
 *  - Giáo viên, Trợ lý: chặn khi còn lớp chưa "Đã kết thúc".
 *  - Mở khóa: không kiểm tra.
 * XÓA (không dùng ràng buộc của khóa, chỉ các điều kiện của Word):
 *  - Không phải Admin; học viên chưa từng được xếp lớp và chưa làm bài; giáo viên/trợ lý chưa từng được phân công lớp.
 */
class AccountLockService
{
    public function canShowLockButton(User $user): bool
    {
        return ! $user->isAdmin() && $user->isActive();
    }

    /** Tên các lớp còn ràng buộc; mảng rỗng nghĩa là được khóa */
    public function blockingClassNames(User $user): array
    {
        $query = DB::table('class_user')
            ->join('course_classes', 'course_classes.id', '=', 'class_user.course_class_id')
            ->where('class_user.user_id', $user->id);

        if ($user->isStudent()) {
            $blocking = array_map(
                fn (ClassMemberStatus $s) => $s->value,
                array_filter(ClassMemberStatus::cases(), fn (ClassMemberStatus $s) => $s->blocksAccountLock())
            );
            $query->whereIn('class_user.status', $blocking);
        } else {
            $query->where('course_classes.status', '!=', config('lms.class_status_ended'));
        }

        return $query->distinct()->orderBy('course_classes.class_name')->pluck('course_classes.class_name')->all();
    }

    public function blockedMessage(array $classNames, ?User $user = null): string
    {
        $list = implode(', ', array_map(fn ($name) => "[{$name}]", $classNames));

        if ($user?->isStudent()) {
            return "Không thể khóa tài khoản này do học viên đang có trạng thái Đang học/Bảo lưu/Tiếp tục học tại các lớp: {$list}. "
                .'Vui lòng cập nhật trạng thái học viên trong lớp trước khi thực hiện.';
        }

        return "Không thể khóa tài khoản này do đang phụ trách các lớp học: {$list}. "
            .'Vui lòng chuyển lớp hoặc xóa thành viên khỏi lớp trước khi thực hiện.';
    }

    public function canDelete(User $user): bool
    {
        if ($user->isAdmin()) {
            return false;
        }
        $hasClass = DB::table('class_user')->where('user_id', $user->id)->exists();
        if ($user->isStudent()) {
            return ! $hasClass && ! DB::table('submissions')->where('user_id', $user->id)->exists();
        }

        return ! $hasClass;
    }

    /**
     * Trả về trạng thái hiển thị nút và thông báo chặn khóa (nếu có) cho từng tài khoản ở danh sách.
     *
     * @param  iterable<int, User>  $accounts
     * @return array<int, array{canShowLock: bool, canShowUnlock: bool, canDelete: bool, lockBlockedMessage: ?string}>
     */
    public function actionStates(iterable $accounts, int $currentUserId): array
    {
        $states = [];

        foreach ($accounts as $account) {
            $isSelf = (int) $account->id === $currentUserId;
            $canShowLock = ! $isSelf && $this->canShowLockButton($account);
            $lockBlockedMessage = null;

            if ($canShowLock) {
                $blocking = $this->blockingClassNames($account);
                if (! empty($blocking)) {
                    $lockBlockedMessage = $this->blockedMessage($blocking, $account);
                }
            }

            $states[$account->id] = [
                'canShowLock' => $canShowLock,
                'canShowUnlock' => ! $isSelf && ! $account->isAdmin() && ! $account->isActive(),
                'canDelete' => ! $isSelf && $this->canDelete($account),
                'lockBlockedMessage' => $lockBlockedMessage,
            ];
        }

        return $states;
    }
}
