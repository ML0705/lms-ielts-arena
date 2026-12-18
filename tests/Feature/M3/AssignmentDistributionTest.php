<?php

namespace Tests\Feature\M3;

use App\Enums\ClassMemberStatus;
use App\Models\Assignment;
use App\Models\AssignmentDistribution;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\LessonSession;
use App\Models\Notification;
use App\Models\NotificationRecipient;
use App\Models\Passage;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use App\Services\ExamPdfService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class AssignmentDistributionTest extends TestCase
{
    private User $teacherA;
    private User $teacherB;
    private User $studentActive;
    private User $studentResumed;
    private User $studentReserved;
    private User $studentCancelled;
    private Course $course;
    private CourseClass $classA;
    private CourseClass $classEnded;
    private CourseClass $classOtherTeacher;
    private LessonSession $sessionA1;
    private LessonSession $sessionOther;
    private Assignment $exam;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTestSchema();

        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'admin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'assistant', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('skills')->insert([
            ['id' => 1, 'name' => 'Listening', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'Reading', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'Writing', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'name' => 'Speaking', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('assignment_types')->insert([
            ['id' => 1, 'name' => 'Bài tập về nhà', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'Bài tập trên lớp', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->teacherA = $this->makeUser('Giáo viên A', 'teacher-a@test.local', 2);
        $this->teacherB = $this->makeUser('Giáo viên B', 'teacher-b@test.local', 2);
        $this->studentActive = $this->makeUser('Học viên Đang học', 'student-active@test.local', 4);
        $this->studentResumed = $this->makeUser('Học viên Tiếp tục', 'student-resumed@test.local', 4);
        $this->studentReserved = $this->makeUser('Học viên Bảo lưu', 'student-reserved@test.local', 4);
        $this->studentCancelled = $this->makeUser('Học viên Hủy', 'student-cancelled@test.local', 4);

        $this->course = Course::create([
            'name'        => 'IELTS Foundation 6.5',
            'description' => 'Khóa IELTS',
            'duration'    => '48',
        ]);

        $this->classA = CourseClass::create([
            'class_name' => 'Lớp IELTS-A1',
            'start_date' => now()->toDateString(),
            'end_date'   => now()->addMonths(2)->toDateString(),
            'room'       => 'P101',
            'status'     => config('lms.class_status_running', 'Đang diễn ra'),
            'course_id'  => $this->course->id,
        ]);

        $this->classEnded = CourseClass::create([
            'class_name' => 'Lớp IELTS-Đã kết thúc',
            'start_date' => now()->subMonths(3)->toDateString(),
            'end_date'   => now()->subDay()->toDateString(),
            'room'       => 'P102',
            'status'     => config('lms.class_status_ended', 'Đã kết thúc'),
            'course_id'  => $this->course->id,
        ]);

        $this->classOtherTeacher = CourseClass::create([
            'class_name' => 'Lớp Giáo viên B',
            'start_date' => now()->toDateString(),
            'end_date'   => now()->addMonths(2)->toDateString(),
            'room'       => 'P103',
            'status'     => config('lms.class_status_running', 'Đang diễn ra'),
            'course_id'  => $this->course->id,
        ]);

        DB::table('class_user')->insert([
            ['course_class_id' => $this->classA->id, 'user_id' => $this->teacherA->id, 'status' => null, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classA->id, 'user_id' => $this->studentActive->id, 'status' => ClassMemberStatus::DangHoc->value, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classA->id, 'user_id' => $this->studentResumed->id, 'status' => ClassMemberStatus::TiepTucHoc->value, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classA->id, 'user_id' => $this->studentReserved->id, 'status' => ClassMemberStatus::BaoLuu->value, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classA->id, 'user_id' => $this->studentCancelled->id, 'status' => ClassMemberStatus::Huy->value, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classEnded->id, 'user_id' => $this->teacherA->id, 'status' => null, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classOtherTeacher->id, 'user_id' => $this->teacherB->id, 'status' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->sessionA1 = LessonSession::create([
            'course_class_id' => $this->classA->id,
            'lesson_date'     => now()->addDays(1)->toDateString(),
        ]);

        $this->sessionOther = LessonSession::create([
            'course_class_id' => $this->classOtherTeacher->id,
            'lesson_date'     => now()->addDays(2)->toDateString(),
        ]);

        $this->exam = Assignment::create([
            'title'       => 'Đề Reading Practice 01',
            'description' => 'Mô tả đề thi',
            'user_id'     => $this->teacherA->id,
        ]);

        $passage = Passage::create([
            'assignment_id' => $this->exam->id,
            'skill_id'      => 2,
            'order_number'  => 1,
            'section'       => 'Passage 1',
            'title'         => 'Climate Change',
            'content'       => 'Sample reading passage content.',
        ]);

        Question::create([
            'assignment_id'   => $this->exam->id,
            'passage_id'      => $passage->id,
            'skill_id'        => 2,
            'question_number' => 1,
            'question_type'   => 'writing',
            'question_text'   => 'Summarize the passage.',
            'points'          => 1.00,
        ]);
    }

    public function test_step1_lists_only_running_assigned_classes_and_step2_shows_configuration_form(): void
    {
        $step1 = $this->actingAs($this->teacherA)->get(route('teacher.assignments.assign', $this->exam->id));
        $step1->assertOk();
        $step1->assertSee('BƯỚC 1: CHỌN LỚP HỌC CẦN GIAO');
        $step1->assertSee($this->classA->class_name);
        $step1->assertDontSee($this->classEnded->class_name);
        $step1->assertDontSee($this->classOtherTeacher->class_name);

        // Nhấn Tiếp tục khi chưa chọn lớp -> báo lỗi ở Bước 1
        $emptyStep1 = $this->actingAs($this->teacherA)->get(route('teacher.assignments.assign', [
            'exam'         => $this->exam->id,
            'step1_submit' => 1,
        ]));
        $emptyStep1->assertOk();
        $emptyStep1->assertSee('Vui lòng chọn lớp học cần giao trước khi nhấn Tiếp tục.');

        // Chọn lớp và nhấn Tiếp tục -> hiển thị Bước 2
        $step2 = $this->actingAs($this->teacherA)->get(route('teacher.assignments.assign', [
            'exam'            => $this->exam->id,
            'course_class_id' => $this->classA->id,
        ]));
        $step2->assertOk();
        $step2->assertSee('BƯỚC 2: CẤU HÌNH GIAO BÀI');
        $step2->assertSee($this->exam->title);
        $step2->assertSee($this->classA->class_name);
        $step2->assertSee('Bài tập về nhà');
        $step2->assertSee('Bài tập trên lớp');
        $step2->assertSee('Không giới hạn số lần làm lại');
        $step2->assertSee('Buổi 1 - Ngày ' . \Carbon\Carbon::parse($this->sessionA1->lesson_date)->format('d/m/Y'));
    }

    public function test_teacher_cannot_assign_to_unassigned_or_ended_class(): void
    {
        $this->actingAs($this->teacherA)
            ->get(route('teacher.assignments.assign', [
                'exam'            => $this->exam->id,
                'course_class_id' => $this->classOtherTeacher->id,
            ]))
            ->assertForbidden();

        $this->actingAs($this->teacherA)
            ->post(route('teacher.assignments.assign.store', $this->exam->id), [
                'course_class_id'    => $this->classOtherTeacher->id,
                'assignment_type_id' => 1,
                'lesson_session_id'  => $this->sessionOther->id,
                'open_time'          => now()->addHour()->format('Y-m-d\TH:i'),
                'close_time'         => now()->addHours(3)->format('Y-m-d\TH:i'),
                'duration_minutes'   => 45,
                'max_attempts'       => 1,
            ])
            ->assertSessionHasErrors('course_class_id');

        $this->actingAs($this->teacherA)
            ->get(route('teacher.assignments.assign', [
                'exam'            => $this->exam->id,
                'course_class_id' => $this->classEnded->id,
            ]))
            ->assertOk()
            ->assertSee('Lớp học đã kết thúc, không thể giao bài tập mới.');
    }

    public function test_validation_rejects_logic_errors_and_validate_endpoint_returns_json(): void
    {
        // Chưa chọn loại bài tập, buổi học, thời gian đóng < thời gian mở
        $res1 = $this->actingAs($this->teacherA)->postJson(
            route('teacher.assignments.assign.validate', $this->exam->id),
            [
                'course_class_id'  => $this->classA->id,
                'open_time'        => now()->addHours(4)->format('Y-m-d\TH:i'),
                'close_time'       => now()->addHours(2)->format('Y-m-d\TH:i'),
                'duration_minutes' => 45,
                'max_attempts'     => 0,
            ]
        );
        $res1->assertStatus(422)
            ->assertJsonValidationErrors(['assignment_type_id', 'lesson_session_id', 'close_time', 'max_attempts']);

        // Khoảng thời gian mở -> đóng (30 phút) < thời gian làm bài (60 phút)
        $res2 = $this->actingAs($this->teacherA)->postJson(
            route('teacher.assignments.assign.validate', $this->exam->id),
            [
                'course_class_id'    => $this->classA->id,
                'assignment_type_id' => 1,
                'lesson_session_id'  => $this->sessionA1->id,
                'open_time'          => now()->addHours(1)->format('Y-m-d\TH:i'),
                'close_time'         => now()->addHours(1)->addMinutes(30)->format('Y-m-d\TH:i'),
                'duration_minutes'   => 60,
                'max_attempts'       => 1,
            ]
        );
        $res2->assertStatus(422)
            ->assertJsonValidationErrors(['duration_minutes']);

        // Chọn buổi học thuộc lớp khác
        $res3 = $this->actingAs($this->teacherA)->postJson(
            route('teacher.assignments.assign.validate', $this->exam->id),
            [
                'course_class_id'    => $this->classA->id,
                'assignment_type_id' => 1,
                'lesson_session_id'  => $this->sessionOther->id,
                'open_time'          => now()->addHours(1)->format('Y-m-d\TH:i'),
                'close_time'         => now()->addHours(3)->format('Y-m-d\TH:i'),
                'duration_minutes'   => 45,
                'max_attempts'       => 1,
            ]
        );
        $res3->assertStatus(422)
            ->assertJsonValidationErrors(['lesson_session_id']);

        // Thời gian mở bài nằm trong quá khứ
        $res4 = $this->actingAs($this->teacherA)->postJson(
            route('teacher.assignments.assign.validate', $this->exam->id),
            [
                'course_class_id'    => $this->classA->id,
                'assignment_type_id' => 1,
                'lesson_session_id'  => $this->sessionA1->id,
                'open_time'          => now()->subDays(7)->format('Y-m-d\TH:i'),
                'close_time'         => now()->addHours(3)->format('Y-m-d\TH:i'),
                'duration_minutes'   => 45,
                'max_attempts'       => 1,
            ]
        );
        $res4->assertStatus(422)
            ->assertJsonValidationErrors(['open_time' => 'Thời gian mở bài không được ở trong quá khứ.']);

        // Hợp lệ -> 200 JSON để mở popup xác nhận (HĐ11)
        $resOk = $this->actingAs($this->teacherA)->postJson(
            route('teacher.assignments.assign.validate', $this->exam->id),
            [
                'course_class_id'    => $this->classA->id,
                'assignment_type_id' => 2,
                'lesson_session_id'  => $this->sessionA1->id,
                'open_time'          => now()->addHours(1)->format('Y-m-d\TH:i'),
                'close_time'         => now()->addHours(3)->format('Y-m-d\TH:i'),
                'duration_minutes'   => 45,
                'is_unlimited'       => 1,
            ]
        );
        $resOk->assertOk()->assertJson(['valid' => true]);
    }

    public function test_assign_with_future_open_time_saves_not_open_and_delays_notification(): void
    {
        Mail::fake();

        $response = $this->actingAs($this->teacherA)->post(
            route('teacher.assignments.assign.store', $this->exam->id),
            [
                'course_class_id'    => $this->classA->id,
                'assignment_type_id' => 1,
                'lesson_session_id'  => $this->sessionA1->id,
                'open_time'          => now()->addHours(2)->format('Y-m-d\TH:i'),
                'close_time'         => now()->addDays(2)->format('Y-m-d\TH:i'),
                'duration_minutes'   => 60,
                'is_unlimited'       => 1,
            ]
        );

        $response->assertRedirect(route('teacher.exams.index'));
        $response->assertSessionHas('success');

        $distribution = AssignmentDistribution::firstOrFail();
        $this->assertSame(AssignmentDistribution::STATUS_NOT_OPEN, $distribution->status);
        $this->assertSame(1, (int) $distribution->assignment_type_id);
        $this->assertSame(0, (int) $distribution->max_attempts);
        $this->assertTrue($distribution->isUnlimitedAttempts());

        // Chưa đến thời gian mở bài -> chưa gửi thông báo hay email
        $this->assertSame(0, Notification::count());
        $this->assertSame(0, NotificationRecipient::count());
        Mail::assertNothingSent();

        // Đề đã giao -> không cho phép sửa/xóa trong Ngân hàng đề
        $this->actingAs($this->teacherA)->get(route('teacher.exams.edit', $this->exam->id))->assertForbidden();
        $this->actingAs($this->teacherA)->delete(route('teacher.exams.destroy', $this->exam->id))->assertForbidden();
    }

    public function test_assign_with_immediate_open_time_activates_and_notifies_active_students_with_email(): void
    {
        Mail::fake();

        $response = $this->actingAs($this->teacherA)->post(
            route('teacher.assignments.assign.store', $this->exam->id),
            [
                'course_class_id'    => $this->classA->id,
                'assignment_type_id' => 2,
                'lesson_session_id'  => $this->sessionA1->id,
                'open_time'          => now()->subMinutes(5)->format('Y-m-d\TH:i'),
                'close_time'         => now()->addDays(1)->format('Y-m-d\TH:i'),
                'duration_minutes'   => 45,
                'max_attempts'       => 2,
            ]
        );

        $response->assertRedirect(route('teacher.exams.index'));
        $response->assertSessionHas('success');

        $distribution = AssignmentDistribution::firstOrFail();
        $this->assertSame(AssignmentDistribution::STATUS_OPEN, $distribution->status);
        $this->assertSame(2, (int) $distribution->assignment_type_id);
        $this->assertSame(2, (int) $distribution->max_attempts);

        // Chỉ gửi thông báo + email cho học viên Đang học và Tiếp tục học (không gửi cho Bảo lưu / Hủy)
        $this->assertSame(1, Notification::count());
        $recipientIds = NotificationRecipient::pluck('user_id')->all();
        $this->assertContains($this->studentActive->id, $recipientIds);
        $this->assertContains($this->studentResumed->id, $recipientIds);
        $this->assertNotContains($this->studentReserved->id, $recipientIds);
        $this->assertNotContains($this->studentCancelled->id, $recipientIds);
    }

    public function test_teacher_history_and_cancel_distribution_respects_ownership_and_submissions(): void
    {
        $distribution = AssignmentDistribution::create([
            'assignment_id'      => $this->exam->id,
            'assignment_type_id' => 1,
            'user_id'            => $this->teacherA->id,
            'lesson_session_id'  => $this->sessionA1->id,
            'duration_minutes'   => 45,
            'open_time'          => now()->addHour(),
            'close_time'         => now()->addDays(2),
            'max_attempts'       => 0,
            'status'             => AssignmentDistribution::STATUS_NOT_OPEN,
        ]);

        // Trang lịch sử giao bài của lớp
        $this->actingAs($this->teacherA)
            ->get(route('teacher.assignments.global_index', ['class_id' => $this->classA->id]))
            ->assertOk()
            ->assertSee($this->exam->title)
            ->assertSee('Bài tập về nhà')
            ->assertSee('Không giới hạn')
            ->assertSee('Chưa mở');

        // Giáo viên khác bị chặn xem danh sách bài tập của lớp không phụ trách (class.assigned)
        $this->actingAs($this->teacherB)
            ->get(route('teacher.assignments.index', $this->classA->id))
            ->assertForbidden();

        // Giáo viên khác không được hủy giao
        $this->actingAs($this->teacherB)
            ->delete(route('teacher.assignments.destroy', $distribution->id))
            ->assertForbidden();

        // Khi đã có bài nộp -> không được hủy giao
        Submission::create([
            'assignment_distribution_id' => $distribution->id,
            'user_id'                    => $this->studentActive->id,
            'attempt_number'             => 1,
            'status'                     => 'submitted',
        ]);

        $this->actingAs($this->teacherA)
            ->delete(route('teacher.assignments.destroy', $distribution->id))
            ->assertRedirect()
            ->assertSessionHas('error', 'Bài tập đã có học viên nộp bài, không thể hủy giao.');

        $this->assertDatabaseHas('assignment_distributions', ['id' => $distribution->id]);

        // Khi chưa có bài nộp -> hủy giao thành công
        Submission::where('assignment_distribution_id', $distribution->id)->delete();

        $this->actingAs($this->teacherA)
            ->delete(route('teacher.assignments.destroy', $distribution->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('assignment_distributions', ['id' => $distribution->id]);
    }

    public function test_export_pdf_handles_failure_with_expected_error_message(): void
    {
        $mockPdf = $this->createMock(ExamPdfService::class);
        $mockPdf->method('render')->willThrowException(new RuntimeException('PDF engine failed'));
        $this->app->instance(ExamPdfService::class, $mockPdf);

        $response = $this->actingAs($this->teacherA)
            ->from(route('teacher.exams.index'))
            ->get(route('teacher.exams.download', [$this->exam->id, 'de']));

        $response->assertRedirect(route('teacher.exams.index'));
        $response->assertSessionHas('error', 'Tải đề không thành công, vui lòng thử lại');
    }

    public function test_scheduled_distribution_activates_and_notifies_students_when_open_time_arrives_via_command(): void
    {
        Mail::fake();

        $distribution = AssignmentDistribution::create([
            'assignment_id'      => $this->exam->id,
            'assignment_type_id' => 1,
            'user_id'            => $this->teacherA->id,
            'lesson_session_id'  => $this->sessionA1->id,
            'duration_minutes'   => 60,
            'open_time'          => now()->addMinutes(10),
            'close_time'         => now()->addDays(2),
            'max_attempts'       => 1,
            'status'             => AssignmentDistribution::STATUS_NOT_OPEN,
        ]);

        // Chưa tới giờ mở -> chưa kích hoạt, chưa thông báo
        $this->artisan('assignments:activate-due')->assertExitCode(0);
        $this->assertSame(AssignmentDistribution::STATUS_NOT_OPEN, $distribution->fresh()->status);
        $this->assertSame(0, Notification::count());

        // Tới giờ mở bài -> kích hoạt ngay và gửi thông báo cho học viên Đang học / Tiếp tục học
        $this->travel(11)->minutes();
        $this->artisan('assignments:activate-due')->assertExitCode(0);

        $this->assertSame(AssignmentDistribution::STATUS_OPEN, $distribution->fresh()->status);
        $this->assertSame(1, Notification::count());
        $recipientIds = NotificationRecipient::pluck('user_id')->all();
        $this->assertContains($this->studentActive->id, $recipientIds);
        $this->assertContains($this->studentResumed->id, $recipientIds);
        $this->assertNotContains($this->studentReserved->id, $recipientIds);
        $this->assertNotContains($this->studentCancelled->id, $recipientIds);

        // Chạy lại command hoặc notifications:send-due -> không gửi trùng
        $this->artisan('assignments:activate-due')->assertExitCode(0);
        $this->artisan('notifications:send-due')->assertExitCode(0);
        $this->assertSame(1, Notification::count());
        $this->assertCount(2, NotificationRecipient::all());
    }

    public function test_scheduled_distribution_activates_when_student_opens_app_after_open_time(): void
    {
        Mail::fake();

        $distribution = AssignmentDistribution::create([
            'assignment_id'      => $this->exam->id,
            'assignment_type_id' => 2,
            'user_id'            => $this->teacherA->id,
            'lesson_session_id'  => $this->sessionA1->id,
            'duration_minutes'   => 45,
            'open_time'          => now()->addMinutes(5),
            'close_time'         => now()->addDays(1),
            'max_attempts'       => 0,
            'status'             => AssignmentDistribution::STATUS_NOT_OPEN,
        ]);

        $this->travel(6)->minutes();

        $res = $this->actingAs($this->studentActive)->get(route('student.dashboard'));
        $res->assertOk();

        $this->assertSame(AssignmentDistribution::STATUS_OPEN, $distribution->fresh()->status);
        $this->assertSame(1, Notification::count());
        $this->assertDatabaseHas('notification_recipients', [
            'user_id' => $this->studentActive->id,
            'is_read' => false,
        ]);
    }

    public function test_assigning_same_exam_twice_notifies_students_for_both_distributions(): void
    {
        Mail::fake();

        // Lần 1: mở ngay
        $this->actingAs($this->teacherA)->post(
            route('teacher.assignments.assign.store', $this->exam->id),
            [
                'course_class_id'    => $this->classA->id,
                'assignment_type_id' => 1,
                'lesson_session_id'  => $this->sessionA1->id,
                'open_time'          => now()->subMinute()->format('Y-m-d\TH:i'),
                'close_time'         => now()->addDays(1)->format('Y-m-d\TH:i'),
                'duration_minutes'   => 60,
                'max_attempts'       => 1,
            ]
        )->assertRedirect(route('teacher.exams.index'));

        $this->assertSame(1, Notification::count());

        // Lần 2: cùng đề, hẹn giờ mở sau 5 phút
        $this->actingAs($this->teacherA)->post(
            route('teacher.assignments.assign.store', $this->exam->id),
            [
                'course_class_id'    => $this->classA->id,
                'assignment_type_id' => 2,
                'lesson_session_id'  => $this->sessionA1->id,
                'open_time'          => now()->addMinutes(5)->format('Y-m-d\TH:i'),
                'close_time'         => now()->addDays(2)->format('Y-m-d\TH:i'),
                'duration_minutes'   => 60,
                'max_attempts'       => 1,
            ]
        )->assertRedirect(route('teacher.exams.index'));

        // Chưa tới giờ mở lần 2 -> vẫn chỉ có 1 thông báo
        $this->assertSame(1, Notification::count());

        // Tới giờ mở lần 2 -> phải tạo thêm thông báo thứ 2, không bị chặn bởi lần 1
        $this->travel(6)->minutes();
        $this->artisan('assignments:activate-due')->assertExitCode(0);

        $this->assertSame(2, Notification::count());
        $this->assertSame(2, NotificationRecipient::where('user_id', $this->studentActive->id)->count());
    }

    private function createTestSchema(): void
    {
        foreach ([
            'attendances', 'submissions', 'question_keywords', 'question_options', 'questions', 'passages',
            'assignment_distributions', 'assignments', 'assignment_types', 'skills',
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
            $table->text('description')->nullable();
            $table->string('duration')->nullable();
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
            $table->date('reserved_at')->nullable();
            $table->date('resumed_at')->nullable();
            $table->decimal('re_l', 3, 1)->nullable();
            $table->decimal('re_r', 3, 1)->nullable();
            $table->decimal('re_w', 3, 1)->nullable();
            $table->decimal('re_s', 3, 1)->nullable();
            $table->decimal('re_overall', 3, 1)->nullable();
            $table->timestamps();
        });

        Schema::create('lesson_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_class_id')->constrained('course_classes')->cascadeOnDelete();
            $table->date('lesson_date');
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_session_id')->constrained('lesson_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status')->nullable();
            $table->timestamps();
        });

        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('name');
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
            $table->text('description')->nullable();
            $table->string('file_path')->nullable();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('assignment_distributions', function (Blueprint $table) {
            $table->id();
            $table->integer('duration_minutes')->nullable();
            $table->dateTime('open_time');
            $table->dateTime('close_time');
            $table->integer('max_attempts')->default(1);
            $table->string('status')->default('Chưa mở');
            $table->foreignId('lesson_session_id')->nullable()->constrained('lesson_sessions')->cascadeOnDelete();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('assignment_type_id')->nullable()->constrained('assignment_types');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->dateTime('submission_time')->nullable();
            $table->string('submit_method')->nullable();
            $table->integer('attempt_number')->default(1);
            $table->decimal('total_grade', 4, 1)->nullable();
            $table->string('status')->default('submitted');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assignment_distribution_id')->constrained('assignment_distributions')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('passages', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('order_number');
            $table->string('section', 100);
            $table->string('title', 300)->nullable();
            $table->longText('content')->nullable();
            $table->string('file_path', 500)->nullable();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills');
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('passage_id')->nullable()->constrained('passages')->cascadeOnDelete();
            $table->integer('question_number');
            $table->string('question_type');
            $table->text('question_text')->nullable();
            $table->decimal('points', 4, 2)->default(1.00);
            $table->integer('max_recording_time')->nullable();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->string('option_letter', 2);
            $table->text('option_content');
            $table->boolean('is_correct')->default(false);
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('question_keywords', function (Blueprint $table) {
            $table->id();
            $table->integer('blank_order');
            $table->string('correct_keyword');
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('content')->nullable();
            $table->string('type')->nullable();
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

    private function makeUser(string $name, string $email, int $roleId): User
    {
        return User::create([
            'name'     => $name,
            'email'    => $email,
            'password' => Hash::make('12345678'),
            'role_id'  => $roleId,
            'status'   => User::STATUS_ACTIVE,
        ]);
    }
}
