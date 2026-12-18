<?php

namespace Tests\Feature\M3;

use App\Enums\ClassMemberStatus;
use App\Models\Assignment;
use App\Models\AssignmentDistribution;
use App\Models\AssignmentExtension;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\LessonSession;
use App\Models\Notification;
use App\Models\NotificationRecipient;
use App\Models\Submission;
use App\Models\SubmissionStatus;
use App\Models\User;
use App\Services\AssignmentStatusService;
use App\Services\DeadlineService;
use App\Services\ExtensionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExtensionManagementTest extends TestCase
{
    private User $teacherA;
    private User $teacherB;
    private User $teacherOutside;
    private User $studentActive;
    private User $studentOther;
    private User $studentResumed;
    private User $studentReserved;
    private User $studentCancelled;
    private User $studentLocked;
    private Course $course;
    private CourseClass $classA;
    private CourseClass $classB;
    private LessonSession $sessionA;
    private LessonSession $sessionB;
    private Assignment $exam;
    private AssignmentDistribution $distribution;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTestSchema();
        Storage::fake('local');
        Storage::fake('public');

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

        $this->teacherA = $this->makeUser('Giáo viên A', 'teacher-a@test.local', 2);
        $this->teacherB = $this->makeUser('Giáo viên B', 'teacher-b@test.local', 2);
        $this->teacherOutside = $this->makeUser('Giáo viên Ngoài', 'teacher-out@test.local', 2);

        $this->studentActive = $this->makeUser('Học viên A', 'stu-a@test.local', 4);
        $this->studentOther = $this->makeUser('Học viên B', 'stu-b@test.local', 4);
        $this->studentResumed = $this->makeUser('Học viên Tiếp tục', 'stu-resumed@test.local', 4);
        $this->studentReserved = $this->makeUser('Học viên Bảo lưu', 'stu-reserved@test.local', 4);
        $this->studentCancelled = $this->makeUser('Học viên Hủy', 'stu-cancelled@test.local', 4);
        $this->studentLocked = $this->makeUser('Học viên Khóa', 'stu-locked@test.local', 4, User::STATUS_INACTIVE);

        $this->course = Course::create(['name' => 'IELTS 6.5']);

        $this->classA = CourseClass::create([
            'class_name' => 'IELTS-EXT-01',
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(15)->toDateString(),
            'status' => config('lms.class_status_running', 'Đang diễn ra'),
            'course_id' => $this->course->id,
        ]);

        $this->classB = CourseClass::create([
            'class_name' => 'IELTS-EXT-02',
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(15)->toDateString(),
            'status' => config('lms.class_status_running', 'Đang diễn ra'),
            'course_id' => $this->course->id,
        ]);

        DB::table('class_user')->insert([
            ['course_class_id' => $this->classA->id, 'user_id' => $this->teacherA->id, 'status' => null, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classA->id, 'user_id' => $this->teacherB->id, 'status' => null, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classA->id, 'user_id' => $this->studentActive->id, 'status' => ClassMemberStatus::DangHoc->value, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classA->id, 'user_id' => $this->studentOther->id, 'status' => ClassMemberStatus::DangHoc->value, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classA->id, 'user_id' => $this->studentResumed->id, 'status' => ClassMemberStatus::TiepTucHoc->value, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classA->id, 'user_id' => $this->studentReserved->id, 'status' => ClassMemberStatus::BaoLuu->value, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classA->id, 'user_id' => $this->studentCancelled->id, 'status' => ClassMemberStatus::Huy->value, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classA->id, 'user_id' => $this->studentLocked->id, 'status' => ClassMemberStatus::DangHoc->value, 'created_at' => now(), 'updated_at' => now()],
            ['course_class_id' => $this->classB->id, 'user_id' => $this->teacherA->id, 'status' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->sessionA = LessonSession::create([
            'course_class_id' => $this->classA->id,
            'lesson_date' => now()->toDateString(),
        ]);

        $this->sessionB = LessonSession::create([
            'course_class_id' => $this->classB->id,
            'lesson_date' => now()->toDateString(),
        ]);

        $this->exam = Assignment::create([
            'title' => 'Bài tập Writing Task 2',
            'user_id' => $this->teacherA->id,
        ]);

        $this->distribution = AssignmentDistribution::create([
            'assignment_id' => $this->exam->id,
            'assignment_type_id' => 1,
            'user_id' => $this->teacherA->id,
            'lesson_session_id' => $this->sessionA->id,
            'duration_minutes' => 60,
            'open_time' => now()->subDay(),
            'close_time' => now()->addDays(2),
            'max_attempts' => 2,
            'status' => AssignmentDistribution::STATUS_OPEN,
        ]);
    }

    public function test_can_request_respects_status_lock_deadline_attempts_and_pending_request(): void
    {
        $service = app(ExtensionService::class);

        $this->assertTrue($service->canRequest($this->distribution, $this->studentActive));
        $this->assertTrue($service->canRequest($this->distribution, $this->studentResumed));
        $this->assertFalse($service->canRequest($this->distribution, $this->studentReserved));
        $this->assertFalse($service->canRequest($this->distribution, $this->studentCancelled));
        $this->assertFalse($service->canRequest($this->distribution, $this->studentLocked));

        // Đã hết lượt làm bài
        Submission::create([
            'assignment_distribution_id' => $this->distribution->id,
            'user_id' => $this->studentResumed->id,
            'attempt_number' => 1,
            'status' => 'submitted',
        ]);
        Submission::create([
            'assignment_distribution_id' => $this->distribution->id,
            'user_id' => $this->studentResumed->id,
            'attempt_number' => 2,
            'status' => 'submitted',
        ]);
        $this->assertFalse($service->canRequest($this->distribution, $this->studentResumed));

        // Đang có yêu cầu chờ duyệt
        AssignmentExtension::create([
            'reason' => 'Ốm',
            'requested_at' => now(),
            'desired_deadline' => now()->addDays(4),
            'status' => AssignmentExtension::PENDING,
            'assignment_distribution_id' => $this->distribution->id,
            'user_id' => $this->studentActive->id,
        ]);
        $this->assertFalse($service->canRequest($this->distribution, $this->studentActive));

        // Quá hạn nộp
        $expiredDist = AssignmentDistribution::create([
            'assignment_id' => $this->exam->id,
            'assignment_type_id' => 1,
            'user_id' => $this->teacherA->id,
            'lesson_session_id' => $this->sessionA->id,
            'duration_minutes' => 60,
            'open_time' => now()->subDays(3),
            'close_time' => now()->subHour(),
            'max_attempts' => 0, // không giới hạn
            'status' => AssignmentDistribution::STATUS_OPEN,
        ]);
        $this->assertFalse($service->canRequest($expiredDist, $this->studentOther));
    }

    public function test_student_can_delete_own_pending_extension_request_only(): void
    {
        Storage::fake('local');
        $this->actingAs($this->studentActive)
            ->post(route('student.classes.extensions.store', [$this->classA, $this->distribution]), [
                'desired_deadline' => now()->addDays(3)->format('Y-m-d\TH:i'),
                'reason' => 'Em không kịp làm bài.',
                'evidence' => UploadedFile::fake()->create('minh-chung.pdf', 100, 'application/pdf'),
            ])->assertRedirect();
        $extension = AssignmentExtension::firstOrFail();
        $destroyUrl = route('student.classes.extensions.destroy', [$this->classA, $this->distribution, $extension]);

        // Trang chi tiết có nút Xóa cho yêu cầu Chờ duyệt
        $this->actingAs($this->studentActive)
            ->get(route('student.classes.assignments.detail', [$this->classA, $this->distribution]))
            ->assertOk()
            ->assertSee($destroyUrl);

        // Học viên khác không xóa được
        $this->actingAs($this->studentOther)->delete($destroyUrl)->assertForbidden();
        $this->assertDatabaseHas('assignment_extensions', ['id' => $extension->id]);

        // Chủ yêu cầu xóa được, file minh chứng bị xóa, giáo viên nhận thông báo
        $this->actingAs($this->studentActive)->delete($destroyUrl)
            ->assertRedirect(route('student.classes.assignments.detail', [$this->classA, $this->distribution]))
            ->assertSessionHas('success', 'Đã xóa yêu cầu gia hạn.');
        $this->assertDatabaseMissing('assignment_extensions', ['id' => $extension->id]);
        Storage::disk('local')->assertMissing($extension->evidence_path);
        $this->assertTrue(Notification::where('title', 'Học viên đã hủy yêu cầu gia hạn')->exists());

        // Yêu cầu đã xử lý (Đã duyệt) thì không xóa được
        $approved = AssignmentExtension::create([
            'reason' => 'Lý do khác', 'requested_at' => now(), 'desired_deadline' => now()->addDays(2),
            'approved_deadline' => now()->addDays(2), 'status' => AssignmentExtension::APPROVED,
            'assignment_distribution_id' => $this->distribution->id, 'user_id' => $this->studentActive->id,
        ]);
        $this->actingAs($this->studentActive)
            ->delete(route('student.classes.extensions.destroy', [$this->classA, $this->distribution, $approved]))
            ->assertSessionHas('error', 'Chỉ xóa được yêu cầu gia hạn đang chờ duyệt.');
        $this->assertDatabaseHas('assignment_extensions', ['id' => $approved->id]);
    }

    public function test_student_can_submit_extension_request_and_download_evidence_with_authorization(): void
    {
        $this->actingAs($this->studentActive)
            ->get(route('student.classes.show', $this->classA))
            ->assertOk()
            ->assertSee($this->exam->title)
            ->assertSee('Bài tập về nhà');

        $this->actingAs($this->studentActive)
            ->get(route('student.classes.assignments.detail', [$this->classA, $this->distribution]))
            ->assertOk()
            ->assertSee('Xin gia hạn')
            ->assertSee(route('student.classes.extensions.create', [$this->classA, $this->distribution]));

        $this->actingAs($this->studentActive)
            ->get(route('student.classes.extensions.create', [$this->classA, $this->distribution]))
            ->assertOk()
            ->assertSee($this->exam->title)
            ->assertSee($this->distribution->close_time->format('d/m/Y H:i'));

        $desired = now()->addDays(5)->format('Y-m-d\TH:i');
        $file = UploadedFile::fake()->create('giay-xac-nhan.pdf', 512, 'application/pdf');

        $response = $this->actingAs($this->studentActive)
            ->post(route('student.classes.extensions.store', [$this->classA, $this->distribution]), [
                'desired_deadline' => $desired,
                'reason' => 'Em bị ốm phải nhập viện nên xin nộp muộn.',
                'evidence' => $file,
            ]);

        $response->assertRedirect(route('student.classes.assignments.detail', [$this->classA, $this->distribution]));
        $response->assertSessionHas('success', 'Gửi yêu cầu gia hạn thành công');

        $extension = AssignmentExtension::firstOrFail();
        $this->assertSame(AssignmentExtension::PENDING, $extension->status);
        $this->assertSame($this->studentActive->id, (int) $extension->user_id);
        $this->assertNotNull($extension->evidence_path);

        Storage::disk('local')->assertExists($extension->evidence_path);
        Storage::disk('public')->assertMissing($extension->evidence_path);

        // Thông báo đã gửi tới giáo viên đã giao bài
        $this->assertSame(1, Notification::count());
        $this->assertDatabaseHas('notification_recipients', [
            'user_id' => $this->teacherA->id,
            'is_read' => false,
        ]);

        // Chỉ học viên gửi và giáo viên đã giao bài mới xem/tải được minh chứng (mặc định inline, ?download=1 để tải về)
        $studentView = $this->actingAs($this->studentActive)
            ->get(route('files.extension-evidence', $extension))
            ->assertOk();
        $this->assertStringStartsWith('inline', (string) $studentView->headers->get('content-disposition'));

        $teacherView = $this->actingAs($this->teacherA)
            ->get(route('files.extension-evidence', $extension))
            ->assertOk();
        $this->assertStringStartsWith('inline', (string) $teacherView->headers->get('content-disposition'));

        $teacherDownload = $this->actingAs($this->teacherA)
            ->get(route('files.extension-evidence', ['extension' => $extension, 'download' => 1]))
            ->assertOk();
        $this->assertStringStartsWith('attachment', (string) $teacherDownload->headers->get('content-disposition'));
        $this->actingAs($this->studentOther)
            ->get(route('files.extension-evidence', $extension))
            ->assertForbidden();
        $this->actingAs($this->teacherB)
            ->get(route('files.extension-evidence', $extension))
            ->assertForbidden();

        // Đang có yêu cầu Chờ duyệt -> truy cập lại trang xin gia hạn bị chặn và trang chi tiết bài tập không hiện nút Xin gia hạn
        $detailPage = $this->actingAs($this->studentActive)
            ->get(route('student.classes.assignments.detail', [$this->classA, $this->distribution]))
            ->assertOk()
            ->assertDontSee('Xin gia hạn')
            ->assertSee('YÊU CẦU GIA HẠN CỦA BẠN')
            ->assertSee('Chờ duyệt')
            ->assertSee('data-url="' . route('files.extension-evidence', $extension) . '"', false)
            ->assertDontSee('@js(');

        $this->actingAs($this->studentActive)
            ->get(route('student.classes.extensions.create', [$this->classA, $this->distribution]))
            ->assertRedirect(route('student.classes.assignments.detail', [$this->classA, $this->distribution]))
            ->assertSessionHas('error');
    }

    public function test_student_extension_validation_rejects_invalid_inputs(): void
    {
        $createUrl = route('student.classes.extensions.create', [$this->classA, $this->distribution]);
        $storeUrl = route('student.classes.extensions.store', [$this->classA, $this->distribution]);

        // Lý do trống
        $this->actingAs($this->studentActive)
            ->from($createUrl)
            ->post($storeUrl, [
                'desired_deadline' => now()->addDays(4)->format('Y-m-d\TH:i'),
                'reason' => '   ',
            ])
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors('reason');

        // Hạn xin không sau hạn nộp hiện tại (dù sau thời điểm hiện tại)
        $this->actingAs($this->studentActive)
            ->from($createUrl)
            ->post($storeUrl, [
                'desired_deadline' => now()->addHours(6)->format('Y-m-d\TH:i'),
                'reason' => 'Xin gia hạn',
            ])
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors('desired_deadline');

        // Hạn xin sau ngày kết thúc lớp
        $this->actingAs($this->studentActive)
            ->from($createUrl)
            ->post($storeUrl, [
                'desired_deadline' => now()->addDays(20)->format('Y-m-d\TH:i'),
                'reason' => 'Xin gia hạn',
            ])
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors('desired_deadline');

        // File sai định dạng
        $badFile = UploadedFile::fake()->create('virus.exe', 100);
        $this->actingAs($this->studentActive)
            ->from($createUrl)
            ->post($storeUrl, [
                'desired_deadline' => now()->addDays(4)->format('Y-m-d\TH:i'),
                'reason' => 'Xin gia hạn',
                'evidence' => $badFile,
            ])
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors('evidence');

        // File vượt quá 2MB
        $bigFile = UploadedFile::fake()->create('big.pdf', 2049, 'application/pdf');
        $this->actingAs($this->studentActive)
            ->from($createUrl)
            ->post($storeUrl, [
                'desired_deadline' => now()->addDays(4)->format('Y-m-d\TH:i'),
                'reason' => 'Xin gia hạn',
                'evidence' => $bigFile,
            ])
            ->assertRedirect($createUrl)
            ->assertSessionHasErrors('evidence');

        $this->assertDatabaseCount('assignment_extensions', 0);
    }

    public function test_blocked_students_cannot_access_extension_routes_via_class_access_middleware(): void
    {
        foreach ([$this->studentReserved, $this->studentCancelled, $this->studentLocked] as $student) {
            $this->actingAs($student)
                ->get(route('student.classes.extensions.create', [$this->classA, $this->distribution]))
                ->assertRedirect(route('student.dashboard'));
        }

        // Distribution không thuộc lớp trên URL -> 404
        $otherDist = AssignmentDistribution::create([
            'assignment_id' => $this->exam->id,
            'assignment_type_id' => 1,
            'user_id' => $this->teacherA->id,
            'lesson_session_id' => $this->sessionB->id,
            'duration_minutes' => 60,
            'open_time' => now()->subDay(),
            'close_time' => now()->addDays(2),
            'max_attempts' => 1,
            'status' => AssignmentDistribution::STATUS_OPEN,
        ]);

        $this->actingAs($this->studentActive)
            ->get(route('student.classes.extensions.create', [$this->classA, $otherDist]))
            ->assertNotFound();
    }

    public function test_teacher_can_view_tabs_and_approve_extension_for_individual_student(): void
    {
        Mail::fake();

        $extension = AssignmentExtension::create([
            'reason' => 'Em bị trùng lịch thi IELTS chính thức',
            'requested_at' => now(),
            'desired_deadline' => now()->addDays(5),
            'status' => AssignmentExtension::PENDING,
            'assignment_distribution_id' => $this->distribution->id,
            'user_id' => $this->studentActive->id,
        ]);

        // Giáo viên ngoài lớp bị chặn 403
        $this->actingAs($this->teacherOutside)
            ->get(route('teacher.classes.extensions.index', $this->classA))
            ->assertForbidden();

        // Giáo viên B trong lớp nhưng không phải người giao bài không thấy yêu cầu của Giáo viên A
        $this->actingAs($this->teacherB)
            ->get(route('teacher.classes.extensions.index', $this->classA))
            ->assertOk()
            ->assertDontSee($extension->reason);

        // Giáo viên A xem tab mặc định Chờ duyệt
        $this->actingAs($this->teacherA)
            ->get(route('teacher.classes.extensions.index', $this->classA))
            ->assertOk()
            ->assertSee((string) $this->studentActive->id)
            ->assertSee($this->studentActive->name)
            ->assertSee($this->exam->title)
            ->assertSee($this->distribution->close_time->format('d/m/Y H:i'))
            ->assertSee($extension->desired_deadline->format('d/m/Y H:i'))
            ->assertSee('Duyệt')
            ->assertSee('Từ chối')
            ->assertDontSee('@js(');

        $indexUrl = route('teacher.classes.extensions.index', $this->classA);

        // Giáo viên B không thể duyệt hộ
        $this->actingAs($this->teacherB)
            ->from($indexUrl)
            ->post(route('teacher.classes.extensions.approve', [$this->classA, $extension]), [
                'approved_deadline' => now()->addDays(6)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect($indexUrl)
            ->assertSessionHas('error');

        // Hạn học viên xin không hợp lệ (sau ngày kết thúc lớp) -> không duyệt được, báo lỗi ở approved_deadline
        $validDesired = $extension->desired_deadline->copy();
        $extension->update(['desired_deadline' => now()->addDays(25)]);
        $this->actingAs($this->teacherA)
            ->from($indexUrl)
            ->post(route('teacher.classes.extensions.approve', [$this->classA, $extension]))
            ->assertRedirect($indexUrl)
            ->assertSessionHasErrors('approved_deadline');
        $this->assertSame(AssignmentExtension::PENDING, $extension->fresh()->status);
        $extension->update(['desired_deadline' => $validDesired]);

        // Trang duyệt không còn ô nhập hạn nộp mới
        $this->actingAs($this->teacherA)
            ->get($indexUrl)
            ->assertOk()
            ->assertDontSee('name="approved_deadline"', false)
            ->assertSee('Hạn nộp mới tự động theo hạn học viên xin');

        // Duyệt hợp lệ: hạn nộp mới tự động = hạn học viên xin (+5 ngày), giá trị gửi kèm (+6 ngày) bị bỏ qua
        $newDeadline = $extension->fresh()->desired_deadline;
        $this->actingAs($this->teacherA)
            ->from($indexUrl)
            ->post(route('teacher.classes.extensions.approve', [$this->classA, $extension]), [
                'approved_deadline' => now()->addDays(6)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect($indexUrl)
            ->assertSessionHas('success', 'Duyệt gia hạn thành công');
        $this->assertTrue($extension->fresh()->approved_deadline->equalTo($newDeadline));

        $extension->refresh();
        $this->assertSame(AssignmentExtension::APPROVED, $extension->status);
        $this->assertSame($this->teacherA->id, (int) $extension->approver_id);
        $this->assertNotNull($extension->processed_at);

        // Hạn nộp riêng chỉ áp dụng cho học viên được duyệt; học viên khác giữ nguyên hạn chung
        $deadlines = app(DeadlineService::class);
        $this->assertTrue($deadlines->forStudent($this->distribution, $this->studentActive->id)->equalTo($newDeadline));
        $this->assertTrue($deadlines->forStudent($this->distribution, $this->studentOther->id)->equalTo($this->distribution->close_time));
        $this->assertSame(2, (int) $this->distribution->fresh()->max_attempts);

        // Học viên nhận được thông báo
        $this->assertDatabaseHas('notification_recipients', [
            'user_id' => $this->studentActive->id,
            'is_read' => false,
        ]);

        // Xem ở tab Đã duyệt
        $this->actingAs($this->teacherA)
            ->get(route('teacher.classes.extensions.index', ['class' => $this->classA, 'tab' => AssignmentExtension::APPROVED]))
            ->assertOk()
            ->assertSee($newDeadline->format('d/m/Y H:i'));

        // Học viên thấy hạn nộp mới + nhãn Đã gia hạn ở danh sách bài tập và chi tiết bài tập
        $this->actingAs($this->studentActive)
            ->get(route('student.classes.show', $this->classA))
            ->assertOk()
            ->assertSee($newDeadline->format('H:i d/m/Y'))
            ->assertSee('Đã gia hạn');

        $this->actingAs($this->studentActive)
            ->get(route('student.classes.assignments.detail', [$this->classA, $this->distribution]))
            ->assertOk()
            ->assertSee($newDeadline->format('H:i - d/m/Y'))
            ->assertSee('Đã gia hạn');
    }

    public function test_rejecting_before_and_after_old_deadline_behaves_correctly(): void
    {
        Mail::fake();
        $indexUrl = route('teacher.classes.extensions.index', $this->classA);

        $extension = AssignmentExtension::create([
            'reason' => 'Xin nộp muộn vì lý do cá nhân',
            'requested_at' => now(),
            'desired_deadline' => now()->addDays(4),
            'status' => AssignmentExtension::PENDING,
            'assignment_distribution_id' => $this->distribution->id,
            'user_id' => $this->studentActive->id,
        ]);

        // Để trống lý do từ chối -> lỗi dưới ô nhập
        $this->actingAs($this->teacherA)
            ->from($indexUrl)
            ->post(route('teacher.classes.extensions.reject', [$this->classA, $extension]), [
                'reject_reason' => '   ',
            ])
            ->assertRedirect($indexUrl)
            ->assertSessionHasErrors('reject_reason');

        // Từ chối khi hạn cũ CHƯA qua -> giữ hạn cũ, chưa tự nộp trắng
        $this->actingAs($this->teacherA)
            ->from($indexUrl)
            ->post(route('teacher.classes.extensions.reject', [$this->classA, $extension]), [
                'reject_reason' => 'Lý do chưa chính đáng.',
            ])
            ->assertRedirect($indexUrl)
            ->assertSessionHas('success', 'Từ chối gia hạn thành công');

        $this->assertSame(AssignmentExtension::REJECTED, $extension->fresh()->status);
        $this->assertDatabaseCount('submissions', 0);
        $this->assertDatabaseCount('submission_statuses', 0);

        // Tạo yêu cầu mới trước hạn, sau đó tua thời gian qua hạn cũ -> đang chờ duyệt KHÔNG bị nộp trắng
        $ext2 = AssignmentExtension::create([
            'reason' => 'Em bị mất điện',
            'requested_at' => now(),
            'desired_deadline' => now()->addDays(5),
            'status' => AssignmentExtension::PENDING,
            'assignment_distribution_id' => $this->distribution->id,
            'user_id' => $this->studentActive->id,
        ]);

        $this->travel(3)->days();

        // Trong thời gian chờ duyệt, processOverdue bỏ qua studentActive (đang chờ duyệt) nhưng nộp trắng cho studentOther
        app(AssignmentStatusService::class)->processOverdue();

        $this->assertDatabaseMissing('submissions', [
            'assignment_distribution_id' => $this->distribution->id,
            'user_id' => $this->studentActive->id,
        ]);
        $this->assertDatabaseHas('submissions', [
            'assignment_distribution_id' => $this->distribution->id,
            'user_id' => $this->studentOther->id,
            'submit_method' => 'Tự động - quá hạn',
        ]);
        $this->assertFalse(app(DeadlineService::class)->canRevealAnswers($this->distribution));

        // Giáo viên từ chối khi hạn cũ ĐÃ QUA -> tự nộp bài trắng và xét Thiếu bài ngay cho studentActive
        $this->actingAs($this->teacherA)
            ->from($indexUrl)
            ->post(route('teacher.classes.extensions.reject', [$this->classA, $ext2]), [
                'reject_reason' => 'Không có minh chứng kèm theo.',
            ])
            ->assertRedirect($indexUrl)
            ->assertSessionHas('success', 'Từ chối gia hạn thành công');

        $this->assertSame(AssignmentExtension::REJECTED, $ext2->fresh()->status);
        $this->assertDatabaseHas('submissions', [
            'assignment_distribution_id' => $this->distribution->id,
            'user_id' => $this->studentActive->id,
            'submit_method' => 'Tự động - quá hạn',
            'total_grade' => 0,
        ]);
        $this->assertDatabaseHas('submission_statuses', [
            'assignment_distribution_id' => $this->distribution->id,
            'user_id' => $this->studentActive->id,
            'status' => SubmissionStatus::MISSING,
        ]);
        $this->assertTrue(app(DeadlineService::class)->canRevealAnswers($this->distribution));
    }

    private function createTestSchema(): void
    {
        foreach ([
            'submission_statuses', 'assignment_extensions', 'submissions',
            'assignment_distributions', 'assignments', 'assignment_types',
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

        Schema::create('assignment_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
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
            $table->string('submit_method', 40)->nullable();
            $table->integer('attempt_number')->default(1);
            $table->decimal('total_grade', 4, 1)->nullable();
            $table->string('status')->default('submitted');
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

        Schema::create('submission_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_distribution_id')->constrained('assignment_distributions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20);
            $table->dateTime('evaluated_at');
            $table->timestamps();
            $table->unique(['assignment_distribution_id', 'user_id']);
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
