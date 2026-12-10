<?php

namespace App\Services;

use App\Enums\ClassMemberStatus;
use App\Models\AssignmentDistribution;
use App\Models\AssignmentExtension;
use App\Models\CourseClass;
use App\Models\LeaveRequest;
use App\Models\Notification;
use App\Models\NotificationRecipient;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Phân giải đường dẫn điều hướng từ thông báo dựa trên loại thông báo, metadata
 * và quyền truy cập hiện tại của người nhận.
 * Trả về null nếu thông báo không cần liên kết (vd: Bảo lưu / Hủy khỏi lớp)
 * hoặc người dùng không còn quyền truy cập tài nguyên đích.
 */
class NotificationLinkService
{
    /**
     * @param  Collection<int, NotificationRecipient>  $recipients
     * @return array<int, array{url: string, label: string}|null>  keyed by NotificationRecipient::$id
     */
    public function resolveMany(Collection $recipients, User $user): array
    {
        $notifications = $recipients->pluck('notification')->filter()->values();
        $context = $this->buildContext($notifications, $user);

        $links = [];
        foreach ($recipients as $recipient) {
            $notification = $recipient->notification;
            $links[$recipient->id] = $notification
                ? $this->resolveWithContext($notification, $user, $context)
                : null;
        }

        return $links;
    }

    /**
     * @return array{url: string, label: string}|null
     */
    public function resolve(?Notification $notification, User $user): ?array
    {
        if (! $notification) {
            return null;
        }

        $context = $this->buildContext(collect([$notification]), $user);

        return $this->resolveWithContext($notification, $user, $context);
    }

    /**
     * @param  Collection<int, Notification>  $notifications
     * @return array{
     *     classes: array<int, bool>,
     *     memberships: array<int, ?string>,
     *     distributions: Collection<int, AssignmentDistribution>,
     *     submissions: Collection<int, Submission>,
     *     extensions: Collection<int, AssignmentExtension>,
     *     legacyExtensions: array<int, AssignmentExtension>,
     *     legacyClasses: array<int, int>,
     * }
     */
    private function buildContext(Collection $notifications, User $user): array
    {
        $distributionIds = [];
        $submissionIds = [];
        $extensionIds = [];
        $leaveRequestIds = [];
        $classIds = [];
        $needsLegacyExtensions = false;
        $needsLegacyClassLookup = false;

        foreach ($notifications as $notification) {
            $meta = is_array($notification->meta) ? $notification->meta : [];
            $type = (string) ($notification->type ?? '');

            if (! empty($meta['no_link'])) {
                continue;
            }

            if (! empty($meta['class_id'])) {
                $classIds[] = (int) $meta['class_id'];
            }
            if (! empty($meta['distribution_id'])) {
                $distributionIds[] = (int) $meta['distribution_id'];
            }
            if (! empty($meta['extension_id'])) {
                $extensionIds[] = (int) $meta['extension_id'];
            }
            if (! empty($meta['leave_request_id'])) {
                $leaveRequestIds[] = (int) $meta['leave_request_id'];
            }
            if (str_starts_with($type, 'leave_request_rejected:')) {
                $parsedLeaveId = (int) Str::after($type, 'leave_request_rejected:');
                if ($parsedLeaveId > 0) {
                    $leaveRequestIds[] = $parsedLeaveId;
                }
            }
            if (str_starts_with($type, 'assignment_opened:')) {
                $parsed = (int) Str::after($type, 'assignment_opened:');
                if ($parsed > 0) {
                    $distributionIds[] = $parsed;
                }
            }
            if (! empty($meta['submission_id'])) {
                $submissionIds[] = (int) $meta['submission_id'];
            }

            if ($type === 'extension' && (empty($meta['class_id']) || ($user->isStudent() && empty($meta['distribution_id'])))) {
                $needsLegacyExtensions = true;
            }
            if (empty($meta['class_id']) && $this->typeUsesClassLookup($type)) {
                $needsLegacyClassLookup = true;
            }
        }

        $legacyExtensions = [];
        if ($needsLegacyExtensions) {
            $legacyExtensions = $this->matchLegacyExtensions($notifications, $user);
            foreach ($legacyExtensions as $ext) {
                $extensionIds[] = (int) $ext->id;
                $distributionIds[] = (int) $ext->assignment_distribution_id;
                if ($ext->distribution?->lessonSession?->course_class_id) {
                    $classIds[] = (int) $ext->distribution->lessonSession->course_class_id;
                }
            }
        }

        $legacyClasses = [];
        if ($needsLegacyClassLookup) {
            $legacyClasses = $this->matchLegacyClasses($notifications, $user);
            foreach ($legacyClasses as $matchedClassId) {
                $classIds[] = (int) $matchedClassId;
            }
        }

        $distributionIds = array_values(array_unique(array_filter($distributionIds)));
        $submissionIds = array_values(array_unique(array_filter($submissionIds)));
        $extensionIds = array_values(array_unique(array_filter($extensionIds)));
        $leaveRequestIds = array_values(array_unique(array_filter($leaveRequestIds)));

        $distributions = $distributionIds !== []
            ? AssignmentDistribution::with('lessonSession')
                ->whereIn('id', $distributionIds)
                ->get()
                ->keyBy('id')
            : collect();

        $submissions = $submissionIds !== []
            ? Submission::with('assignmentDistribution.lessonSession')
                ->whereIn('id', $submissionIds)
                ->get()
                ->keyBy('id')
            : collect();

        $extensions = $extensionIds !== []
            ? AssignmentExtension::whereIn('id', $extensionIds)
                ->get(['id', 'status'])
                ->keyBy('id')
            : collect();

        $leaveRequests = ($leaveRequestIds !== [] && DB::getSchemaBuilder()->hasTable('leave_requests'))
            ? LeaveRequest::whereIn('id', $leaveRequestIds)
                ->get(['id', 'status'])
                ->keyBy('id')
            : collect();

        foreach ($distributions as $dist) {
            if ($dist->lessonSession?->course_class_id) {
                $classIds[] = (int) $dist->lessonSession->course_class_id;
            }
        }

        foreach ($submissions as $sub) {
            if ($sub->assignmentDistribution?->lessonSession?->course_class_id) {
                $classIds[] = (int) $sub->assignmentDistribution->lessonSession->course_class_id;
            }
        }

        $classIds = array_values(array_unique(array_filter($classIds)));

        $existingClasses = $classIds !== []
            ? CourseClass::whereIn('id', $classIds)->pluck('id')->mapWithKeys(fn ($id) => [(int) $id => true])->all()
            : [];

        $memberships = [];
        if ($classIds !== []) {
            $rows = DB::table('class_user')
                ->where('user_id', $user->id)
                ->whereIn('course_class_id', $classIds)
                ->get(['course_class_id', 'status']);

            foreach ($rows as $row) {
                $memberships[(int) $row->course_class_id] = $row->status;
            }
        }

        return [
            'classes' => $existingClasses,
            'memberships' => $memberships,
            'distributions' => $distributions,
            'submissions' => $submissions,
            'extensions' => $extensions,
            'leaveRequests' => $leaveRequests,
            'legacyExtensions' => $legacyExtensions,
            'legacyClasses' => $legacyClasses,
        ];
    }

    /**
     * @return array{url: string, label: string}|null
     */
    private function resolveWithContext(Notification $notification, User $user, array $context): ?array
    {
        $meta = is_array($notification->meta) ? $notification->meta : [];
        if (! empty($meta['no_link'])) {
            return null;
        }

        $type = (string) ($notification->type ?? '');
        $classId = ! empty($meta['class_id']) ? (int) $meta['class_id'] : ($context['legacyClasses'][$notification->id] ?? null);
        $distributionId = ! empty($meta['distribution_id']) ? (int) $meta['distribution_id'] : null;
        $extensionId = ! empty($meta['extension_id']) ? (int) $meta['extension_id'] : null;
        $submissionId = ! empty($meta['submission_id']) ? (int) $meta['submission_id'] : null;

        if ($type === 'extension' && isset($context['legacyExtensions'][$notification->id])) {
            $legacyExt = $context['legacyExtensions'][$notification->id];
            $extensionId ??= (int) $legacyExt->id;
            $distributionId ??= (int) $legacyExt->assignment_distribution_id;
            $classId ??= (int) $legacyExt->distribution?->lessonSession?->course_class_id ?: null;
        }

        if (! $distributionId && str_starts_with($type, 'assignment_opened:')) {
            $parsed = (int) Str::after($type, 'assignment_opened:');
            $distributionId = $parsed > 0 ? $parsed : null;
        }

        if (! $classId && $distributionId && $context['distributions']->has($distributionId)) {
            $classId = (int) $context['distributions']->get($distributionId)->lessonSession?->course_class_id ?: null;
        }

        if ($submissionId && $context['submissions']->has($submissionId)) {
            $sub = $context['submissions']->get($submissionId);
            $distributionId ??= (int) $sub->assignment_distribution_id ?: null;
            $classId ??= (int) $sub->assignmentDistribution?->lessonSession?->course_class_id ?: null;
        }

        // Bảo lưu / Hủy khỏi lớp -> không link; chỉ link khi Test lại đạt (target = student_class)
        if ($type === 'reservation') {
            if (($meta['target'] ?? null) === 'student_class' && $classId && $user->isStudent()) {
                return $this->studentClassLink($classId, $user, $context, 'Vào lớp học');
            }

            return null;
        }

        // Giao bài mới -> chi tiết bài tập học viên
        if ($type === 'assignment_opened' || str_starts_with($type, 'assignment_opened:')) {
            if ($user->isStudent() && $classId && $distributionId && $context['distributions']->has($distributionId)) {
                return $this->studentAssignmentDetailLink($classId, $distributionId, $user, $context, 'Xem bài tập');
            }

            return null;
        }

        // Gia hạn nộp bài (2.1.18)
        if ($type === 'extension') {
            $target = $meta['target'] ?? null;
            if (($target === 'teacher_extensions' || ($target === null && $user->isTeacher())) && $user->isTeacher() && $classId) {
                if ($this->canStaffAccessClass($classId, $context) && Route::has('teacher.classes.extensions.index')) {
                    $params = ['class' => $classId];
                    if ($extensionId && $context['extensions']->has($extensionId)) {
                        $params['tab'] = $context['extensions']->get($extensionId)->status;
                    }

                    return [
                        'url' => route('teacher.classes.extensions.index', $params),
                        'label' => 'Xem yêu cầu gia hạn',
                    ];
                }

                return null;
            }

            if (($target === 'student_assignment' || ($target === null && $user->isStudent())) && $user->isStudent() && $classId && $distributionId && $context['distributions']->has($distributionId)) {
                return $this->studentAssignmentDetailLink($classId, $distributionId, $user, $context, 'Xem chi tiết bài tập');
            }

            return null;
        }

        // Điểm số bài tập
        if ($type === 'grade_updated') {
            if ($user->isStudent() && $classId && $distributionId && $context['distributions']->has($distributionId)) {
                return $this->studentAssignmentDetailLink($classId, $distributionId, $user, $context, 'Xem kết quả');
            }

            return null;
        }

        // Phản hồi bài tập
        if ($type === 'feedback_student_question') {
            if ($user->isTeacher() && $classId && $submissionId && $context['submissions']->has($submissionId)) {
                if ($this->canStaffAccessClass($classId, $context) && Route::has('teacher.submissions.feedback')) {
                    return [
                        'url' => route('teacher.submissions.feedback', [$classId, $submissionId]),
                        'label' => 'Xem phản hồi',
                    ];
                }
            }

            return null;
        }

        if ($type === 'feedback_teacher_reply') {
            if ($user->isStudent() && $classId && $distributionId && $submissionId && $context['submissions']->has($submissionId)) {
                $submission = $context['submissions']->get($submissionId);
                if ((int) $submission->user_id === (int) $user->id
                    && $this->canStudentViewClass($classId, $user, $context)
                    && Route::has('student.classes.assignments.submissions.feedback')) {
                    return [
                        'url' => route('student.classes.assignments.submissions.feedback', [$classId, $distributionId, $submissionId]),
                        'label' => 'Xem phản hồi',
                    ];
                }
            }

            return null;
        }

        // Đơn xin nghỉ học
        $leaveRequestId = ! empty($meta['leave_request_id']) ? (int) $meta['leave_request_id'] : null;
        if (! $leaveRequestId && str_starts_with($type, 'leave_request_rejected:')) {
            $parsedLeaveId = (int) Str::after($type, 'leave_request_rejected:');
            $leaveRequestId = $parsedLeaveId > 0 ? $parsedLeaveId : null;
        }
        $leaveTab = $this->resolveLeaveRequestTab($notification, $leaveRequestId, $context);

        if ($type === 'leave_request_submitted') {
            if ($user->isTA() && $classId && $this->canStaffAccessClass($classId, $context) && Route::has('ta.classes.leave_requests')) {
                $params = ['class' => $classId];
                if ($leaveTab && in_array($leaveTab, ['pending', 'approved', 'rejected'], true)) {
                    $params['tab'] = $leaveTab;
                }

                return [
                    'url' => route('ta.classes.leave_requests', $params),
                    'label' => 'Xem đơn xin nghỉ',
                ];
            }

            return null;
        }

        if ($type === 'leave_request_updated'
            || $type === 'leave_request_reverted'
            || str_starts_with($type, 'leave_request_rejected:')) {
            if ($user->isStudent() && Route::has('student.leave_requests.index')) {
                $params = $leaveTab ? ['tab' => $leaveTab] : [];

                return [
                    'url' => route('student.leave_requests.index', $params),
                    'label' => 'Xem đơn xin nghỉ',
                ];
            }

            return null;
        }

        // Cảnh báo chuyên cần / thiếu bài
        if (str_starts_with($type, 'attendance_warning')) {
            if ($user->isStudent() && $classId) {
                return $this->studentSummaryLink($classId, $user, $context, 'Xem chuyên cần');
            }

            return null;
        }

        if (str_starts_with($type, 'missing_assignment_warning')) {
            if ($user->isStudent() && $classId) {
                return $this->studentClassLink($classId, $user, $context, 'Xem danh sách bài tập');
            }

            return null;
        }

        // Tổng kết khóa học
        if ($type === 'summary' || $type === 'summary_approved') {
            if (! $classId) {
                return null;
            }
            if ($user->isStudent()) {
                return $this->studentSummaryLink($classId, $user, $context, 'Xem tổng kết');
            }
            if ($user->isTeacher() && $this->canStaffAccessClass($classId, $context) && Route::has('teacher.classroom.summary')) {
                return [
                    'url' => route('teacher.classroom.summary', $classId),
                    'label' => 'Xem tổng kết lớp',
                ];
            }
            if ($user->isTA() && $this->canStaffAccessClass($classId, $context) && Route::has('ta.classes.summary')) {
                return [
                    'url' => route('ta.classes.summary', $classId),
                    'label' => 'Xem tổng kết lớp',
                ];
            }

            return null;
        }

        // Thêm vào lớp học
        if ($type === 'class_member_added' && $classId) {
            if ($user->isStudent()) {
                return $this->studentClassLink($classId, $user, $context, 'Vào lớp học');
            }
            if ($user->isTeacher() && $this->canStaffAccessClass($classId, $context) && Route::has('teacher.classes.show')) {
                return [
                    'url' => route('teacher.classes.show', $classId),
                    'label' => 'Vào lớp học',
                ];
            }
            if ($user->isTA() && $this->canStaffAccessClass($classId, $context) && Route::has('ta.classes.attendance')) {
                return [
                    'url' => route('ta.classes.attendance', $classId),
                    'label' => 'Vào lớp học',
                ];
            }
            if ($user->isAdmin() && ! empty($context['classes'][$classId]) && Route::has('admin.classes.members')) {
                return [
                    'url' => route('admin.classes.members', $classId),
                    'label' => 'Xem thành viên lớp',
                ];
            }
        }

        return null;
    }

    /**
     * Khớp dự phòng cho thông báo gia hạn cũ chưa lưu cột meta.
     *
     * @param  Collection<int, Notification>  $notifications
     * @return array<int, AssignmentExtension>
     */
    private function matchLegacyExtensions(Collection $notifications, User $user): array
    {
        if (! DB::getSchemaBuilder()->hasTable('assignment_extensions')) {
            return [];
        }

        $query = AssignmentExtension::with(['distribution.assignment', 'distribution.lessonSession.courseClass']);
        if ($user->isStudent()) {
            $query->where('user_id', $user->id);
        } elseif ($user->isTeacher()) {
            $query->whereHas('distribution', fn ($q) => $q->where('user_id', $user->id));
        } else {
            return [];
        }

        $candidates = $query->orderByDesc('id')->get();
        if ($candidates->isEmpty()) {
            return [];
        }

        $matched = [];
        foreach ($notifications as $notification) {
            $meta = is_array($notification->meta) ? $notification->meta : [];
            if (($notification->type ?? '') !== 'extension' || ! empty($meta['no_link'])) {
                continue;
            }
            if (! empty($meta['class_id']) && (! $user->isStudent() || ! empty($meta['distribution_id']))) {
                continue;
            }

            $content = (string) ($notification->content ?? '');
            $title = (string) ($notification->title ?? '');
            $sentAt = $notification->sent_at ?? $notification->created_at;

            $filtered = $candidates->filter(function (AssignmentExtension $ext) use ($user, $title, $content) {
                $assignmentTitle = $ext->distribution?->assignment?->title;
                if ($assignmentTitle && ! str_contains($content, $assignmentTitle)) {
                    return false;
                }
                if ($user->isStudent()) {
                    if (str_contains($title, 'được duyệt') && $ext->status !== AssignmentExtension::APPROVED) {
                        return false;
                    }
                    if (str_contains($title, 'từ chối') && $ext->status !== AssignmentExtension::REJECTED) {
                        return false;
                    }
                }

                return true;
            });

            if ($filtered->isEmpty()) {
                continue;
            }

            $best = $filtered->sortBy(function (AssignmentExtension $ext) use ($user, $sentAt) {
                $moment = $user->isStudent() ? ($ext->processed_at ?? $ext->requested_at) : $ext->requested_at;
                if (! $sentAt || ! $moment) {
                    return PHP_INT_MAX;
                }

                return abs($sentAt->diffInSeconds($moment));
            })->first();

            if ($best) {
                $matched[$notification->id] = $best;
            }
        }

        return $matched;
    }

    /**
     * Khớp dự phòng class_id từ tên lớp cho các thông báo cũ chưa có meta.
     *
     * @param  Collection<int, Notification>  $notifications
     * @return array<int, int>
     */
    private function matchLegacyClasses(Collection $notifications, User $user): array
    {
        $classes = $user->courseClasses()
            ->get(['course_classes.id', 'course_classes.class_name'])
            ->sortByDesc(fn ($c) => mb_strlen((string) $c->class_name))
            ->values();

        if ($classes->isEmpty()) {
            return [];
        }

        $matched = [];
        foreach ($notifications as $notification) {
            $meta = is_array($notification->meta) ? $notification->meta : [];
            $type = (string) ($notification->type ?? '');
            if (! empty($meta['class_id']) || ! empty($meta['no_link']) || ! $this->typeUsesClassLookup($type)) {
                continue;
            }

            $haystack = trim((string) $notification->title . ' ' . (string) $notification->content);
            foreach ($classes as $class) {
                if ($class->class_name !== '' && str_contains($haystack, $class->class_name)) {
                    $matched[$notification->id] = (int) $class->id;
                    break;
                }
            }
        }

        return $matched;
    }

    private function resolveLeaveRequestTab(Notification $notification, ?int $leaveRequestId, array $context): ?string
    {
        if ($leaveRequestId && $context['leaveRequests']->has($leaveRequestId)) {
            return match ($context['leaveRequests']->get($leaveRequestId)->status) {
                'Nháp', 'draft' => 'draft',
                'Chờ duyệt', 'pending' => 'pending',
                'Đã duyệt', 'approved' => 'approved',
                'Từ chối', 'rejected' => 'rejected',
                default => null,
            };
        }

        $type = (string) ($notification->type ?? '');
        $content = mb_strtolower((string) ($notification->content ?? ''));

        if (str_starts_with($type, 'leave_request_rejected:')) {
            return 'rejected';
        }
        if ($type === 'leave_request_reverted' || $type === 'leave_request_submitted') {
            return 'pending';
        }
        if ($type === 'leave_request_updated') {
            if (str_contains($content, 'từ chối')) {
                return 'rejected';
            }
            if (str_contains($content, 'duyệt')) {
                return 'approved';
            }
        }

        return null;
    }

    private function typeUsesClassLookup(string $type): bool
    {
        return $type === 'class_member_added'
            || $type === 'leave_request_submitted'
            || $type === 'summary'
            || $type === 'summary_approved'
            || str_starts_with($type, 'attendance_warning')
            || str_starts_with($type, 'missing_assignment_warning');
    }

    private function canStudentViewClass(int $classId, User $user, array $context): bool
    {
        if (empty($context['classes'][$classId]) || ! array_key_exists($classId, $context['memberships'])) {
            return false;
        }

        $status = ClassMemberStatus::tryFrom((string) $context['memberships'][$classId]);
        if (! $status) {
            return false;
        }

        return $user->isActive() ? $status->canView() : $status->isFinished();
    }

    private function canStaffAccessClass(int $classId, array $context): bool
    {
        return ! empty($context['classes'][$classId]) && array_key_exists($classId, $context['memberships']);
    }

    /**
     * @return array{url: string, label: string}|null
     */
    private function studentClassLink(int $classId, User $user, array $context, string $label): ?array
    {
        if (! $this->canStudentViewClass($classId, $user, $context) || ! Route::has('student.classes.show')) {
            return null;
        }

        return [
            'url' => route('student.classes.show', $classId),
            'label' => $label,
        ];
    }

    /**
     * @return array{url: string, label: string}|null
     */
    private function studentAssignmentDetailLink(int $classId, int $distributionId, User $user, array $context, string $label): ?array
    {
        if (! $this->canStudentViewClass($classId, $user, $context)) {
            return null;
        }

        $routeName = match (true) {
            Route::has('student.classes.assignments.detail') => 'student.classes.assignments.detail',
            Route::has('student.classes.assignments.show') => 'student.classes.assignments.show',
            default => null,
        };

        if (! $routeName) {
            return null;
        }

        return [
            'url' => route($routeName, [$classId, $distributionId]),
            'label' => $label,
        ];
    }

    /**
     * @return array{url: string, label: string}|null
     */
    private function studentSummaryLink(int $classId, User $user, array $context, string $label): ?array
    {
        if (! $this->canStudentViewClass($classId, $user, $context) || ! Route::has('student.classes.summary')) {
            return null;
        }

        return [
            'url' => route('student.classes.summary', $classId),
            'label' => $label,
        ];
    }
}
