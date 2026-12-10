<?php

namespace Tests\Feature;

use App\Enums\ClassMemberStatus;
use App\Models\Assignment;
use App\Models\AssignmentDistribution;
use App\Models\AssignmentExtension;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\LessonSession;
use App\Models\NotificationRecipient;
use App\Models\Submission;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NotificationLinksTest extends TestCase
{
    private User $admin;
    private User $teacher;
    private User $ta;
    private User $studentActive;
    private User $studentCancelled;
    private User $studentFinishedLocked;
    private Course $course;
    private CourseClass $classRunning;
    private CourseClass $classEnded;
    private LessonSession $sessionRunning;
    private Assignment $assignment;
    private AssignmentDistribution $distribution;
    private Submission $submission;
    private NotificationService $notifications;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTestSchema();
        $this->notifications = app(NotificationService::class);

        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'admin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'assistant', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('assignment_types')->insert([
            ['id' => 1, 'name' => 'Bài tập về nhà', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'Bài tập trên lớp', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->admin = $this->makeUser('Admin', 'admin@test.local', 1);
        $this->teacher = $this->makeUser('Teacher', 'teacher@test.local', 2);
        $this->ta = $this->makeUser('TA', 'ta@test.local', 3);
        $this->studentActive = $this->makeUser('Student Active', 'stu1@test.local', 4);
        $this->studentCancelled = $this->makeUser('Student Cancelled', 'stu2@test.local', 4);
        $this->studentFinishedLocked = $this->makeUser('Student Locked', 'stu3@test.local', 4, User::STATUS_INACTIVE);

        $this->course = Course::create(['name' => 'IELTS 6.5']);

        $this->classRunning = CourseClass::create([
            'class_name' => 'IELTS-K1',
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
            'status' => config('lms.class_status_running', 'Đang diễn ra'),
            'course_id' => $this->course->id,
        ]);

        $this->classEnded = CourseClass::create([
            'class_name' => 'IELTS-K0',
            'start_date' => now()->subDays(40)->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
            'status' => config('lms.class_status_ended', 'Đã kết thúc'),
            'course_id' => $this->course->id,
        ]);

        DB::table('class_user')->insert([
            ['course_class_id' => $this->classRunning->id, 'user_id' => $this->teacher->id, 'status' => null, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classRunning->id, 'user_id' => $this->ta->id, 'status' => null, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classRunning->id, 'user_id' => $this->studentActive->id, 'status' => ClassMemberStatus::DangHoc->value, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classRunning->id, 'user_id' => $this->studentCancelled->id, 'status' => ClassMemberStatus::Huy->value, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classEnded->id, 'user_id' => $this->studentFinishedLocked->id, 'status' => ClassMemberStatus::HoanThanh->value, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->sessionRunning = LessonSession::create([
            'course_class_id' => $this->classRunning->id,
            'lesson_date' => now()->toDateString(),
        ]);

        $this->assignment = Assignment::create([
            'title' => 'Đề Reading 01',
            'user_id' => $this->teacher->id,
        ]);

        $this->distribution = AssignmentDistribution::create([
            'assignment_id' => $this->assignment->id,
            'assignment_type_id' => 1,
            'user_id' => $this->teacher->id,
            'lesson_session_id' => $this->sessionRunning->id,
            'duration_minutes' => 45,
            'open_time' => now()->subHour(),
            'close_time' => now()->addDays(2),
            'max_attempts' => 2,
            'status' => AssignmentDistribution::STATUS_OPEN,
        ]);

        $this->submission = Submission::create([
            'assignment_distribution_id' => $this->distribution->id,
            'user_id' => $this->studentActive->id,
            'attempt_number' => 1,
            'total_grade' => 7.0,
            'status' => 'graded',
        ]);
    }

    public function test_student_notifications_link_to_expected_pages_and_open_marks_read(): void
    {
        // 1. Giao bài mới (kể cả kiểu legacy chỉ có distribution_id trong type, không có meta)
        $notifAssignment = $this->notifications->send(
            'Bạn có bài tập mới: Đề Reading 01',
            'Bài tập mới đã mở.',
            $this->studentActive,
            $this->teacher->id,
            "assignment_opened:{$this->distribution->id}"
        );
        $recAssignment = NotificationRecipient::where('notification_id', $notifAssignment->id)->firstOrFail();

        // 2. Gia hạn được duyệt
        $notifExt = $this->notifications->send(
            'Yêu cầu gia hạn đã được duyệt',
            'Hạn mới đã được cập nhật.',
            $this->studentActive,
            $this->teacher->id,
            'extension',
            meta: [
                'class_id' => $this->classRunning->id,
                'distribution_id' => $this->distribution->id,
                'target' => 'student_assignment',
            ]
        );
        $recExt = NotificationRecipient::where('notification_id', $notifExt->id)->firstOrFail();

        // 3. Điểm số & Phản hồi
        $notifGrade = $this->notifications->send(
            'Kết quả chấm bài: Đề Reading 01',
            'Overall: 7.0',
            $this->studentActive,
            $this->teacher->id,
            'grade_updated',
            meta: [
                'class_id' => $this->classRunning->id,
                'distribution_id' => $this->distribution->id,
                'submission_id' => $this->submission->id,
            ]
        );
        $recGrade = NotificationRecipient::where('notification_id', $notifGrade->id)->firstOrFail();

        $notifFeedback = $this->notifications->send(
            'Giáo viên đã trả lời phản hồi',
            'Xem câu trả lời của giáo viên.',
            $this->studentActive,
            $this->teacher->id,
            'feedback_teacher_reply',
            meta: [
                'class_id' => $this->classRunning->id,
                'distribution_id' => $this->distribution->id,
                'submission_id' => $this->submission->id,
            ]
        );
        $recFeedback = NotificationRecipient::where('notification_id', $notifFeedback->id)->firstOrFail();

        // 4. Đơn xin nghỉ & Cảnh báo
        $notifLeave = $this->notifications->send(
            'Kết quả đơn xin nghỉ học',
            'Đơn xin nghỉ của bạn đã bị từ chối.',
            $this->studentActive,
            $this->ta->id,
            'leave_request_rejected:99'
        );
        $recLeave = NotificationRecipient::where('notification_id', $notifLeave->id)->firstOrFail();

        $this->notifications->notifyAttendanceWarning($this->classRunning, $this->studentActive, 3);
        $recAbsent = NotificationRecipient::where('user_id', $this->studentActive->id)->latest('id')->firstOrFail();

        $this->notifications->notifyMissingAssignmentWarning($this->classRunning, $this->studentActive, 7);
        $recMissing = NotificationRecipient::where('user_id', $this->studentActive->id)->latest('id')->firstOrFail();

        $indexResponse = $this->actingAs($this->studentActive)->get(route('notifications.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee(route('notifications.open', $recAssignment));
        $indexResponse->assertSee(route('notifications.open', $recExt));
        $indexResponse->assertSee(route('notifications.open', $recGrade));
        $indexResponse->assertSee(route('notifications.open', $recFeedback));
        $indexResponse->assertSee(route('notifications.open', $recLeave));
        $indexResponse->assertSee(route('notifications.open', $recAbsent));
        $indexResponse->assertSee(route('notifications.open', $recMissing));

        // Bấm vào thông báo giao bài -> tự đánh dấu đã đọc và chuyển tới trang chi tiết bài tập
        $this->actingAs($this->studentActive)
            ->get(route('notifications.open', $recAssignment))
            ->assertRedirect(route('student.classes.assignments.detail', [$this->classRunning, $this->distribution]));
        $this->assertTrue($recAssignment->fresh()->is_read);

        // Bấm vào thông báo phản hồi -> chuyển tới trang chat phản hồi
        $this->actingAs($this->studentActive)
            ->get(route('notifications.open', $recFeedback))
            ->assertRedirect(route('student.classes.assignments.submissions.feedback', [$this->classRunning, $this->distribution, $this->submission]));

        // Bấm vào thông báo đơn nghỉ (bị từ chối) -> chuyển tới student.leave_requests.index?tab=rejected
        $this->actingAs($this->studentActive)
            ->get(route('notifications.open', $recLeave))
            ->assertRedirect(route('student.leave_requests.index', ['tab' => 'rejected']));

        // Đơn xin nghỉ được duyệt -> tab=approved; hoàn tác -> tab=pending
        $notifLeaveApproved = $this->notifications->send(
            'Kết quả đơn xin nghỉ học',
            'Đơn xin nghỉ học của bạn tại lớp IELTS-K1 đã được duyệt.',
            $this->studentActive,
            $this->ta->id,
            'leave_request_updated'
        );
        $recLeaveApproved = NotificationRecipient::where('notification_id', $notifLeaveApproved->id)->firstOrFail();

        $notifLeaveReverted = $this->notifications->send(
            'Hoàn tác xử lý đơn xin nghỉ học',
            'Đơn xin nghỉ học của bạn đã được chuyển lại về trạng thái Chờ duyệt.',
            $this->studentActive,
            $this->ta->id,
            'leave_request_reverted'
        );
        $recLeaveReverted = NotificationRecipient::where('notification_id', $notifLeaveReverted->id)->firstOrFail();

        $this->actingAs($this->studentActive)
            ->get(route('notifications.open', $recLeaveApproved))
            ->assertRedirect(route('student.leave_requests.index', ['tab' => 'approved']));
        $this->actingAs($this->studentActive)
            ->get(route('notifications.open', $recLeaveReverted))
            ->assertRedirect(route('student.leave_requests.index', ['tab' => 'pending']));

        // Bấm vào cảnh báo vắng học -> tổng kết; cảnh báo thiếu bài -> danh sách bài tập
        $this->actingAs($this->studentActive)
            ->get(route('notifications.open', $recAbsent))
            ->assertRedirect(route('student.classes.summary', $this->classRunning));
        $this->actingAs($this->studentActive)
            ->get(route('notifications.open', $recMissing))
            ->assertRedirect(route('student.classes.show', $this->classRunning));
    }

    public function test_cancelled_or_reserved_notifications_have_no_link_and_revoked_class_access_hides_link(): void
    {
        // Thông báo "Bạn đã bị hủy khỏi lớp" không gắn link
        $notifCancel = $this->notifications->send(
            'Bạn đã bị hủy khỏi lớp',
            "Bạn không còn học lớp {$this->classRunning->class_name}. Tài khoản của bạn không bị khóa.",
            $this->studentCancelled,
            $this->ta->id,
            'reservation',
            meta: ['no_link' => true]
        );
        $recCancel = NotificationRecipient::where('notification_id', $notifCancel->id)->firstOrFail();

        // Kể cả thông báo giao bài từ trước khi bị hủy cũng không còn link khi học viên đang ở trạng thái Hủy
        $notifOldAssignment = $this->notifications->send(
            'Bạn có bài tập mới: Đề Reading 01',
            'Bài tập mới.',
            $this->studentCancelled,
            $this->teacher->id,
            "assignment_opened:{$this->distribution->id}",
            meta: ['class_id' => $this->classRunning->id, 'distribution_id' => $this->distribution->id]
        );
        $recOldAssignment = NotificationRecipient::where('notification_id', $notifOldAssignment->id)->firstOrFail();

        $page = $this->actingAs($this->studentCancelled)->get(route('notifications.index'));
        $page->assertOk();
        $page->assertSee('Bạn đã bị hủy khỏi lớp');
        $page->assertDontSee(route('notifications.open', $recCancel));
        $page->assertDontSee(route('notifications.open', $recOldAssignment));

        // Nếu gọi thẳng /notifications/{id}/open thì không điều hướng vào lớp
        $this->actingAs($this->studentCancelled)
            ->get(route('notifications.open', $recCancel))
            ->assertRedirect(route('notifications.index'));

        // Học viên bị khóa tài khoản vẫn xem được thông báo tổng kết của lớp Đã kết thúc
        $notifSummary = $this->notifications->send(
            'Kết quả tổng kết khóa học',
            'Lớp IELTS-K0: Đạt.',
            $this->studentFinishedLocked,
            $this->ta->id,
            'summary',
            meta: ['class_id' => $this->classEnded->id]
        );
        $recSummary = NotificationRecipient::where('notification_id', $notifSummary->id)->firstOrFail();

        $this->actingAs($this->studentFinishedLocked)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee(route('notifications.open', $recSummary));
        $this->actingAs($this->studentFinishedLocked)
            ->get(route('notifications.open', $recSummary))
            ->assertRedirect(route('student.classes.summary', $this->classEnded));

        // Người khác không mở được thông báo của người khác (403)
        $this->actingAs($this->studentActive)
            ->get(route('notifications.open', $recCancel))
            ->assertForbidden();
    }

    public function test_teacher_ta_and_admin_notifications_link_to_their_role_pages(): void
    {
        // Teacher: gia hạn, phản hồi học viên, tổng kết
        $notifTeacherExt = $this->notifications->send(
            'Yêu cầu gia hạn nộp bài',
            'Học viên xin gia hạn.',
            $this->teacher,
            $this->studentActive->id,
            'extension',
            meta: [
                'class_id' => $this->classRunning->id,
                'distribution_id' => $this->distribution->id,
                'target' => 'teacher_extensions',
            ]
        );
        $recTeacherExt = NotificationRecipient::where('notification_id', $notifTeacherExt->id)->firstOrFail();

        $notifTeacherFb = $this->notifications->send(
            'Học viên gửi thắc mắc về bài tập',
            'Học viên hỏi bài.',
            $this->teacher,
            $this->studentActive->id,
            'feedback_student_question',
            meta: ['class_id' => $this->classRunning->id, 'submission_id' => $this->submission->id]
        );
        $recTeacherFb = NotificationRecipient::where('notification_id', $notifTeacherFb->id)->firstOrFail();

        // TA: đơn xin nghỉ & tổng kết
        $notifTaLeave = $this->notifications->send(
            'Học viên gửi đơn xin nghỉ',
            'Học viên xin nghỉ.',
            $this->ta,
            $this->studentActive->id,
            'leave_request_submitted',
            meta: ['class_id' => $this->classRunning->id]
        );
        $recTaLeave = NotificationRecipient::where('notification_id', $notifTaLeave->id)->firstOrFail();

        // Admin: thêm vào lớp
        $notifAdmin = $this->notifications->send(
            'Thông báo lớp',
            'Thành viên lớp.',
            $this->admin,
            $this->admin->id,
            'class_member_added',
            meta: ['class_id' => $this->classRunning->id]
        );
        $recAdmin = NotificationRecipient::where('notification_id', $notifAdmin->id)->firstOrFail();

        $this->actingAs($this->teacher)
            ->get(route('notifications.open', $recTeacherExt))
            ->assertRedirect(route('teacher.classes.extensions.index', $this->classRunning));
        $this->actingAs($this->teacher)
            ->get(route('notifications.open', $recTeacherFb))
            ->assertRedirect(route('teacher.submissions.feedback', [$this->classRunning, $this->submission]));

        $this->actingAs($this->ta)
            ->get(route('notifications.open', $recTaLeave))
            ->assertRedirect(route('ta.classes.leave_requests', ['class' => $this->classRunning, 'tab' => 'pending']));

        $this->actingAs($this->admin)
            ->get(route('notifications.open', $recAdmin))
            ->assertRedirect(route('admin.classes.members', $this->classRunning));
    }

    public function test_legacy_extension_notifications_without_meta_still_resolve_links_and_teacher_tab(): void
    {
        $approvedExt = AssignmentExtension::create([
            'reason' => 'Xin gia hạn 1',
            'requested_at' => now()->subHours(3),
            'desired_deadline' => now()->addDays(4),
            'approved_deadline' => now()->addDays(4),
            'status' => AssignmentExtension::APPROVED,
            'processed_at' => now()->subHours(2),
            'assignment_distribution_id' => $this->distribution->id,
            'user_id' => $this->studentActive->id,
            'approver_id' => $this->teacher->id,
        ]);

        $rejectedExt = AssignmentExtension::create([
            'reason' => 'Xin gia hạn 2',
            'requested_at' => now()->subHour(),
            'desired_deadline' => now()->addDays(5),
            'status' => AssignmentExtension::REJECTED,
            'reject_reason' => 'ko dc em nhé',
            'processed_at' => now()->subMinutes(10),
            'assignment_distribution_id' => $this->distribution->id,
            'user_id' => $this->studentActive->id,
            'approver_id' => $this->teacher->id,
        ]);

        // Thông báo cũ không có meta (meta = null)
        $notifApproved = $this->notifications->send(
            'Yêu cầu gia hạn đã được duyệt',
            "Hạn nộp mới của bài \"{$this->assignment->title}\": 11/12/2026 14:35.",
            $this->studentActive,
            $this->teacher->id,
            'extension'
        );
        $recApproved = NotificationRecipient::where('notification_id', $notifApproved->id)->firstOrFail();

        $notifRejected = $this->notifications->send(
            'Yêu cầu gia hạn bị từ chối',
            "Yêu cầu gia hạn bài \"{$this->assignment->title}\" bị từ chối. Lý do: ko dc em nhé",
            $this->studentActive,
            $this->teacher->id,
            'extension'
        );
        $recRejected = NotificationRecipient::where('notification_id', $notifRejected->id)->firstOrFail();

        $notifTeacherLegacy = $this->notifications->send(
            'Yêu cầu gia hạn nộp bài',
            "{$this->studentActive->name} (lớp {$this->classRunning->class_name}) xin gia hạn bài \"{$this->assignment->title}\" đến 11/12/2026 14:35.",
            $this->teacher,
            $this->studentActive->id,
            'extension'
        );
        $recTeacherLegacy = NotificationRecipient::where('notification_id', $notifTeacherLegacy->id)->firstOrFail();

        $studentPage = $this->actingAs($this->studentActive)->get(route('notifications.index'));
        $studentPage->assertOk();
        $studentPage->assertSee(route('notifications.open', $recApproved));
        $studentPage->assertSee(route('notifications.open', $recRejected));
        $studentPage->assertSee('Xem chi tiết');

        $this->actingAs($this->studentActive)
            ->get(route('notifications.open', $recApproved))
            ->assertRedirect(route('student.classes.assignments.detail', [$this->classRunning, $this->distribution]));

        $this->actingAs($this->studentActive)
            ->get(route('notifications.open', $recRejected))
            ->assertRedirect(route('student.classes.assignments.detail', [$this->classRunning, $this->distribution]));

        // Giáo viên bấm lại thông báo cũ -> tự dẫn đúng tab theo trạng thái mới nhất (Từ chối)
        $this->actingAs($this->teacher)
            ->get(route('notifications.open', $recTeacherLegacy))
            ->assertRedirect(route('teacher.classes.extensions.index', [
                'class' => $this->classRunning,
                'tab' => $rejectedExt->status,
            ]));
    }

    private function createTestSchema(): void
    {
        foreach ([
            'assignment_extensions', 'submissions', 'assignment_distributions', 'assignments', 'assignment_types',
            'lesson_sessions', 'class_user', 'course_classes', 'courses',
            'notification_recipients', 'notifications', 'users', 'roles',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('status')->default('active');
            $table->foreignId('role_id')->constrained('roles');
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('course_classes', function (Blueprint $table) {
            $table->id();
            $table->string('class_name');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('room')->nullable();
            $table->string('status')->default('Đang diễn ra');
            $table->foreignId('course_id')->constrained('courses');
            $table->timestamps();
        });

        Schema::create('class_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_class_id')->constrained('course_classes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status')->nullable();
            $table->timestamps();
        });

        Schema::create('lesson_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_class_id')->constrained('course_classes')->cascadeOnDelete();
            $table->date('lesson_date');
            $table->timestamps();
        });

        Schema::create('assignment_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('assignment_distributions', function (Blueprint $table) {
            $table->id();
            $table->integer('duration_minutes')->nullable();
            $table->dateTime('open_time');
            $table->dateTime('close_time');
            $table->integer('max_attempts')->default(1);
            $table->string('status')->default('Đang mở');
            $table->foreignId('lesson_session_id')->nullable()->constrained('lesson_sessions')->cascadeOnDelete();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('assignment_type_id')->nullable()->constrained('assignment_types');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->dateTime('submission_time')->nullable();
            $table->integer('attempt_number')->default(1);
            $table->decimal('total_grade', 4, 1)->nullable();
            $table->string('status')->default('graded');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assignment_distribution_id')->constrained('assignment_distributions')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('assignment_extensions', function (Blueprint $table) {
            $table->id();
            $table->text('reason');
            $table->string('evidence_path', 500)->nullable();
            $table->dateTime('requested_at');
            $table->dateTime('desired_deadline');
            $table->dateTime('approved_deadline')->nullable();
            $table->string('status', 20)->default('Chờ duyệt');
            $table->text('reject_reason')->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->foreignId('assignment_distribution_id')->constrained('assignment_distributions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('approver_id')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('content')->nullable();
            $table->string('type')->nullable();
            $table->json('meta')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->foreignId('sender_id')->nullable();
            $table->timestamps();
        });

        Schema::create('notification_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->constrained('notifications');
            $table->foreignId('user_id')->constrained('users');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    private function makeUser(string $name, string $email, int $roleId, string $status = User::STATUS_ACTIVE): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('12345678'),
            'role_id' => $roleId,
            'status' => $status,
        ]);
    }
}
