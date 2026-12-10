<?php

namespace App\Services;

use App\Enums\ClassMemberStatus;
use App\Models\AssignmentDistribution;
use App\Models\CourseClass;
use App\Models\Feedback;
use App\Models\Submission;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * [M4 - Người 4] Quy trình 2.1.14: Khung chat phản hồi 2 chiều (kết quả bên trái, chat bên phải)
 * và thông báo giữa Học viên và Giáo viên.
 */
class FeedbackService
{
    public function __construct(
        private StudentExamService $examService,
        private TeacherGradingService $gradingService,
        private NotificationService $notifications,
    ) {}

    public function studentFeedbackData(
        CourseClass $class,
        AssignmentDistribution $distribution,
        Submission $submission,
        User $student
    ): array {
        $detail = $this->examService->submissionDetailData($class, $distribution, $submission, $student);
        $chats = Feedback::where('submission_id', $submission->id)
            ->with('user.roleRelation')
            ->orderBy('created_at', 'asc')
            ->get();

        $memberStatus = DB::table('class_user')
            ->where('course_class_id', $class->id)
            ->where('user_id', $student->id)
            ->value('status');

        $canSendFeedback = $student->isActive()
            && (bool) ClassMemberStatus::tryFrom((string) $memberStatus)?->canAttend();

        return array_merge($detail, [
            'chats' => $chats,
            'canSendFeedback' => $canSendFeedback,
        ]);
    }

    public function sendStudentFeedback(
        CourseClass $class,
        AssignmentDistribution $distribution,
        Submission $submission,
        User $student,
        string $content
    ): Feedback {
        $distribution->loadMissing('lessonSession', 'assignment', 'teacher');
        abort_unless(
            (int) $distribution->lessonSession?->course_class_id === (int) $class->id
                && (int) $submission->assignment_distribution_id === (int) $distribution->id
                && (int) $submission->user_id === (int) $student->id,
            404
        );

        $memberStatus = DB::table('class_user')
            ->where('course_class_id', $class->id)
            ->where('user_id', $student->id)
            ->value('status');

        if (! $student->isActive() || ! ClassMemberStatus::tryFrom((string) $memberStatus)?->canAttend()) {
            throw new DomainException('Bạn không có quyền gửi phản hồi trong lớp học này.');
        }

        $feedback = Feedback::create([
            'content' => $content,
            'user_id' => $student->id,
            'submission_id' => $submission->id,
        ]);

        $recipients = $distribution->teacher
            ? collect([$distribution->teacher])
            : $class->users()->where('users.role_id', 2)->get();

        if ($recipients->isNotEmpty()) {
            $title = $distribution->assignment?->title ?? 'Bài tập';
            $this->notifications->send(
                'Học viên gửi thắc mắc về bài tập',
                "Lớp {$class->class_name} - Bài {$title} (Lượt #{$submission->attempt_number}): {$student->name} đã gửi phản hồi.",
                $recipients,
                $student->id,
                'feedback_student_question',
                meta: ['class_id' => $class->id, 'submission_id' => $submission->id]
            );
        }

        return $feedback;
    }

    public function teacherFeedbackData(CourseClass $class, Submission $submission): array
    {
        $data = $this->gradingService->gradeFormData($class, $submission);

        Feedback::where('submission_id', $submission->id)
            ->where('user_id', $submission->user_id)
            ->where('is_read', 0)
            ->update(['is_read' => 1]);

        $chats = Feedback::where('submission_id', $submission->id)
            ->with('user.roleRelation')
            ->orderBy('created_at', 'asc')
            ->get();

        $data['chats'] = $chats;

        return $data;
    }

    public function sendTeacherFeedback(
        CourseClass $class,
        Submission $submission,
        User $teacher,
        string $content
    ): Feedback {
        $submission->loadMissing('user', 'assignmentDistribution.assignment', 'assignmentDistribution.lessonSession');
        $distribution = $submission->assignmentDistribution;
        abort_unless((int) $distribution?->lessonSession?->course_class_id === (int) $class->id, 404);

        $feedback = Feedback::create([
            'content' => $content,
            'user_id' => $teacher->id,
            'submission_id' => $submission->id,
        ]);

        if ($submission->user) {
            $title = $distribution?->assignment?->title ?? 'Bài tập';
            $this->notifications->send(
                'Giáo viên đã trả lời phản hồi',
                "Lớp {$class->class_name} - Bài {$title} (Lượt #{$submission->attempt_number}): Giáo viên đã trả lời phản hồi của bạn.",
                $submission->user,
                $teacher->id,
                'feedback_teacher_reply',
                meta: [
                    'class_id' => $class->id,
                    'distribution_id' => $distribution?->id,
                    'submission_id' => $submission->id,
                ]
            );
        }

        return $feedback;
    }
}
