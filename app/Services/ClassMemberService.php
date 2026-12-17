<?php

namespace App\Services;

use App\Enums\ClassMemberStatus;
use App\Models\CourseClass;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * [M1 - Người 1] Quy trình 2.1.5: thêm / xóa thành viên lớp.
 *  - Mọi chỗ thêm thành viên (thêm lẻ, import Excel) gọi addMember(): học viên -> "Đang học", vai trò khác -> NULL.
 *  - Học viên đã có bản ghi trong lớp (kể cả Hủy) không được thêm lại vào chính lớp đó.
 *  - Cảnh báo mềm theo config/lms.php (vẫn cho thêm nếu Admin xác nhận).
 *  - Xóa khỏi lớp chỉ khi thành viên chưa phát sinh dữ liệu; học viên đã học thì Trợ lý dùng "Hủy" (2.1.16).
 */
class ClassMemberService
{
    /**
     * Lấy danh sách thành viên hiện tại của lớp, trạng thái nút xóa và trạng thái kết thúc lớp.
     *
     * @return array{
     *     members: Collection<int, User>,
     *     canRemoveMap: array<int, bool>,
     *     isClassEnded: bool
     * }
     */
    public function listMembers(CourseClass $class, string $search = ''): array
    {
        $members = $class->users()
            ->with('roleRelation')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('users.id', 'LIKE', "%{$search}%")
                        ->orWhere('users.name', 'LIKE', "%{$search}%")
                        ->orWhere('users.email', 'LIKE', "%{$search}%");
                });
            })
            ->orderBy('users.role_id')
            ->orderBy('users.name')
            ->get();

        $canRemoveMap = [];
        foreach ($members as $member) {
            $canRemoveMap[$member->id] = $this->canRemove($class, $member);
        }

        return [
            'members' => $members,
            'canRemoveMap' => $canRemoveMap,
            'isClassEnded' => $this->isClassEnded($class),
        ];
    }

    /**
     * Tìm tài khoản khả dụng để thêm vào lớp (không bị khóa, chưa có bản ghi trong lớp, không phải Admin).
     *
     * @return Collection<int, array{id: int, name: string, email: string, role: string, role_text: string}>
     */
    public function searchAvailableUsers(CourseClass $class, string $search, int $limit = 15): Collection
    {
        $keyword = trim($search);
        if ($keyword === '') {
            return collect();
        }

        $excludedUserIds = array_values(array_unique(array_merge(
            $class->users()->pluck('users.id')->all(),
            $this->conflictingStudentIds($class)
        )));

        return User::with('roleRelation')
            ->where('status', User::STATUS_ACTIVE)
            ->whereIn('role_id', [2, 3, 4])
            ->when(! empty($excludedUserIds), fn ($q) => $q->whereNotIn('id', $excludedUserIds))
            ->where(function ($query) use ($keyword) {
                $query->where('id', 'LIKE', "%{$keyword}%")
                    ->orWhere('name', 'LIKE', "%{$keyword}%")
                    ->orWhere('email', 'LIKE', "%{$keyword}%");
            })
            ->orderBy('role_id')
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'role_text' => $user->role_text,
            ]);
    }

    public function isClassEnded(CourseClass $class): bool
    {
        return $class->status === config('lms.class_status_ended');
    }

    public function addMember(CourseClass $class, User $user, bool $notify = true): void
    {
        $this->ensureCanAdd($class, $user);

        $class->users()->attach($user->id, [
            'status' => $user->isStudent() ? ClassMemberStatus::DangHoc->value : null,
        ]);

        if ($notify) {
            $this->sendMemberAddedNotification($class, $user);
        }
    }

    /**
     * Thêm nhiều thành viên trong một transaction; gửi thông báo và email sau khi lưu thành công.
     *
     * @param  array<int, User>  $users
     */
    public function addMembers(CourseClass $class, array $users, bool $notify = true): void
    {
        $uniqueUsers = collect($users)
            ->filter(fn ($u) => $u instanceof User)
            ->unique('id')
            ->values();

        if ($uniqueUsers->isEmpty()) {
            throw new DomainException('Vui lòng chọn ít nhất một tài khoản hợp lệ để thêm.');
        }

        DB::transaction(function () use ($class, $uniqueUsers) {
            foreach ($uniqueUsers as $user) {
                $this->ensureCanAdd($class, $user);

                $class->users()->attach($user->id, [
                    'status' => $user->isStudent() ? ClassMemberStatus::DangHoc->value : null,
                ]);
            }
        });

        if ($notify) {
            foreach ($uniqueUsers as $user) {
                $this->sendMemberAddedNotification($class, $user);
            }
        }
    }

    /** @param User[] $newMembers  @return string[] danh sách câu cảnh báo (rỗng = không cảnh báo) */
    public function softWarnings(CourseClass $class, array $newMembers): array
    {
        $cfg = config('lms.soft_warning');
        $uniqueNew = collect($newMembers)
            ->filter(fn ($u) => $u instanceof User)
            ->unique('id')
            ->values();

        $checks = [
            'student' => 'isStudent',
            'teacher' => 'isTeacher',
            'assistant' => 'isTA',
        ];

        $currentCount = fn (string $role) => $class->users()
            ->whereHas('roleRelation', fn ($q) => $q->where('name', $role))
            ->count();

        $addedCount = fn (string $role) => $uniqueNew
            ->filter(fn (User $u) => $u->{$checks[$role]}())
            ->count();

        $warnings = [];

        if ($addedCount('student') > 0) {
            $studentTotal = $currentCount('student') + $addedCount('student');
            if ($studentTotal >= $cfg['max_students']) {
                $warnings[] = "Số lượng học viên trong lớp sau khi thêm là {$studentTotal} (đạt ngưỡng từ {$cfg['max_students']}). Bạn chắc chắn vẫn muốn thêm?";
            }
        }

        if ($addedCount('teacher') > 0) {
            $teacherTotal = $currentCount('teacher') + $addedCount('teacher');
            if ($teacherTotal >= $cfg['max_teachers']) {
                $warnings[] = "Số lượng giáo viên trong lớp sau khi thêm là {$teacherTotal} (đạt ngưỡng từ {$cfg['max_teachers']}). Bạn chắc chắn vẫn muốn thêm?";
            }
        }

        if ($addedCount('assistant') > 0) {
            $assistantTotal = $currentCount('assistant') + $addedCount('assistant');
            if ($assistantTotal >= $cfg['max_assistants']) {
                $warnings[] = "Số lượng trợ lý lớp học trong lớp sau khi thêm là {$assistantTotal} (đạt ngưỡng từ {$cfg['max_assistants']}). Bạn chắc chắn vẫn muốn thêm?";
            }
        }

        foreach ($uniqueNew as $member) {
            if ($member->isTeacher() || $member->isTA()) {
                $parallelTotal = $this->parallelClasses($member, $class) + 1;
                if ($parallelTotal >= $cfg['max_parallel_classes']) {
                    $warnings[] = "{$member->name} đang phụ trách {$parallelTotal} lớp cùng thời gian (đạt ngưỡng từ {$cfg['max_parallel_classes']}). Bạn chắc chắn vẫn muốn thêm?";
                }
            }
        }

        return $warnings;
    }

    public function canRemove(CourseClass $class, User $user): bool
    {
        if (! Schema::hasTable('lesson_sessions')) {
            return true;
        }

        $sessionIds = DB::table('lesson_sessions')
            ->where('course_class_id', $class->id)
            ->pluck('id');

        if ($sessionIds->isEmpty()) {
            return true;
        }

        $hasAttendance = Schema::hasTable('attendances')
            && DB::table('attendances')
                ->where('user_id', $user->id)
                ->whereIn('lesson_session_id', $sessionIds)
                ->whereNotNull('status')
                ->exists();

        $hasLeave = Schema::hasTable('leave_requests')
            && DB::table('leave_requests')
                ->where('user_id', $user->id)
                ->whereIn('lesson_session_id', $sessionIds)
                ->exists();

        $hasSubmission = Schema::hasTable('submissions')
            && Schema::hasTable('assignment_distributions')
            && DB::table('submissions')
                ->join('assignment_distributions', 'assignment_distributions.id', '=', 'submissions.assignment_distribution_id')
                ->where('submissions.user_id', $user->id)
                ->whereIn('assignment_distributions.lesson_session_id', $sessionIds)
                ->exists();

        return ! $hasAttendance && ! $hasLeave && ! $hasSubmission;
    }

    public function remove(CourseClass $class, User $user): void
    {
        if ($this->isClassEnded($class)) {
            throw new DomainException('Lớp học đã kết thúc, không thể xóa thành viên.');
        }

        if (! $class->users()->where('users.id', $user->id)->exists()) {
            throw new DomainException('Thành viên không tồn tại trong lớp học.');
        }

        if (! $this->canRemove($class, $user)) {
            throw new DomainException('Thành viên đã có dữ liệu học tập, vui lòng để Trợ lý lớp học Hủy.');
        }

        $class->users()->detach($user->id);
    }

    public function addBlockingReason(CourseClass $class, User $user): ?string
    {
        if ($this->isClassEnded($class)) {
            return 'Lớp học đã kết thúc, không thể thêm thành viên.';
        }

        if ($class->is_hidden) {
            return 'Lớp học đang bị ẩn, vui lòng bỏ ẩn lớp trước khi thêm thành viên.';
        }

        if ($class->users()->where('users.id', $user->id)->exists()) {
            return "Tài khoản {$user->name} đã có trong lớp học.";
        }

        if (! $user->isActive()) {
            return "Tài khoản {$user->name} đã bị khóa.";
        }

        $conflictClasses = $this->overlappingActiveClassNames($user, $class);
        if (! empty($conflictClasses)) {
            $classList = implode(', ', $conflictClasses);

            return "Học viên {$user->name} đang tham gia lớp {$classList} trong cùng khoảng thời gian, không thể thêm vào lớp này.";
        }

        return null;
    }

    /**
     * Danh sách tên các lớp đang hoạt động mà học viên đang tham gia (Đang học / Tiếp tục học / Bảo lưu)
     * bị trùng khoảng thời gian với lớp đích.
     *
     * @return array<int, string>
     */
    public function overlappingActiveClassNames(User $user, CourseClass $class): array
    {
        if (! $user->isStudent()) {
            return [];
        }

        return $this->overlappingStudentMembershipQuery($class)
            ->where('class_user.user_id', $user->id)
            ->orderBy('course_classes.class_name')
            ->pluck('course_classes.class_name')
            ->all();
    }

    /**
     * @return array<int, int>
     */
    private function conflictingStudentIds(CourseClass $class): array
    {
        return $this->overlappingStudentMembershipQuery($class)
            ->join('users', 'users.id', '=', 'class_user.user_id')
            ->where('users.role_id', 4)
            ->distinct()
            ->pluck('class_user.user_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function overlappingStudentMembershipQuery(CourseClass $class)
    {
        $blockingStatuses = array_map(
            fn (ClassMemberStatus $status) => $status->value,
            array_filter(ClassMemberStatus::cases(), fn (ClassMemberStatus $status) => $status->blocksAccountLock())
        );

        $query = DB::table('class_user')
            ->join('course_classes', 'course_classes.id', '=', 'class_user.course_class_id')
            ->where('course_classes.id', '!=', $class->id)
            ->where('course_classes.status', '!=', config('lms.class_status_ended'))
            ->where(function ($q) use ($blockingStatuses) {
                $q->whereIn('class_user.status', $blockingStatuses)
                    ->orWhereNull('class_user.status');
            });

        if ($class->start_date && $class->end_date) {
            $start = $class->start_date->format('Y-m-d');
            $end = $class->end_date->format('Y-m-d');

            $query->where(function ($q) use ($start, $end) {
                $q->whereNull('course_classes.start_date')
                    ->orWhereNull('course_classes.end_date')
                    ->orWhere(function ($overlap) use ($start, $end) {
                        $overlap->where('course_classes.start_date', '<=', $end)
                            ->where('course_classes.end_date', '>=', $start);
                    });
            });
        }

        return $query;
    }

    private function ensureCanAdd(CourseClass $class, User $user): void
    {
        if ($reason = $this->addBlockingReason($class, $user)) {
            throw new DomainException($reason);
        }
    }

    private function sendMemberAddedNotification(CourseClass $class, User $user): void
    {
        if (! Schema::hasTable('notifications') || ! Schema::hasTable('notification_recipients')) {
            return;
        }

        app(NotificationService::class)->send(
            'Bạn đã được thêm vào lớp học',
            "Bạn đã được thêm vào lớp {$class->class_name}.",
            $user,
            Auth::id(),
            'class_member_added',
            true
        );
    }

    private function parallelClasses(User $user, CourseClass $class): int
    {
        if (! $class->start_date || ! $class->end_date) {
            return 0;
        }

        return DB::table('class_user')
            ->join('course_classes', 'course_classes.id', '=', 'class_user.course_class_id')
            ->where('class_user.user_id', $user->id)
            ->where('course_classes.id', '!=', $class->id)
            ->where('course_classes.status', '!=', config('lms.class_status_ended'))
            ->where('course_classes.start_date', '<=', $class->end_date->format('Y-m-d'))
            ->where('course_classes.end_date', '>=', $class->start_date->format('Y-m-d'))
            ->count();
    }
}
