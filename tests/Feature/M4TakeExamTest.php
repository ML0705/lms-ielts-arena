<?php

namespace Tests\Feature;

use App\Enums\ClassMemberStatus;
use App\Models\Assignment;
use App\Models\AssignmentDistribution;
use App\Models\AssignmentExtension;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\LessonSession;
use App\Models\Passage;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use App\Services\AssignmentStatusService;
use App\Services\StudentExamService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class M4TakeExamTest extends TestCase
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

    private function makeClassWithUsers(): array
    {
        $course = Course::create([
            'name' => 'IELTS 6.5',
            'target_listening' => 6.5,
            'target_reading' => 6.5,
            'target_writing' => 6.5,
            'target_speaking' => 6.5,
        ]);
        $course->output_overall = 6.5;
        $course->save();

        $class = CourseClass::create([
            'class_name' => 'IELTS-2112',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'room' => 'P101',
            'status' => config('lms.class_status_running'),
            'course_id' => $course->id,
        ]);

        $teacher = $this->makeUser(2, 'gv_2112@test.local', 'GV');
        $student = $this->makeUser(4, 'hv_2112@test.local', 'HV Active');
        $reserved = $this->makeUser(4, 'hv_res_2112@test.local', 'HV Bao Luu');
        $locked = $this->makeUser(4, 'hv_lock_2112@test.local', 'HV Locked', User::STATUS_INACTIVE);
        $finished = $this->makeUser(4, 'hv_fin_2112@test.local', 'HV Finished', User::STATUS_INACTIVE);

        $class->users()->attach($teacher->id, ['status' => null]);
        $class->users()->attach($student->id, ['status' => ClassMemberStatus::DangHoc->value]);
        $class->users()->attach($reserved->id, ['status' => ClassMemberStatus::BaoLuu->value]);
        $class->users()->attach($locked->id, ['status' => ClassMemberStatus::DangHoc->value]);
        $class->users()->attach($finished->id, ['status' => ClassMemberStatus::HoanThanh->value]);

        $session = LessonSession::create([
            'course_class_id' => $class->id,
            'lesson_date' => now()->subDays(2)->toDateString(),
        ]);

        return [$class, $session, $teacher, $student, $reserved, $locked, $finished];
    }

    public function test_access_control_and_timer_clamped_to_student_deadline(): void
    {
        [$class, $session, $teacher, $student, $reserved, $locked, $finished] = $this->makeClassWithUsers();

        $assignment = Assignment::create(['title' => 'Reading & Listening Test', 'user_id' => $teacher->id]);
        $passage = Passage::create([
            'order_number' => 1,
            'section' => 'Passage 1',
            'title' => 'Global Warming',
            'content' => 'CO2 emissions cause global warming.',
            'assignment_id' => $assignment->id,
            'skill_id' => 2,
        ]);
        $q1 = Question::create([
            'passage_id' => $passage->id,
            'assignment_id' => $assignment->id,
            'skill_id' => 2,
            'question_number' => 1,
            'question_type' => 'dung_sai',
            'question_text' => 'CO2 causes global warming.',
            'points' => 2.0,
        ]);
        $q1->options()->createMany([
            ['option_letter' => 'A', 'option_content' => 'True', 'is_correct' => true],
            ['option_letter' => 'B', 'option_content' => 'False', 'is_correct' => false],
        ]);

        // Hạn chung còn ~10 phút nhưng thời gian làm bài là 60 phút -> đồng hồ <= 10 phút
        $dist = AssignmentDistribution::create([
            'lesson_session_id' => $session->id,
            'assignment_id' => $assignment->id,
            'assignment_type_id' => 1,
            'user_id' => $teacher->id,
            'duration_minutes' => 60,
            'open_time' => now()->subHour(),
            'close_time' => now()->addMinutes(10),
            'max_attempts' => 1,
        ]);

        // Bảo lưu & Tài khoản khóa đang học bị chặn vào lớp
        $this->actingAs($reserved)->get(route('student.classes.show', $class))->assertRedirect(route('student.dashboard'));
        $this->actingAs($locked)->get(route('student.classes.assignments.take', [$class, $dist]))->assertRedirect(route('student.dashboard'));

        // Tài khoản khóa đã Hoàn thành chỉ xem (detail OK, take bị chặn)
        $this->actingAs($finished)->get(route('student.classes.assignments.detail', [$class, $dist]))
            ->assertOk()
            ->assertDontSee('LÀM BÀI');
        $this->actingAs($finished)->get(route('student.classes.assignments.take', [$class, $dist]))
            ->assertRedirect(route('student.dashboard'));

        // Học viên Đang học xem danh sách, chi tiết và mở trang làm bài theo đoạn văn
        $this->actingAs($student)->get(route('student.classes.show', $class))
            ->assertOk()
            ->assertSee('Reading & Listening Test');
        $this->actingAs($student)->get(route('student.classes.assignments.detail', [$class, $dist]))
            ->assertOk()
            ->assertSee('LÀM BÀI');

        $response = $this->actingAs($student)->get(route('student.classes.assignments.take', [$class, $dist]));
        $response->assertOk()
            ->assertSee('Global Warming')
            ->assertSee('CO2 emissions cause global warming.');

        $remainingSeconds = $response->viewData('remainingSeconds');
        $this->assertNotNull($remainingSeconds);
        $this->assertLessThanOrEqual(600, $remainingSeconds);
        $this->assertGreaterThan(500, $remainingSeconds);

        $this->assertDatabaseHas('submissions', [
            'assignment_distribution_id' => $dist->id,
            'user_id' => $student->id,
            'status' => 'Đang làm',
            'submission_time' => null,
        ]);
    }

    public function test_auto_grading_by_points_and_manual_or_auto_submit_methods(): void
    {
        [$class, $session, $teacher, $student] = $this->makeClassWithUsers();

        $assignment = Assignment::create(['title' => 'Auto Graded Quiz', 'user_id' => $teacher->id]);
        $pRead = Passage::create([
            'order_number' => 1,
            'section' => 'Passage 1',
            'content' => 'Reading text',
            'assignment_id' => $assignment->id,
            'skill_id' => 2,
        ]);
        $pList = Passage::create([
            'order_number' => 2,
            'section' => 'Part 1',
            'file_path' => 'https://example.com/audio.mp3',
            'assignment_id' => $assignment->id,
            'skill_id' => 1,
        ]);

        // Reading: 2 câu (1 câu 3 điểm đúng, 1 câu 1 điểm sai -> 3/4 * 9 = 6.75 -> làm tròn 7.0)
        $qRead1 = Question::create([
            'passage_id' => $pRead->id, 'assignment_id' => $assignment->id, 'skill_id' => 2,
            'question_number' => 1, 'question_type' => 'trac_nghiem', 'question_text' => 'Q1', 'points' => 3.0,
        ]);
        $qRead1Right = $qRead1->options()->create(['option_letter' => 'A', 'option_content' => 'Right', 'is_correct' => true]);
        $qRead1->options()->create(['option_letter' => 'B', 'option_content' => 'Wrong', 'is_correct' => false]);

        $qRead2 = Question::create([
            'passage_id' => $pRead->id, 'assignment_id' => $assignment->id, 'skill_id' => 2,
            'question_number' => 2, 'question_type' => 'dung_sai', 'question_text' => 'Q2', 'points' => 1.0,
        ]);
        $qRead2->options()->create(['option_letter' => 'A', 'option_content' => 'True', 'is_correct' => true]);
        $qRead2Wrong = $qRead2->options()->create(['option_letter' => 'B', 'option_content' => 'False', 'is_correct' => false]);

        // Listening: 1 câu điền từ đúng (2.0/2.0 * 9 = 9.0)
        $qList = Question::create([
            'passage_id' => $pList->id, 'assignment_id' => $assignment->id, 'skill_id' => 1,
            'question_number' => 3, 'question_type' => 'dien_tu', 'question_text' => 'Fill [1]', 'points' => 2.0,
        ]);
        $qList->keywords()->create(['blank_order' => 1, 'correct_keyword' => 'October']);

        $dist = AssignmentDistribution::create([
            'lesson_session_id' => $session->id,
            'assignment_id' => $assignment->id,
            'assignment_type_id' => 2,
            'user_id' => $teacher->id,
            'duration_minutes' => 30,
            'open_time' => now()->subHour(),
            'close_time' => now()->addHour(),
            'max_attempts' => 2,
        ]);

        // Lượt 1: Nộp thủ công
        $takeRes = $this->actingAs($student)->get(route('student.classes.assignments.take', [$class, $dist]));
        $sub1 = $takeRes->viewData('submission');

        $this->actingAs($student)->post(route('student.classes.assignments.submit', [$class, $dist]), [
            'submission_id' => $sub1->id,
            'submit_method' => StudentExamService::SUBMIT_MANUAL,
            'answers' => [
                $qRead1->id => $qRead1Right->id,
                $qRead2->id => $qRead2Wrong->id,
            ],
            'answers_blank' => [
                $qList->id => [1 => 'october'],
            ],
        ])->assertRedirect(route('student.classes.assignments.detail', [$class, $dist]))
          ->assertSessionHas('success');

        $sub1->refresh();
        $this->assertNotNull($sub1->submission_time);
        $this->assertSame(StudentExamService::SUBMIT_MANUAL, $sub1->submit_method);
        $this->assertSame('graded', $sub1->status);
        $this->assertEquals(7.0, $sub1->reading_grade);
        $this->assertEquals(9.0, $sub1->listening_grade);
        $this->assertEquals(8.0, $sub1->total_grade);

        // Trước khi hết hạn không xem được chi tiết bài làm
        $this->actingAs($student)
            ->get(route('student.classes.assignments.submissions.show', [$class, $dist, $sub1]))
            ->assertRedirect(route('student.classes.assignments.detail', [$class, $dist]));

        // Lượt 2: Tự động nộp khi thoát màn hình
        $takeRes2 = $this->actingAs($student)->get(route('student.classes.assignments.take', [$class, $dist]));
        $sub2 = $takeRes2->viewData('submission');

        $this->actingAs($student)->post(route('student.classes.assignments.submit', [$class, $dist]), [
            'submission_id' => $sub2->id,
            'submit_method' => StudentExamService::SUBMIT_EXIT,
        ])->assertRedirect(route('student.classes.assignments.detail', [$class, $dist]));

        $sub2->refresh();
        $this->assertSame(StudentExamService::SUBMIT_EXIT, $sub2->submit_method);
        $this->assertSame(2, $sub2->attempt_number);

        // Hết 2/2 lượt: không mở được lượt thứ 3
        $this->actingAs($student)->get(route('student.classes.assignments.take', [$class, $dist]))
            ->assertRedirect(route('student.classes.assignments.detail', [$class, $dist]))
            ->assertSessionHas('error');
    }

    public function test_writing_speaking_and_extension_deadline_and_overdue_blank_submission(): void
    {
        Storage::fake('local');
        [$class, $session, $teacher, $student] = $this->makeClassWithUsers();

        $assignment = Assignment::create(['title' => 'Writing & Speaking', 'user_id' => $teacher->id]);
        $pWrite = Passage::create([
            'order_number' => 1, 'section' => 'Task 2', 'content' => 'Essay topic',
            'assignment_id' => $assignment->id, 'skill_id' => 3,
        ]);
        $pSpeak = Passage::create([
            'order_number' => 2, 'section' => 'Part 2', 'content' => 'Cue card',
            'assignment_id' => $assignment->id, 'skill_id' => 4,
        ]);
        $qWrite = Question::create([
            'passage_id' => $pWrite->id, 'assignment_id' => $assignment->id, 'skill_id' => 3,
            'question_number' => 1, 'question_type' => 'writing', 'question_text' => 'Write essay', 'points' => 5.0,
        ]);
        $qSpeak = Question::create([
            'passage_id' => $pSpeak->id, 'assignment_id' => $assignment->id, 'skill_id' => 4,
            'question_number' => 2, 'question_type' => 'speaking', 'question_text' => 'Speak 2 min', 'points' => 5.0,
            'max_recording_time' => 120,
        ]);

        // Đã qua hạn chung nhưng được duyệt gia hạn đến tương lai -> vẫn được làm bài
        $dist = AssignmentDistribution::create([
            'lesson_session_id' => $session->id,
            'assignment_id' => $assignment->id,
            'assignment_type_id' => 1,
            'user_id' => $teacher->id,
            'duration_minutes' => 45,
            'open_time' => now()->subDays(3),
            'close_time' => now()->subHour(),
            'max_attempts' => 1,
        ]);

        AssignmentExtension::create([
            'assignment_distribution_id' => $dist->id,
            'user_id' => $student->id,
            'reason' => 'Xin gia hạn',
            'requested_at' => now()->subDay(),
            'desired_deadline' => now()->addHours(2),
            'approved_deadline' => now()->addHours(2),
            'status' => AssignmentExtension::APPROVED,
            'approver_id' => $teacher->id,
            'processed_at' => now()->subHours(2),
        ]);

        $this->actingAs($student)->get(route('student.classes.assignments.detail', [$class, $dist]))
            ->assertOk()
            ->assertSee('Đã gia hạn')
            ->assertSee('LÀM BÀI');

        $audioFile = UploadedFile::fake()->create('answer.mp3', 100, 'audio/mpeg');
        $this->actingAs($student)->post(route('student.classes.assignments.submit', [$class, $dist]), [
            'submit_method' => StudentExamService::SUBMIT_TIMEOUT,
            'answers_writing' => [$qWrite->id => 'This is my essay with eight words total.'],
            'answers_speaking' => [$qSpeak->id => $audioFile],
        ])->assertRedirect(route('student.classes.assignments.detail', [$class, $dist]));

        $sub = Submission::where('assignment_distribution_id', $dist->id)->where('user_id', $student->id)->firstOrFail();
        $this->assertSame('submitted', $sub->status);
        $this->assertNull($sub->total_grade);
        $this->assertSame(StudentExamService::SUBMIT_TIMEOUT, $sub->submit_method);
        $this->assertDatabaseHas('answers_writing', ['submission_id' => $sub->id, 'word_count' => 8]);

        $speakingRow = DB::table('answers_speaking')->where('submission_id', $sub->id)->first();
        $this->assertNotEmpty($speakingRow->audio_file_path);
        Storage::disk('local')->assertExists($speakingRow->audio_file_path);

        // Kiểm tra tự nộp bài trắng quá hạn cho học viên chưa nộp khác
        $otherStudent = $this->makeUser(4, 'hv_overdue@test.local', 'HV Overdue');
        $class->users()->attach($otherStudent->id, ['status' => ClassMemberStatus::DangHoc->value]);

        app(AssignmentStatusService::class)->processOverdue();
        $this->assertDatabaseHas('submissions', [
            'assignment_distribution_id' => $dist->id,
            'user_id' => $otherStudent->id,
            'submit_method' => 'Tự động - quá hạn',
            'total_grade' => 0,
        ]);
    }
}
