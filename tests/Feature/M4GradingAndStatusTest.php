<?php

namespace Tests\Feature;

use App\Enums\ClassMemberStatus;
use App\Models\AnswerSpeaking;
use App\Models\AnswerWriting;
use App\Models\Assignment;
use App\Models\AssignmentDistribution;
use App\Models\AssignmentExtension;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Feedback;
use App\Models\LessonSession;
use App\Models\Passage;
use App\Models\Question;
use App\Models\Submission;
use App\Models\SubmissionStatus;
use App\Models\User;
use App\Services\AssignmentStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class M4GradingAndStatusTest extends TestCase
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

    private function makeUser(int $roleId, string $email, string $name = 'User'): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => 'password123',
            'role_id' => $roleId,
            'status' => User::STATUS_ACTIVE,
        ]);
    }

    private function makeClass(): array
    {
        $course = Course::create(['name' => 'IELTS 6.5']);
        $course->output_overall = 6.5;
        $course->save();

        $class = CourseClass::create([
            'class_name' => 'IELTS-2113',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'room' => 'P203',
            'status' => config('lms.class_status_running'),
            'course_id' => $course->id,
        ]);

        $teacher = $this->makeUser(2, 'gv_2113@test.local', 'GV Chinh');
        $otherTeacher = $this->makeUser(2, 'gv_other_2113@test.local', 'GV Khac');
        $student = $this->makeUser(4, 'hv_2113@test.local', 'HV A');

        $class->users()->attach($teacher->id, ['status' => null]);
        $class->users()->attach($student->id, ['status' => ClassMemberStatus::DangHoc->value]);

        $session = LessonSession::create([
            'course_class_id' => $class->id,
            'lesson_date' => now()->subDays(3)->toDateString(),
        ]);

        return [$class, $session, $teacher, $otherTeacher, $student];
    }

    public function test_teacher_grading_validation_history_notifications_and_audio(): void
    {
        Storage::fake('local');
        [$class, $session, $teacher, $otherTeacher, $student] = $this->makeClass();

        $assignment = Assignment::create(['title' => 'IELTS Full Writing & Speaking', 'user_id' => $teacher->id]);
        $pWrite = Passage::create([
            'order_number' => 1, 'section' => 'Task 2', 'content' => 'Topic essay',
            'assignment_id' => $assignment->id, 'skill_id' => 3,
        ]);
        $pSpeak = Passage::create([
            'order_number' => 2, 'section' => 'Part 2', 'content' => 'Topic speak',
            'assignment_id' => $assignment->id, 'skill_id' => 4,
        ]);
        $qWrite = Question::create([
            'passage_id' => $pWrite->id, 'assignment_id' => $assignment->id, 'skill_id' => 3,
            'question_number' => 1, 'question_type' => 'writing', 'question_text' => 'Write essay', 'points' => 5,
        ]);
        $qSpeak = Question::create([
            'passage_id' => $pSpeak->id, 'assignment_id' => $assignment->id, 'skill_id' => 4,
            'question_number' => 2, 'question_type' => 'speaking', 'question_text' => 'Speak', 'points' => 5,
            'max_recording_time' => 120,
        ]);

        $dist = AssignmentDistribution::create([
            'lesson_session_id' => $session->id,
            'assignment_id' => $assignment->id,
            'assignment_type_id' => 1,
            'user_id' => $teacher->id,
            'duration_minutes' => 60,
            'open_time' => now()->subDays(2),
            'close_time' => now()->subHour(),
            'max_attempts' => 1,
        ]);

        $audioPath = UploadedFile::fake()->create('speak.mp3', 50, 'audio/mpeg')->store('submissions/speaking', 'local');

        $sub = Submission::create([
            'assignment_distribution_id' => $dist->id,
            'user_id' => $student->id,
            'submission_time' => now()->subHours(2),
            'submit_method' => 'Học viên nộp',
            'listening_grade' => 7.0,
            'reading_grade' => 7.5,
            'status' => 'submitted',
            'attempt_number' => 1,
        ]);

        $ansWrite = AnswerWriting::create([
            'submission_id' => $sub->id,
            'question_id' => $qWrite->id,
            'essay_content' => 'Essay content sample',
            'word_count' => 3,
        ]);
        $ansSpeak = AnswerSpeaking::create([
            'submission_id' => $sub->id,
            'question_id' => $qSpeak->id,
            'audio_file_path' => $audioPath,
        ]);

        Feedback::create([
            'submission_id' => $sub->id,
            'user_id' => $student->id,
            'content' => 'Thầy chấm giúp em ạ',
        ]);

        // Giáo viên không phụ trách lớp bị chặn 403
        $this->actingAs($otherTeacher)->get(route('teacher.submissions.index', [$class, $dist]))->assertForbidden();
        $this->actingAs($otherTeacher)->get(route('teacher.submissions.grade', [$class, $sub]))->assertForbidden();

        // Giáo viên phụ trách xem danh sách, giao diện chấm và stream audio Speaking trên local disk
        $this->actingAs($teacher)->get(route('teacher.submissions.index', [$class, $dist]))
            ->assertOk()
            ->assertSee('HV A')
            ->assertSee('Chờ chấm');
        $this->actingAs($teacher)->get(route('teacher.submissions.grade', [$class, $sub]))->assertOk();
        $this->actingAs($teacher)->get(route('teacher.submissions.speaking_audio', [$class, $sub, $ansSpeak]))->assertOk();

        // Ngoại lệ 10.1: Điểm vượt > 9 hoặc thiếu câu Speaking -> báo lỗi từng câu và giữ nguyên 'submitted'
        $this->actingAs($teacher)->post(route('teacher.submissions.post_grade', [$class, $sub]), [
            'writing_scores' => [$ansWrite->id => 9.5],
            'speaking_scores' => [$ansSpeak->id => ''],
        ])->assertSessionHasErrors(["writing_scores.{$ansWrite->id}", "speaking_scores.{$ansSpeak->id}"]);

        $sub->refresh();
        $this->assertSame('submitted', $sub->status);

        // Chấm hợp lệ: L=7.0, R=7.5, W=6.5, S=7.0 -> avg = 7.0 -> Overall = 7.0
        $this->actingAs($teacher)->post(route('teacher.submissions.post_grade', [$class, $sub]), [
            'writing_scores' => [$ansWrite->id => 6.5],
            'speaking_scores' => [$ansSpeak->id => 7.0],
            'teacher_comment' => 'Phát âm tốt, ý rõ ràng.',
        ])->assertRedirect(route('teacher.submissions.index', [$class, $dist]))
          ->assertSessionHas('success');

        $sub->refresh();
        $this->assertSame('graded', $sub->status);
        $this->assertEquals(6.5, $sub->writing_grade);
        $this->assertEquals(7.0, $sub->speaking_grade);
        $this->assertEquals(7.0, $sub->total_grade);
        $this->assertSame('Phát âm tốt, ý rõ ràng.', $sub->teacher_comment);

        // Có lịch sử chấm câu Writing & Speaking
        $this->assertDatabaseHas('grade_histories', [
            'submission_id' => $sub->id,
            'question_id' => $qWrite->id,
            'new_grade' => 6.5,
        ]);
        $this->assertDatabaseHas('grade_histories', [
            'submission_id' => $sub->id,
            'question_id' => $qSpeak->id,
            'new_grade' => 7.0,
        ]);

        // Cập nhật trạng thái Đủ bài vì hạn đã qua và điểm > 0
        $this->assertDatabaseHas('submission_statuses', [
            'assignment_distribution_id' => $dist->id,
            'user_id' => $student->id,
            'status' => SubmissionStatus::ENOUGH,
        ]);

        // Gửi thông báo có điểm + nhận xét tới học viên
        $this->assertDatabaseHas('notification_recipients', ['user_id' => $student->id]);
        $notif = DB::table('notifications')->where('type', 'grade_updated')->latest('id')->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString('7.0', $notif->content);
        $this->assertStringContainsString('Phát âm tốt', $notif->content);

        // Chấm lại: ghi nhận old_grade -> new_grade
        $this->actingAs($teacher)->post(route('teacher.submissions.post_grade', [$class, $sub]), [
            'writing_scores' => [$ansWrite->id => 7.5],
            'speaking_scores' => [$ansSpeak->id => 7.5],
            'teacher_comment' => 'Cập nhật lại điểm.',
        ])->assertRedirect();

        $this->assertDatabaseHas('grade_histories', [
            'submission_id' => $sub->id,
            'question_id' => $qWrite->id,
            'old_grade' => 6.5,
            'new_grade' => 7.5,
        ]);
    }

    public function test_overdue_evaluation_warnings_reservation_and_pending_extension(): void
    {
        [$class, $session, $teacher, , $student] = $this->makeClass();
        $resumedStudent = $this->makeUser(4, 'hv_resumed_2113@test.local', 'HV Resumed');
        $class->users()->attach($resumedStudent->id, [
            'status' => ClassMemberStatus::TiepTucHoc->value,
            'reserved_at' => now()->subDays(10)->toDateString(),
            'resumed_at' => now()->subDays(2)->toDateString(),
        ]);

        $assignment = Assignment::create(['title' => 'HW', 'user_id' => $teacher->id]);

        // Tạo 9 lượt quá hạn cho student để test cảnh báo mức 1 (7-8) và mức 2 (> 8),
        // kèm 1 lượt đang chờ duyệt gia hạn (tạm hoãn) và 1 lượt của HV bảo lưu (bỏ qua).
        $dists = [];
        for ($i = 1; $i <= 10; $i++) {
            $dists[$i] = AssignmentDistribution::create([
                'lesson_session_id' => $session->id,
                'assignment_id' => $assignment->id,
                'assignment_type_id' => ($i % 2) + 1, // tính cả về nhà (1) và trên lớp (2)
                'user_id' => $teacher->id,
                'duration_minutes' => 30,
                'open_time' => now()->subDays(8),
                'close_time' => now()->subDays(5), // nằm trong khoảng bảo lưu [subDays(10), subDays(2)) của resumedStudent
                'max_attempts' => 1,
            ]);
        }

        // Lượt 10 đang chờ gia hạn cho student -> tạm hoãn không tính thiếu
        AssignmentExtension::create([
            'assignment_distribution_id' => $dists[10]->id,
            'user_id' => $student->id,
            'reason' => 'Xin hoãn',
            'requested_at' => now()->subDays(6),
            'desired_deadline' => now()->addDay(),
            'status' => AssignmentExtension::PENDING,
        ]);

        // Lượt 1 của resumedStudent đã qua hạn sau khi quay lại (subDay), không nộp -> chỉ thiếu 1 bài (bỏ qua 10 bài trong bảo lưu? Lượt 1 cũng ở subDays(5) nên đổi close_time của lượt 1 sang subDay để test)
        $dists[1]->update(['close_time' => now()->subDay()]);
        // Lượt 1 của student nộp muộn trong hạn gia hạn hợp lệ với điểm 6.0 -> tính Đủ bài!
        AssignmentExtension::create([
            'assignment_distribution_id' => $dists[1]->id,
            'user_id' => $student->id,
            'reason' => 'Gia hạn hợp lệ',
            'requested_at' => now()->subDays(3),
            'desired_deadline' => now()->subHours(2),
            'approved_deadline' => now()->subHours(2),
            'status' => AssignmentExtension::APPROVED,
            'approver_id' => $teacher->id,
            'processed_at' => now()->subDay(),
        ]);
        Submission::create([
            'assignment_distribution_id' => $dists[1]->id,
            'user_id' => $student->id,
            'submission_time' => now()->subHours(3),
            'submit_method' => 'Học viên nộp',
            'total_grade' => 6.0,
            'status' => 'graded',
            'attempt_number' => 1,
        ]);

        // Kết quả kỳ vọng cho student: lượt 1 = Đủ bài (6.0), lượt 2..9 = Thiếu bài (8 bài -> mức 1), lượt 10 = bỏ qua (pending)
        $statusService = app(AssignmentStatusService::class);
        $statusService->processOverdue();

        $this->assertSame(8, $statusService->missingCount($class, $student->id));
        $this->assertDatabaseHas('submission_statuses', [
            'assignment_distribution_id' => $dists[1]->id,
            'user_id' => $student->id,
            'status' => SubmissionStatus::ENOUGH,
        ]);
        $this->assertDatabaseMissing('submission_statuses', [
            'assignment_distribution_id' => $dists[10]->id,
            'user_id' => $student->id,
        ]);

        // Cảnh báo mức 1 đã gửi (8 bài)
        $this->assertDatabaseHas('notifications', [
            'type' => 'missing_assignment_warning_level_1',
        ]);

        // HV quay lại lớp: 9 lượt trong bảo lưu (dists[2..10]) được bỏ qua, chỉ tính dists[1] -> thiếu 1 bài
        $this->assertSame(1, $statusService->missingCount($class, $resumedStudent->id));

        // Khi lượt 10 bị từ chối gia hạn (hạn cũ đã qua) -> tự nộp trắng & nâng tổng thiếu của student lên 9 -> gửi cảnh báo mức 2
        AssignmentExtension::where('assignment_distribution_id', $dists[10]->id)
            ->where('user_id', $student->id)
            ->update(['status' => AssignmentExtension::REJECTED, 'reject_reason' => 'Không hợp lệ', 'processed_at' => now()]);

        $statusService->submitBlankIfMissing($dists[10], $student->id);
        $statusService->evaluate($dists[10], $student->id);

        $this->assertSame(9, $statusService->missingCount($class, $student->id));
        $this->assertDatabaseHas('notifications', [
            'type' => 'missing_assignment_warning_level_2',
        ]);
    }
}
