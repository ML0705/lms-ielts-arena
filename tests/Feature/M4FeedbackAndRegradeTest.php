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
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class M4FeedbackAndRegradeTest extends TestCase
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

    public function test_reveal_answers_guard_feedback_chat_and_regrade_flow(): void
    {
        $course = Course::create(['name' => 'IELTS 6.5']);
        $course->output_overall = 6.5;
        $course->save();

        $class = CourseClass::create([
            'class_name' => 'IELTS-2114',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'room' => 'P204',
            'status' => config('lms.class_status_running'),
            'course_id' => $course->id,
        ]);

        $teacher = $this->makeUser(2, 'gv_2114@test.local', 'GV A');
        $otherTeacher = $this->makeUser(2, 'gv_other_2114@test.local', 'GV B');
        $student = $this->makeUser(4, 'hv_2114@test.local', 'HV A');
        $peerStudent = $this->makeUser(4, 'hv_peer_2114@test.local', 'HV Peer');

        $class->users()->attach($teacher->id, ['status' => null]);
        $class->users()->attach($student->id, ['status' => ClassMemberStatus::DangHoc->value]);
        $class->users()->attach($peerStudent->id, ['status' => ClassMemberStatus::DangHoc->value]);

        $session = LessonSession::create([
            'course_class_id' => $class->id,
            'lesson_date' => now()->subDays(3)->toDateString(),
        ]);

        $assignment = Assignment::create(['title' => 'Essay & Speaking', 'user_id' => $teacher->id]);
        $pWrite = Passage::create([
            'order_number' => 1, 'section' => 'Task 2', 'content' => 'Essay prompt',
            'assignment_id' => $assignment->id, 'skill_id' => 3,
        ]);
        $pSpeak = Passage::create([
            'order_number' => 2, 'section' => 'Part 2', 'content' => 'Speaking prompt',
            'assignment_id' => $assignment->id, 'skill_id' => 4,
        ]);
        $qWrite = Question::create([
            'passage_id' => $pWrite->id, 'assignment_id' => $assignment->id, 'skill_id' => 3,
            'question_number' => 1, 'question_type' => 'writing', 'question_text' => 'Write essay', 'points' => 5,
        ]);
        $qSpeak = Question::create([
            'passage_id' => $pSpeak->id, 'assignment_id' => $assignment->id, 'skill_id' => 4,
            'question_number' => 2, 'question_type' => 'speaking', 'question_text' => 'Speak', 'points' => 5,
        ]);

        // Hạn chung đã qua nhưng peerStudent được gia hạn tới tương lai -> canRevealAnswers = false
        $dist = AssignmentDistribution::create([
            'lesson_session_id' => $session->id,
            'assignment_id' => $assignment->id,
            'assignment_type_id' => 1,
            'user_id' => $teacher->id,
            'duration_minutes' => 60,
            'open_time' => now()->subDays(3),
            'close_time' => now()->subDay(),
            'max_attempts' => 1,
        ]);

        $ext = AssignmentExtension::create([
            'assignment_distribution_id' => $dist->id,
            'user_id' => $peerStudent->id,
            'reason' => 'Xin gia hạn',
            'requested_at' => now()->subDays(2),
            'desired_deadline' => now()->addHours(5),
            'approved_deadline' => now()->addHours(5),
            'status' => AssignmentExtension::APPROVED,
            'approver_id' => $teacher->id,
            'processed_at' => now()->subDay(),
        ]);

        $sub = Submission::create([
            'assignment_distribution_id' => $dist->id,
            'user_id' => $student->id,
            'submission_time' => now()->subDays(2),
            'submit_method' => 'Học viên nộp',
            'listening_grade' => 7.0,
            'reading_grade' => 7.0,
            'writing_grade' => 6.0,
            'speaking_grade' => null,
            'total_grade' => null,
            'status' => 'submitted',
            'attempt_number' => 1,
        ]);
        $ansWrite = AnswerWriting::create([
            'submission_id' => $sub->id, 'question_id' => $qWrite->id,
            'essay_content' => 'Essay text', 'word_count' => 2, 'teacher_score' => 6.0,
        ]);
        $ansSpeak = AnswerSpeaking::create([
            'submission_id' => $sub->id, 'question_id' => $qSpeak->id,
            'audio_file_path' => '', 'teacher_score' => null,
        ]);

        // Khi hạn muộn nhất chưa qua: detail hiển thị "Chỉ xem được khi hết hạn"; chặn mở chi tiết và feedback
        $this->actingAs($student)->get(route('student.classes.assignments.detail', [$class, $dist]))
            ->assertOk()
            ->assertSee('Chỉ xem được khi hết hạn');
        $this->actingAs($student)->get(route('student.classes.assignments.submissions.show', [$class, $dist, $sub]))
            ->assertRedirect(route('student.classes.assignments.detail', [$class, $dist]));
        $this->actingAs($student)->get(route('student.classes.assignments.submissions.feedback', [$class, $dist, $sub]))
            ->assertRedirect(route('student.classes.assignments.detail', [$class, $dist]));

        // Chốt hạn muộn nhất đã qua
        $ext->update(['approved_deadline' => now()->subHour()]);

        // Xem chi tiết khi Speaking chưa chấm -> hiển thị "Chờ chấm"
        $this->actingAs($student)->get(route('student.classes.assignments.submissions.show', [$class, $dist, $sub]))
            ->assertOk()
            ->assertSee('Chờ chấm')
            ->assertSee('Phản hồi');

        // Giáo viên chấm hoàn tất lần 1: W=6.0, S=6.5 -> L=7.0, R=7.0, W=6.0, S=6.5 => avg 6.625 => Overall = 6.5
        $this->actingAs($teacher)->post(route('teacher.submissions.post_grade', [$class, $sub]), [
            'writing_scores' => [$ansWrite->id => 6.0],
            'speaking_scores' => [$ansSpeak->id => 6.5],
            'teacher_comment' => 'Khá tốt.',
        ])->assertRedirect(route('teacher.submissions.index', [$class, $dist]));

        // Học viên gửi phản hồi trên khung chat
        $this->actingAs($student)->get(route('student.classes.assignments.submissions.feedback', [$class, $dist, $sub]))
            ->assertOk()
            ->assertSee('KHUNG CHAT PHẢN HỒI')
            ->assertSee('CHI TIẾT ĐÁP ÁN BÀI LÀM');

        $this->actingAs($student)->post(route('student.classes.assignments.submissions.feedback.send', [$class, $dist, $sub]), [
            'content' => 'Thầy xem lại giúp em câu Writing ạ.',
        ])->assertRedirect();

        $this->assertDatabaseHas('feedbacks', [
            'submission_id' => $sub->id,
            'user_id' => $student->id,
            'is_read' => 0,
        ]);
        $this->assertDatabaseHas('notifications', ['type' => 'feedback_student_question']);
        $this->assertDatabaseHas('notification_recipients', ['user_id' => $teacher->id]);

        // Giáo viên ngoài lớp bị chặn 403
        $this->actingAs($otherTeacher)->get(route('teacher.submissions.feedback', [$class, $sub]))->assertForbidden();

        // Giáo viên mở khung chat phản hồi -> đánh dấu đã đọc & xem được nút Sửa điểm
        $this->actingAs($teacher)->get(route('teacher.submissions.feedback', [$class, $sub]))
            ->assertOk()
            ->assertSee('Thầy xem lại giúp em câu Writing ạ.')
            ->assertSee('Sửa điểm bài làm');

        $this->assertDatabaseHas('feedbacks', [
            'submission_id' => $sub->id,
            'user_id' => $student->id,
            'is_read' => 1,
        ]);

        // Giáo viên trả lời phản hồi -> gửi thông báo cho học viên
        $this->actingAs($teacher)->post(route('teacher.submissions.feedback.send', [$class, $sub]), [
            'content' => 'Thầy đã đọc lại và sẽ tăng điểm Writing lên 7.0.',
        ])->assertRedirect();
        $this->assertDatabaseHas('notifications', ['type' => 'feedback_teacher_reply']);

        // Giáo viên Sửa điểm (Luồng phụ 6.1): trùng điểm cũ -> báo lỗi ngay ô nhập điểm
        $this->actingAs($teacher)->post(route('teacher.submissions.post_grade', [$class, $sub]), [
            'writing_scores' => [$ansWrite->id => 6.0],
            'speaking_scores' => [$ansSpeak->id => 6.5],
        ])->assertSessionHasErrors("writing_scores.{$ansWrite->id}");

        // Giáo viên Sửa điểm hợp lệ: W=6.0 -> 7.0, S=6.5 -> avg (7+7+7+6.5)/4 = 6.875 => Overall = 7.0
        $this->actingAs($teacher)->post(route('teacher.submissions.post_grade', [$class, $sub]), [
            'writing_scores' => [$ansWrite->id => 7.0],
            'speaking_scores' => [$ansSpeak->id => 6.5],
            'teacher_comment' => 'Đã cộng điểm sau phản hồi.',
            'reason' => 'Lập luận tốt hơn sau rà soát',
        ])->assertRedirect(route('teacher.submissions.index', [$class, $dist]));

        $sub->refresh();
        $this->assertEquals(7.0, $sub->writing_grade);
        $this->assertEquals(7.0, $sub->total_grade);
        $this->assertDatabaseHas('grade_histories', [
            'submission_id' => $sub->id,
            'question_id' => $qWrite->id,
            'old_grade' => 6.0,
            'new_grade' => 7.0,
            'reason' => 'Lập luận tốt hơn sau rà soát',
        ]);

        // Luồng phụ 4.1: Lớp đã kết thúc -> khóa sửa điểm, học viên Hoàn thành + bị khóa chỉ được xem phản hồi
        $class->update(['status' => config('lms.class_status_ended')]);
        $class->users()->updateExistingPivot($student->id, ['status' => ClassMemberStatus::HoanThanh->value]);
        $student->update(['status' => User::STATUS_INACTIVE]);

        $this->actingAs($teacher)->get(route('teacher.submissions.feedback', [$class, $sub]))
            ->assertOk()
            ->assertSee('Lớp học đã phê duyệt tổng kết, không thể sửa điểm');
        $this->actingAs($teacher)->post(route('teacher.submissions.post_grade', [$class, $sub]), [
            'writing_scores' => [$ansWrite->id => 8.0],
            'speaking_scores' => [$ansSpeak->id => 7.0],
        ])->assertSessionHas('error');

        $this->actingAs($student)->get(route('student.classes.assignments.submissions.feedback', [$class, $dist, $sub]))
            ->assertOk()
            ->assertSee('chỉ có quyền xem lịch sử phản hồi');
        $this->actingAs($student)->post(route('student.classes.assignments.submissions.feedback.send', [$class, $dist, $sub]), [
            'content' => 'Không được gửi nữa',
        ])->assertRedirect(route('student.dashboard'));
    }
}
