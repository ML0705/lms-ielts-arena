<?php

namespace Tests\Feature;

use App\Enums\ClassMemberStatus;
use App\Models\Assignment;
use App\Models\AssignmentDistribution;
use App\Models\AssignmentExtension;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\LearningResult;
use App\Models\LessonSession;
use App\Models\Submission;
use App\Models\User;
use App\Services\OutputEvaluationService;
use App\Services\SummaryApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class M4SummaryTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::connection()->getPdo()->sqliteCreateFunction(
                'REGEXP',
                fn (?string $pattern, ?string $value): int => (int) ($value !== null && $pattern !== null && preg_match('/' . str_replace('/', '\/', $pattern) . '/', $value) === 1),
                2
            );
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seedBaseLookups();
    }

    private function seedBaseLookups(): void
    {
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
    }

    private function makeUser(int $roleId, string $email, string $name = 'User', string $status = User::STATUS_ACTIVE): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => 'password123',
            'role_id' => $roleId,
            'status' => $status,
        ]);
    }

    private function makeCourseAndClass(float $target = 6.5): array
    {
        $course = Course::create([
            'name' => 'IELTS 6.5',
            'target_listening' => $target,
            'target_reading' => $target,
            'target_writing' => $target,
            'target_speaking' => $target,
        ]);
        $course->output_overall = $target;
        $course->save();

        $class = CourseClass::create([
            'class_name' => 'IELTS-K20',
            'start_date' => now()->subMonths(2)->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'room' => 'P202',
            'status' => config('lms.class_status_running'),
            'course_id' => $course->id,
        ]);

        return [$course, $class];
    }

    public function test_output_evaluation_excludes_reserved_and_cancelled_and_applies_independent_criteria(): void
    {
        [, $class] = $this->makeCourseAndClass(6.5);
        $teacher = $this->makeUser(2, 'gv@test.local', 'GV A');
        $ta = $this->makeUser(3, 'ta@test.local', 'TA A');
        $sPassViolated = $this->makeUser(4, 's1@test.local', 'HV Dat Vi Pham');
        $sFailGuaranteed = $this->makeUser(4, 's2@test.local', 'HV Khong Dat Dam Bao');
        $sResumed = $this->makeUser(4, 's3@test.local', 'HV Tiep Tuc Hoc');
        $sReserved = $this->makeUser(4, 's4@test.local', 'HV Bao Luo');
        $sCancelled = $this->makeUser(4, 's5@test.local', 'HV Huy');

        $class->users()->attach($teacher->id, ['status' => null]);
        $class->users()->attach($ta->id, ['status' => null]);
        $class->users()->attach($sPassViolated->id, ['status' => ClassMemberStatus::DangHoc->value]);
        $class->users()->attach($sFailGuaranteed->id, ['status' => ClassMemberStatus::DangHoc->value]);
        $class->users()->attach($sResumed->id, [
            'status' => ClassMemberStatus::TiepTucHoc->value,
            'reserved_at' => now()->subDays(15)->toDateString(),
            'resumed_at' => now()->subDays(5)->toDateString(),
        ]);
        $class->users()->attach($sReserved->id, [
            'status' => ClassMemberStatus::BaoLuu->value,
            'reserved_at' => now()->subDays(5)->toDateString(),
        ]);
        $class->users()->attach($sCancelled->id, ['status' => ClassMemberStatus::Huy->value]);

        // 5 sessions: sPassViolated vắng cả 5 buổi -> Không đảm bảo, nhưng điểm CK 7.0 >= 6.5 -> vẫn Đạt
        // sResumed vắng buổi trong thời gian bảo lưu (subDays(10)) -> không tính vắng
        for ($i = 1; $i <= 5; $i++) {
            $session = LessonSession::create([
                'course_class_id' => $class->id,
                'lesson_date' => now()->subDays(16 - $i)->toDateString(),
            ]);
            LessonSession::where('id', $session->id)->update(['attendance_status' => 'Đã điểm danh']);
            Attendance::create(['lesson_session_id' => $session->id, 'user_id' => $sPassViolated->id, 'status' => 'Vắng']);
            Attendance::create(['lesson_session_id' => $session->id, 'user_id' => $sFailGuaranteed->id, 'status' => 'present']);
            Attendance::create([
                'lesson_session_id' => $session->id,
                'user_id' => $sResumed->id,
                'status' => $i === 2 ? 'absent' : 'present', // subDays(14) nằm trong [subDays(15), subDays(5))
            ]);
        }

        LearningResult::create([
            'user_id' => $sPassViolated->id,
            'course_class_id' => $class->id,
            'midterm_grade' => 6.0,
            'final_grade' => 7.0,
            'ck_listening' => 7.0,
            'ck_reading' => 7.0,
            'ck_writing' => 7.0,
            'ck_speaking' => 7.0,
        ]);
        LearningResult::create([
            'user_id' => $sFailGuaranteed->id,
            'course_class_id' => $class->id,
            'midterm_grade' => 6.0,
            'final_grade' => 5.5,
        ]);
        // Tiếp tục học: chỉ có điểm cuối khóa, không có giữa khóa
        LearningResult::create([
            'user_id' => $sResumed->id,
            'course_class_id' => $class->id,
            'midterm_grade' => null,
            'final_grade' => 6.5,
        ]);

        $rows = app(OutputEvaluationService::class)->rows($class);

        $this->assertCount(3, $rows);
        $this->assertNull($rows->firstWhere('user_id', $sReserved->id));
        $this->assertNull($rows->firstWhere('user_id', $sCancelled->id));

        $row1 = $rows->firstWhere('user_id', $sPassViolated->id);
        $this->assertSame(5, $row1->total_absent);
        $this->assertSame(OutputEvaluationService::NOT_GUARANTEED, $row1->guarantee);
        $this->assertSame(OutputEvaluationService::PASSED, $row1->outcome);

        $row2 = $rows->firstWhere('user_id', $sFailGuaranteed->id);
        $this->assertSame(0, $row2->total_absent);
        $this->assertSame(OutputEvaluationService::GUARANTEED, $row2->guarantee);
        $this->assertSame(OutputEvaluationService::FAILED, $row2->outcome);

        $row3 = $rows->firstWhere('user_id', $sResumed->id);
        $this->assertSame(0, $row3->total_absent);
        $this->assertNull($row3->midterm);
        $this->assertSame(OutputEvaluationService::PASSED, $row3->outcome);
    }

    public function test_blocking_reasons_check_attendance_grading_extensions_deadlines_and_scores(): void
    {
        [, $class] = $this->makeCourseAndClass(6.5);
        $teacher = $this->makeUser(2, 'gv2@test.local', 'GV');
        $student = $this->makeUser(4, 'hv2@test.local', 'HV');
        $resumed = $this->makeUser(4, 'hv3@test.local', 'HV TT');

        $class->users()->attach([
            $teacher->id => ['status' => null],
            $student->id => ['status' => ClassMemberStatus::DangHoc->value],
            $resumed->id => ['status' => ClassMemberStatus::TiepTucHoc->value],
        ]);

        $session = LessonSession::create([
            'course_class_id' => $class->id,
            'lesson_date' => now()->subDays(5)->toDateString(),
        ]);

        $assignment = Assignment::create(['title' => 'Test 1', 'user_id' => $teacher->id]);
        $dist = AssignmentDistribution::create([
            'lesson_session_id' => $session->id,
            'assignment_id' => $assignment->id,
            'assignment_type_id' => 1,
            'user_id' => $teacher->id,
            'open_time' => now()->subDays(4),
            'close_time' => now()->subDays(1),
            'max_attempts' => 1,
        ]);

        $submission = Submission::create([
            'assignment_distribution_id' => $dist->id,
            'user_id' => $student->id,
            'submission_time' => now()->subDays(2),
            'status' => 'submitted',
            'attempt_number' => 1,
        ]);

        AssignmentExtension::create([
            'assignment_distribution_id' => $dist->id,
            'user_id' => $resumed->id,
            'reason' => 'Ốm',
            'requested_at' => now()->subDays(2),
            'desired_deadline' => now()->addDay(),
            'status' => AssignmentExtension::PENDING,
        ]);

        $reasons = app(SummaryApprovalService::class)->blockingReasons($class);
        $this->assertContains('Còn buổi học chưa điểm danh', $reasons);
        $this->assertContains('Còn bài nộp chờ chấm', $reasons);
        $this->assertContains('Còn yêu cầu gia hạn chờ duyệt', $reasons);
        $this->assertContains('Còn học viên chưa đủ điểm giữa khóa/cuối khóa', $reasons);

        // Hoàn tất toàn bộ điều kiện (Tiếp tục học chỉ cần điểm cuối khóa)
        LessonSession::where('id', $session->id)->update(['attendance_status' => 'Đã điểm danh']);
        $submission->update(['status' => 'graded', 'total_grade' => 7.0]);
        AssignmentExtension::where('assignment_distribution_id', $dist->id)->update([
            'status' => AssignmentExtension::APPROVED,
            'approved_deadline' => now()->subHours(2),
            'approver_id' => $teacher->id,
            'processed_at' => now()->subDay(),
        ]);
        LearningResult::create([
            'user_id' => $student->id,
            'course_class_id' => $class->id,
            'midterm_grade' => 6.0,
            'final_grade' => 7.0,
        ]);
        LearningResult::create([
            'user_id' => $resumed->id,
            'course_class_id' => $class->id,
            'midterm_grade' => null,
            'final_grade' => 6.5,
        ]);

        $this->assertSame([], app(SummaryApprovalService::class)->blockingReasons($class));
    }

    public function test_ta_teacher_and_student_summary_and_dashboard_workflow(): void
    {
        [, $class] = $this->makeCourseAndClass(6.5);
        $ta = $this->makeUser(3, 'ta_main@test.local', 'TA Main');
        $otherTa = $this->makeUser(3, 'ta_other@test.local', 'TA Other');
        $teacher = $this->makeUser(2, 'gv_main@test.local', 'GV Main');
        $otherTeacher = $this->makeUser(2, 'gv_other@test.local', 'GV Other');
        $studentPass = $this->makeUser(4, 'hv_pass@test.local', 'HV Pass');
        $studentFail = $this->makeUser(4, 'hv_fail@test.local', 'HV Fail');
        $studentReserved = $this->makeUser(4, 'hv_res@test.local', 'HV Reserved');

        $class->users()->attach([
            $ta->id => ['status' => null],
            $teacher->id => ['status' => null],
            $studentPass->id => ['status' => ClassMemberStatus::DangHoc->value],
            $studentFail->id => ['status' => ClassMemberStatus::TiepTucHoc->value],
            $studentReserved->id => ['status' => ClassMemberStatus::BaoLuu->value],
        ]);

        $session = LessonSession::create([
            'course_class_id' => $class->id,
            'lesson_date' => now()->subDays(3)->toDateString(),
        ]);
        LessonSession::where('id', $session->id)->update(['attendance_status' => 'Đã điểm danh']);

        LearningResult::create([
            'user_id' => $studentPass->id,
            'course_class_id' => $class->id,
            'gk_listening' => 6.0, 'gk_reading' => 6.0, 'gk_writing' => 6.0, 'gk_speaking' => 6.0,
            'midterm_grade' => 6.0,
            'ck_listening' => 7.0, 'ck_reading' => 7.0, 'ck_writing' => 6.5, 'ck_speaking' => 6.5,
            'final_grade' => 7.0,
        ]);
        LearningResult::create([
            'user_id' => $studentFail->id,
            'course_class_id' => $class->id,
            'midterm_grade' => null,
            'ck_listening' => 5.5, 'ck_reading' => 5.5, 'ck_writing' => 5.5, 'ck_speaking' => 5.5,
            'final_grade' => 5.5,
        ]);

        // Unassigned TA & Teacher bị chặn 403
        $this->actingAs($otherTa)->get(route('ta.classes.summary', $class))->assertForbidden();
        $this->actingAs($otherTeacher)->get(route('teacher.classroom.summary', $class))->assertForbidden();

        // Bảo lưu bị chặn bởi class.access:view
        $this->actingAs($studentReserved)
            ->get(route('student.classes.summary', $class))
            ->assertRedirect(route('student.dashboard'));

        // Trước khi phê duyệt: TA & GV xem được bảng, Dashboard bị chặn; GV không thấy nút Phê duyệt
        $this->actingAs($ta)->get(route('ta.classes.summary', $class))
            ->assertOk()
            ->assertSee('Phê duyệt');
        $this->actingAs($ta)->get(route('ta.classes.summary.dashboard', $class))
            ->assertRedirect(route('ta.classes.summary', $class));

        $this->actingAs($teacher)->get(route('teacher.classroom.summary', $class))
            ->assertOk()
            ->assertDontSee(route('ta.classes.summary.approve', $class));
        $this->actingAs($teacher)->get(route('teacher.classroom.summary.dashboard', $class))
            ->assertRedirect(route('teacher.classroom.summary', $class));

        // Học viên trước khi duyệt: vẫn xem được dữ liệu hiện có, không thấy nút Xem Dashboard cá nhân
        $this->actingAs($studentPass)->get(route('student.classes.summary', $class))
            ->assertOk()
            ->assertSee('7.0')
            ->assertDontSee('Xem Dashboard học tập cá nhân');
        $this->actingAs($studentPass)->get(route('student.classes.summary.dashboard', $class))
            ->assertRedirect(route('student.classes.summary', $class));

        // TA phê duyệt tổng kết
        $this->actingAs($ta)
            ->post(route('ta.classes.summary.approve', $class))
            ->assertRedirect();

        $class->refresh();
        $this->assertSame(config('lms.class_status_ended'), $class->status);

        $this->assertDatabaseHas('class_user', [
            'course_class_id' => $class->id,
            'user_id' => $studentPass->id,
            'status' => ClassMemberStatus::HoanThanh->value,
        ]);
        $this->assertDatabaseHas('class_user', [
            'course_class_id' => $class->id,
            'user_id' => $studentFail->id,
            'status' => ClassMemberStatus::KhongHoanThanh->value,
        ]);
        $this->assertDatabaseHas('class_user', [
            'course_class_id' => $class->id,
            'user_id' => $studentReserved->id,
            'status' => ClassMemberStatus::BaoLuu->value,
        ]);
        $this->assertDatabaseHas('learning_results', [
            'course_class_id' => $class->id,
            'user_id' => $studentPass->id,
            'outcome' => OutputEvaluationService::PASSED,
            'approval_status' => 'Đã duyệt',
            'approver_id' => $ta->id,
        ]);
        $this->assertDatabaseHas('notification_recipients', ['user_id' => $studentPass->id]);
        $this->assertDatabaseHas('notification_recipients', ['user_id' => $studentFail->id]);

        // Sau khi phê duyệt: TA, GV, HV đều truy cập được Dashboard tương ứng
        $this->actingAs($ta)->get(route('ta.classes.summary.dashboard', $class))
            ->assertOk()
            ->assertSee('pieChartOutcome')
            ->assertSee('pieChartGuarantee')
            ->assertSee('barChartViolations')
            ->assertSee('lineChartScores');

        $this->actingAs($teacher)->get(route('teacher.classroom.summary.dashboard', $class))
            ->assertOk()
            ->assertSee('DASHBOARD TỔNG HỢP KẾT QUẢ HỌC TẬP');

        $this->actingAs($studentPass)->get(route('student.classes.summary', $class))
            ->assertOk()
            ->assertSee('Xem Dashboard học tập cá nhân');
        $this->actingAs($studentPass)->get(route('student.classes.summary.dashboard', $class))
            ->assertOk()
            ->assertSee('studentSkillsChart')
            ->assertSee('studentDisciplineChart');

        // Khóa chỉnh sửa điểm bài nộp sau khi lớp đã kết thúc
        $assignment = Assignment::create(['title' => 'HW', 'user_id' => $teacher->id]);
        $dist = AssignmentDistribution::create([
            'lesson_session_id' => $session->id,
            'assignment_id' => $assignment->id,
            'assignment_type_id' => 1,
            'user_id' => $teacher->id,
            'open_time' => now()->subDays(5),
            'close_time' => now()->subDays(2),
            'max_attempts' => 1,
        ]);
        $sub = Submission::create([
            'assignment_distribution_id' => $dist->id,
            'user_id' => $studentPass->id,
            'submission_time' => now()->subDays(3),
            'status' => 'graded',
            'total_grade' => 7.0,
            'attempt_number' => 1,
        ]);

        $this->actingAs($teacher)
            ->post(route('teacher.submissions.post_grade', [$class, $sub]), ['teacher_comment' => 'Sua'])
            ->assertSessionHas('error');
    }
}
