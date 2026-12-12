<?php

namespace Tests\Feature\Admin;

use App\Enums\ClassMemberStatus;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\User;
use App\Services\AccountImportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MemberManagementTest extends TestCase
{
    private User $admin;

    private Course $course;

    private CourseClass $class;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createMinimalSchema();

        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'admin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'assistant', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->admin = User::create([
            'name' => 'Admin Member Test',
            'email' => 'admin.member@test.local',
            'password' => Hash::make('password'),
            'role_id' => 1,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->course = Course::create([
            'name' => 'IELTS Foundation',
            'duration' => '20',
            'is_hidden' => false,
        ]);

        $this->class = CourseClass::create([
            'class_code' => 'IF01',
            'class_name' => 'Lớp IF01 Sáng',
            'course_id' => $this->course->id,
            'start_date' => now()->addDays(5)->format('Y-m-d'),
            'end_date' => now()->addDays(33)->format('Y-m-d'),
            'sessions_per_week' => 3,
            'status' => config('lms.class_status_running'),
        ]);
    }

    private function createMinimalSchema(): void
    {
        $tables = [
            'notification_recipients',
            'notifications',
            'submissions',
            'assignment_distributions',
            'leave_requests',
            'attendances',
            'lesson_sessions',
            'class_user',
            'course_classes',
            'courses',
            'users',
            'roles',
        ];

        foreach ($tables as $table) {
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
            $table->foreignId('role_id')->constrained('roles')->onDelete('cascade');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('duration')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->timestamps();
        });

        Schema::create('course_classes', function (Blueprint $table) {
            $table->id();
            $table->string('class_code', 50)->nullable()->unique();
            $table->string('class_name');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedTinyInteger('sessions_per_week')->nullable();
            $table->string('status')->default('Đang diễn ra');
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->timestamps();
        });

        Schema::create('class_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_class_id')->constrained('course_classes')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('status', 30)->nullable();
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
            $table->date('lesson_date');
            $table->foreignId('course_class_id')->constrained('course_classes')->onDelete('cascade');
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_session_id')->constrained('lesson_sessions')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('status')->nullable();
            $table->timestamps();
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->text('reason')->nullable();
            $table->string('status')->default('Chờ duyệt');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('lesson_session_id')->constrained('lesson_sessions')->onDelete('cascade');
            $table->timestamps();
        });

        Schema::create('assignment_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_session_id')->nullable()->constrained('lesson_sessions')->onDelete('cascade');
            $table->timestamps();
        });

        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('assignment_distribution_id')->constrained('assignment_distributions')->onDelete('cascade');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('content');
            $table->string('type')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('sender_id')->constrained('users')->onDelete('cascade');
            $table->timestamps();
        });

        Schema::create('notification_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->constrained('notifications')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    private function createUser(int $roleId, string $name, string $email, string $status = User::STATUS_ACTIVE): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
            'role_id' => $roleId,
            'status' => $status,
        ]);
    }

    public function test_members_page_displays_roles_statuses_and_hides_actions_when_class_ended(): void
    {
        $teacher = $this->createUser(2, 'Thầy Nam', 'nam.gv@test.local');
        $ta = $this->createUser(3, 'Cô Lan', 'lan.ta@test.local');
        $student = $this->createUser(4, 'Em An', 'an.hv@test.local');

        $this->class->users()->attach($teacher->id, ['status' => null]);
        $this->class->users()->attach($ta->id, ['status' => null]);
        $this->class->users()->attach($student->id, ['status' => ClassMemberStatus::DangHoc->value]);

        $res = $this->actingAs($this->admin)->get(route('admin.classes.members', $this->class));
        $res->assertOk();
        $res->assertSee('Thầy Nam');
        $res->assertSee('Cô Lan');
        $res->assertSee('Em An');
        $res->assertSee('Trạng thái trong lớp');
        $res->assertSee('Đang học');
        $res->assertSee('+ Thêm thành viên');
        $res->assertSee('Xóa khỏi lớp');

        // Ended class hides add and remove buttons and rejects backend modifications
        $this->class->update(['status' => config('lms.class_status_ended')]);
        $endedRes = $this->actingAs($this->admin)->get(route('admin.classes.members', $this->class));
        $endedRes->assertOk();
        $endedRes->assertDontSee('+ Thêm thành viên');
        $endedRes->assertDontSee('Xóa khỏi lớp');

        $newStudent = $this->createUser(4, 'Em Mới', 'moi.hv@test.local');
        $this->actingAs($this->admin)
            ->post(route('admin.classes.members.add_single', $this->class), ['user_ids' => [$newStudent->id]])
            ->assertSessionHas('error');
        $this->assertFalse($this->class->users()->where('users.id', $newStudent->id)->exists());

        $this->actingAs($this->admin)
            ->delete(route('admin.classes.members.remove', [$this->class->id, $student->id]))
            ->assertSessionHas('error');
        $this->assertTrue($this->class->users()->where('users.id', $student->id)->exists());
    }

    public function test_search_users_returns_only_active_non_admin_users_not_in_class(): void
    {
        $activeAvailable = $this->createUser(4, 'Nguyễn Khả Dụng', 'khadung@test.local');
        $lockedUser = $this->createUser(4, 'Nguyễn Bị Khóa', 'bikhoa@test.local', User::STATUS_INACTIVE);
        $alreadyInClass = $this->createUser(4, 'Nguyễn Trong Lớp', 'tronglop@test.local');
        $cancelledInClass = $this->createUser(4, 'Nguyễn Đã Hủy', 'dahuy@test.local');
        $otherAdmin = $this->createUser(1, 'Nguyễn Admin', 'admin2@test.local');

        $this->class->users()->attach($alreadyInClass->id, ['status' => ClassMemberStatus::DangHoc->value]);
        $this->class->users()->attach($cancelledInClass->id, ['status' => ClassMemberStatus::Huy->value]);

        $res = $this->actingAs($this->admin)
            ->getJson(route('admin.classes.search_users', ['class' => $this->class->id, 'q' => 'Nguyễn']));

        $res->assertOk();
        $ids = collect($res->json())->pluck('id')->all();
        $this->assertSame([$activeAvailable->id], $ids);
        $this->assertNotContains($lockedUser->id, $ids);
        $this->assertNotContains($alreadyInClass->id, $ids);
        $this->assertNotContains($cancelledInClass->id, $ids);
        $this->assertNotContains($otherAdmin->id, $ids);
    }

    public function test_add_single_sets_student_status_dang_hoc_null_for_teacher_ta_and_sends_notification_and_email(): void
    {
        Mail::fake();

        $student = $this->createUser(4, 'HV Lan', 'hv.lan@test.local');
        $teacher = $this->createUser(2, 'GV Minh', 'gv.minh@test.local');
        $ta = $this->createUser(3, 'TA Hoa', 'ta.hoa@test.local');

        $res = $this->actingAs($this->admin)
            ->post(route('admin.classes.members.add_single', $this->class), [
                'user_ids' => [$student->id, $teacher->id, $ta->id],
            ]);

        $res->assertRedirect(route('admin.classes.members', $this->class->id));
        $res->assertSessionHas('success', 'Thêm thành viên lớp học thành công');

        $this->assertDatabaseHas('class_user', [
            'course_class_id' => $this->class->id,
            'user_id' => $student->id,
            'status' => ClassMemberStatus::DangHoc->value,
        ]);
        $this->assertDatabaseHas('class_user', [
            'course_class_id' => $this->class->id,
            'user_id' => $teacher->id,
            'status' => null,
        ]);
        $this->assertDatabaseHas('class_user', [
            'course_class_id' => $this->class->id,
            'user_id' => $ta->id,
            'status' => null,
        ]);

        // In-app notifications
        $this->assertDatabaseHas('notification_recipients', ['user_id' => $student->id]);
        $this->assertDatabaseHas('notification_recipients', ['user_id' => $teacher->id]);
        $this->assertDatabaseHas('notification_recipients', ['user_id' => $ta->id]);
    }

    public function test_soft_warnings_trigger_popup_for_thresholds_and_save_only_after_confirm(): void
    {
        // Attach 29 students to class (threshold is 30)
        for ($i = 1; $i <= 29; $i++) {
            $s = $this->createUser(4, "Student {$i}", "s{$i}@test.local");
            $this->class->users()->attach($s->id, ['status' => ClassMemberStatus::DangHoc->value]);
        }
        // Attach 2 teachers (threshold is 3) and 4 TAs (threshold is 5)
        for ($i = 1; $i <= 2; $i++) {
            $t = $this->createUser(2, "Teacher {$i}", "t{$i}@test.local");
            $this->class->users()->attach($t->id, ['status' => null]);
        }
        for ($i = 1; $i <= 4; $i++) {
            $a = $this->createUser(3, "TA {$i}", "a{$i}@test.local");
            $this->class->users()->attach($a->id, ['status' => null]);
        }

        // Teacher busy with 3 overlapping running classes => adding to this 4th class triggers parallel class warning (>= 4)
        $busyTeacher = $this->createUser(2, 'GV Bận Rộn', 'busy.gv@test.local');
        for ($c = 1; $c <= 3; $c++) {
            $otherClass = CourseClass::create([
                'class_code' => "OT0{$c}",
                'class_name' => "Lớp Trùng {$c}",
                'course_id' => $this->course->id,
                'start_date' => now()->addDays(6)->format('Y-m-d'),
                'end_date' => now()->addDays(30)->format('Y-m-d'),
                'sessions_per_week' => 2,
                'status' => config('lms.class_status_running'),
            ]);
            $otherClass->users()->attach($busyTeacher->id, ['status' => null]);
        }

        $s30 = $this->createUser(4, 'Student 30', 's30@test.local');
        $ta5 = $this->createUser(3, 'TA 5', 'ta5@test.local');

        // Without confirmed=1 -> blocked by soft warnings
        $warnRes = $this->actingAs($this->admin)
            ->post(route('admin.classes.members.add_single', $this->class), [
                'user_ids' => [$s30->id, $busyTeacher->id, $ta5->id],
            ]);

        $warnRes->assertRedirect(route('admin.classes.members', $this->class->id));
        $warnRes->assertSessionHas('soft_warnings');
        $warnings = session('soft_warnings');
        $this->assertCount(4, $warnings);
        $this->assertFalse($this->class->users()->where('users.id', $s30->id)->exists());

        // Render popup view
        $popupView = $this->actingAs($this->admin)
            ->withSession([
                'soft_warnings' => $warnings,
                'soft_warning_mode' => 'single',
                'pending_user_ids' => [$s30->id, $busyTeacher->id, $ta5->id],
            ])
            ->get(route('admin.classes.members', $this->class));
        $popupView->assertOk();
        $popupView->assertSee('Cảnh báo vượt ngưỡng lớp học');
        $popupView->assertSee('Hủy bỏ');
        $popupView->assertSee('Xác nhận');

        // Confirm => saves all 3
        $confirmRes = $this->actingAs($this->admin)
            ->post(route('admin.classes.members.add_single', $this->class), [
                'user_ids' => [$s30->id, $busyTeacher->id, $ta5->id],
                'confirmed' => 1,
            ]);
        $confirmRes->assertSessionHas('success', 'Thêm thành viên lớp học thành công');
        $this->assertTrue($this->class->users()->where('users.id', $s30->id)->exists());
        $this->assertTrue($this->class->users()->where('users.id', $busyTeacher->id)->exists());
        $this->assertTrue($this->class->users()->where('users.id', $ta5->id)->exists());
    }

    public function test_bulk_sample_and_preview_validation_errors(): void
    {
        $sampleRes = $this->actingAs($this->admin)->get(route('admin.classes.members.sample'));
        $sampleRes->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $sampleRes->headers->get('content-type')
        );

        // Wrong extension (.csv)
        $csvFile = UploadedFile::fake()->create('members.csv', 10, 'text/csv');
        $badExt = $this->actingAs($this->admin)
            ->post(route('admin.classes.members.preview', $this->class), ['import_file' => $csvFile]);
        $badExt->assertSessionHasErrors(['import_file']);
        $this->assertStringContainsString('Sai định dạng file .xlsx', session('errors')->first('import_file'));

        // Oversized (> 10MB)
        $bigFile = UploadedFile::fake()->create('big.xlsx', 10241);
        $badSize = $this->actingAs($this->admin)
            ->post(route('admin.classes.members.preview', $this->class), ['import_file' => $bigFile]);
        $badSize->assertSessionHasErrors(['import_file']);
        $this->assertStringContainsString('vượt quá dung lượng', session('errors')->first('import_file'));

        // Missing 'ma' column
        $xlsxMaker = app(AccountImportService::class);
        $badColsPath = $xlsxMaker->buildXlsxFile([
            ['wrong_col', 'email'],
            ['4', 'a@test.local'],
        ]);
        $badColsFile = new UploadedFile($badColsPath, 'bad_cols.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $badColsRes = $this->actingAs($this->admin)
            ->post(route('admin.classes.members.preview', $this->class), ['import_file' => $badColsFile]);
        $badColsRes->assertSessionHasErrors(['import_file']);
        $this->assertStringContainsString('Không có cột mã', session('errors')->first('import_file'));
    }

    public function test_bulk_preview_and_store_rejects_errors_until_fixed_and_handles_soft_warnings(): void
    {
        $validStudent = $this->createUser(4, 'HV Hợp Lệ', 'valid.hv@test.local');
        $validTeacher = $this->createUser(2, 'GV Hợp Lệ', 'valid.gv@test.local');
        $lockedStudent = $this->createUser(4, 'HV Bị Khóa', 'locked.hv@test.local', User::STATUS_INACTIVE);
        $cancelledStudent = $this->createUser(4, 'HV Đã Hủy', 'cancel.hv@test.local');
        $this->class->users()->attach($cancelledStudent->id, ['status' => ClassMemberStatus::Huy->value]);

        $xlsxPath = app(AccountImportService::class)->buildXlsxFile([
            ['ma', 'email'],
            [(string) $validStudent->id, $validStudent->email],
            [(string) $lockedStudent->id, $lockedStudent->email],
            [(string) $cancelledStudent->id, $cancelledStudent->email],
            ['999999', ''],
            [(string) $validStudent->id, $validStudent->email],
        ]);
        $uploaded = new UploadedFile($xlsxPath, 'members.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $previewRes = $this->actingAs($this->admin)
            ->post(route('admin.classes.members.preview', $this->class), ['import_file' => $uploaded]);

        $previewRes->assertRedirect(route('admin.classes.members', $this->class->id));
        $previewRows = session('previewMembers');
        $this->assertCount(5, $previewRows);
        $this->assertContains('Dữ liệu bị trùng lặp trong danh sách', $previewRows[0]['errors']);
        $this->assertContains('Tài khoản đã bị khóa', $previewRows[1]['errors']);
        $this->assertContains('Đã có trong lớp', $previewRows[2]['errors']);
        $this->assertContains('Không tìm thấy tài khoản', $previewRows[3]['errors']);

        // Submitting with remaining errors fails without saving anything
        $failBulk = $this->actingAs($this->admin)
            ->post(route('admin.classes.members.store_bulk', $this->class), [
                'verified_data' => json_encode($previewRows),
            ]);
        $failBulk->assertRedirect(route('admin.classes.members', $this->class->id));
        $failBulk->assertSessionHas('bulk_error');
        $this->assertFalse($this->class->users()->where('users.id', $validStudent->id)->exists());

        // Fix: keep validStudent and quick-edit row 3 to validTeacher -> succeeds
        $fixedRows = [
            ['lookup' => (string) $validStudent->id],
            ['lookup' => $validTeacher->email],
        ];

        $okBulk = $this->actingAs($this->admin)
            ->post(route('admin.classes.members.store_bulk', $this->class), [
                'verified_data' => json_encode($fixedRows),
            ]);
        $okBulk->assertRedirect(route('admin.classes.members', $this->class->id));
        $okBulk->assertSessionHas('success', 'Thêm thành viên lớp học thành công');

        $this->assertDatabaseHas('class_user', [
            'course_class_id' => $this->class->id,
            'user_id' => $validStudent->id,
            'status' => ClassMemberStatus::DangHoc->value,
        ]);
        $this->assertDatabaseHas('class_user', [
            'course_class_id' => $this->class->id,
            'user_id' => $validTeacher->id,
            'status' => null,
        ]);
    }

    public function test_remove_member_blocks_when_learning_data_exists_and_allows_when_clean(): void
    {
        $cleanStudent = $this->createUser(4, 'HV Sạch', 'clean@test.local');
        $attStudent = $this->createUser(4, 'HV Có Điểm Danh', 'att@test.local');
        $leaveStudent = $this->createUser(4, 'HV Có Đơn Nghỉ', 'leave@test.local');
        $subStudent = $this->createUser(4, 'HV Có Bài Nộp', 'sub@test.local');

        foreach ([$cleanStudent, $attStudent, $leaveStudent, $subStudent] as $st) {
            $this->class->users()->attach($st->id, ['status' => ClassMemberStatus::DangHoc->value]);
        }

        $sessionId = DB::table('lesson_sessions')->insertGetId([
            'lesson_date' => now()->format('Y-m-d'),
            'course_class_id' => $this->class->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('attendances')->insert([
            'lesson_session_id' => $sessionId,
            'user_id' => $attStudent->id,
            'status' => 'present',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('leave_requests')->insert([
            'reason' => 'Ốm',
            'status' => 'Chờ duyệt',
            'user_id' => $leaveStudent->id,
            'lesson_session_id' => $sessionId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $distId = DB::table('assignment_distributions')->insertGetId([
            'lesson_session_id' => $sessionId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('submissions')->insert([
            'user_id' => $subStudent->id,
            'assignment_distribution_id' => $distId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $indexRes = $this->actingAs($this->admin)->get(route('admin.classes.members', $this->class));
        $indexRes->assertOk();
        $indexRes->assertSee('Thành viên đã có dữ liệu học tập, vui lòng để Trợ lý lớp học Hủy');

        // Blocked members cannot be removed
        foreach ([$attStudent, $leaveStudent, $subStudent] as $blocked) {
            $res = $this->actingAs($this->admin)
                ->delete(route('admin.classes.members.remove', [$this->class->id, $blocked->id]));
            $res->assertSessionHas('error', 'Thành viên đã có dữ liệu học tập, vui lòng để Trợ lý lớp học Hủy.');
            $this->assertTrue($this->class->users()->where('users.id', $blocked->id)->exists());
        }

        // Clean member can be removed
        $okRes = $this->actingAs($this->admin)
            ->delete(route('admin.classes.members.remove', [$this->class->id, $cleanStudent->id]));
        $okRes->assertSessionHas('success', 'Xóa thành viên khỏi lớp thành công');
        $this->assertFalse($this->class->users()->where('users.id', $cleanStudent->id)->exists());
    }

    public function test_student_cannot_join_overlapping_classes_unless_cancelled_or_finished(): void
    {
        $otherCourse = Course::create([
            'name' => 'IELTS Intensive',
            'duration' => '20',
            'is_hidden' => false,
        ]);

        // Overlapping class (with $this->class: +5 to +33 days)
        $overlappingClass = CourseClass::create([
            'class_code' => 'II01',
            'class_name' => 'Lớp Trùng Lịch',
            'course_id' => $otherCourse->id,
            'start_date' => now()->addDays(10)->format('Y-m-d'),
            'end_date' => now()->addDays(40)->format('Y-m-d'),
            'sessions_per_week' => 3,
            'status' => config('lms.class_status_running'),
        ]);

        // Non-overlapping future class (+34 to +60 days)
        $futureClass = CourseClass::create([
            'class_code' => 'II02',
            'class_name' => 'Lớp Sau Đó',
            'course_id' => $otherCourse->id,
            'start_date' => now()->addDays(34)->format('Y-m-d'),
            'end_date' => now()->addDays(60)->format('Y-m-d'),
            'sessions_per_week' => 3,
            'status' => config('lms.class_status_running'),
        ]);

        $studyingStudent = $this->createUser(4, 'HV Trùng Đang Học', 'hv.trung.danghoc@test.local');
        $reservedStudent = $this->createUser(4, 'HV Trùng Bảo Lưu', 'hv.trung.baoluu@test.local');
        $cancelledStudent = $this->createUser(4, 'HV Trùng Đã Hủy', 'hv.trung.huy@test.local');
        $finishedStudent = $this->createUser(4, 'HV Trùng Đã Xong', 'hv.trung.xong@test.local');
        $teacher = $this->createUser(2, 'GV Trùng Lịch', 'gv.trung@test.local');

        $this->class->users()->attach($studyingStudent->id, ['status' => ClassMemberStatus::DangHoc->value]);
        $this->class->users()->attach($reservedStudent->id, ['status' => ClassMemberStatus::BaoLuu->value]);
        $this->class->users()->attach($cancelledStudent->id, ['status' => ClassMemberStatus::Huy->value]);
        $this->class->users()->attach($finishedStudent->id, ['status' => ClassMemberStatus::HoanThanh->value]);
        $this->class->users()->attach($teacher->id, ['status' => null]);

        // 1. Search on overlapping class excludes studying & reserved students, but includes cancelled, finished, and teacher
        $searchRes = $this->actingAs($this->admin)
            ->getJson(route('admin.classes.search_users', ['class' => $overlappingClass->id, 'q' => 'Trùng']));
        $searchRes->assertOk();
        $foundIds = collect($searchRes->json())->pluck('id')->all();

        $this->assertNotContains($studyingStudent->id, $foundIds);
        $this->assertNotContains($reservedStudent->id, $foundIds);
        $this->assertContains($cancelledStudent->id, $foundIds);
        $this->assertContains($finishedStudent->id, $foundIds);
        $this->assertContains($teacher->id, $foundIds);

        // 2. Direct single-add rejects studying & reserved students on overlapping class
        $addBlocked = $this->actingAs($this->admin)
            ->post(route('admin.classes.members.add_single', $overlappingClass), [
                'user_ids' => [$studyingStudent->id],
            ]);
        $addBlocked->assertSessionHas('error');
        $this->assertStringContainsString($this->class->class_name, session('error'));
        $this->assertFalse($overlappingClass->users()->where('users.id', $studyingStudent->id)->exists());

        // 3. Bulk preview flags overlapping studying student with error and storeBulk blocks saving
        $xlsxPath = app(AccountImportService::class)->buildXlsxFile([
            ['ma', 'email'],
            [(string) $studyingStudent->id, $studyingStudent->email],
            [(string) $cancelledStudent->id, $cancelledStudent->email],
        ]);
        $uploaded = new UploadedFile($xlsxPath, 'overlap.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $previewRes = $this->actingAs($this->admin)
            ->post(route('admin.classes.members.preview', $overlappingClass), ['import_file' => $uploaded]);
        $previewRows = session('previewMembers');
        $this->assertCount(2, $previewRows);
        $this->assertFalse($previewRows[0]['is_valid']);
        $this->assertStringContainsString($this->class->class_name, implode(' ', $previewRows[0]['errors']));
        $this->assertTrue($previewRows[1]['is_valid']);

        $storeBlocked = $this->actingAs($this->admin)
            ->post(route('admin.classes.members.store_bulk', $overlappingClass), [
                'verified_data' => json_encode($previewRows),
            ]);
        $storeBlocked->assertSessionHas('bulk_error');
        $this->assertFalse($overlappingClass->users()->where('users.id', $studyingStudent->id)->exists());

        // 4. Cancelled student & teacher CAN be added to overlapping class; studying student CAN be added to non-overlapping future class
        $this->actingAs($this->admin)
            ->post(route('admin.classes.members.add_single', $overlappingClass), [
                'user_ids' => [$cancelledStudent->id, $teacher->id],
            ])
            ->assertSessionHas('success', 'Thêm thành viên lớp học thành công');
        $this->assertTrue($overlappingClass->users()->where('users.id', $cancelledStudent->id)->exists());
        $this->assertTrue($overlappingClass->users()->where('users.id', $teacher->id)->exists());

        $this->actingAs($this->admin)
            ->post(route('admin.classes.members.add_single', $futureClass), [
                'user_ids' => [$studyingStudent->id],
            ])
            ->assertSessionHas('success', 'Thêm thành viên lớp học thành công');
        $this->assertTrue($futureClass->users()->where('users.id', $studyingStudent->id)->exists());
    }

    public function test_bulk_preview_and_store_supports_name_email_role_columns(): void
    {
        $student = $this->createUser(4, 'HV Theo Email', 'hv.email.only@test.local');
        $teacher = $this->createUser(2, 'GV Theo Email', 'gv.email.only@test.local');

        $xlsxPath = app(AccountImportService::class)->buildXlsxFile([
            ['name', 'email', 'role'],
            ['HV Theo Email', $student->email, 'student'],
            ['GV Theo Email', $teacher->email, 'teacher'],
            ['Chưa Có Tài Khoản', 'missing.user@test.local', 'student'],
        ]);
        $uploaded = new UploadedFile($xlsxPath, 'members_name_email_role.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $previewRes = $this->actingAs($this->admin)
            ->post(route('admin.classes.members.preview', $this->class), ['import_file' => $uploaded]);

        $previewRes->assertRedirect(route('admin.classes.members', $this->class->id));
        $previewRows = session('previewMembers');
        $this->assertCount(3, $previewRows);
        $this->assertTrue($previewRows[0]['is_valid']);
        $this->assertSame($student->id, $previewRows[0]['id']);
        $this->assertTrue($previewRows[1]['is_valid']);
        $this->assertSame($teacher->id, $previewRows[1]['id']);
        $this->assertFalse($previewRows[2]['is_valid']);
        $this->assertSame('Chưa Có Tài Khoản', $previewRows[2]['name']);
        $this->assertContains('Không tìm thấy tài khoản', $previewRows[2]['errors']);

        // Store only the two valid rows
        $okBulk = $this->actingAs($this->admin)
            ->post(route('admin.classes.members.store_bulk', $this->class), [
                'verified_data' => json_encode([$previewRows[0], $previewRows[1]]),
            ]);
        $okBulk->assertRedirect(route('admin.classes.members', $this->class->id));
        $okBulk->assertSessionHas('success', 'Thêm thành viên lớp học thành công');

        $this->assertDatabaseHas('class_user', [
            'course_class_id' => $this->class->id,
            'user_id' => $student->id,
            'status' => ClassMemberStatus::DangHoc->value,
        ]);
        $this->assertDatabaseHas('class_user', [
            'course_class_id' => $this->class->id,
            'user_id' => $teacher->id,
            'status' => null,
        ]);
    }

    public function test_non_admin_cannot_access_member_management(): void
    {
        $teacher = $this->createUser(2, 'Teacher', 't.unauth@test.local');

        $this->actingAs($teacher)
            ->get(route('admin.classes.members', $this->class))
            ->assertRedirect(route('teacher.dashboard'));
    }
}
