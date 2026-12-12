<?php

namespace Tests\Feature\Admin;

use App\Enums\ClassMemberStatus;
use App\Models\User;
use App\Services\AccountImportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    private User $admin;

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
            'name' => 'Admin Test',
            'email' => 'admin@test.local',
            'password' => Hash::make('admin@test.local'),
            'role_id' => 1,
            'status' => User::STATUS_ACTIVE,
        ]);
    }

    private function createMinimalSchema(): void
    {
        foreach (['notification_recipients', 'submissions', 'class_user', 'course_classes', 'courses', 'users', 'roles'] as $table) {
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
            $table->string('gender', 10)->nullable();
            $table->date('dob')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('avatar')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('status')->default('active');
            $table->foreignId('role_id')->constrained('roles')->onDelete('cascade');
            $table->unsignedBigInteger('qualification_id')->nullable();
            $table->rememberToken();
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

        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->unsignedBigInteger('assignment_distribution_id')->nullable();
            $table->timestamps();
        });

        Schema::create('notification_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    public function test_admin_can_search_accounts_and_buttons_follow_rules(): void
    {
        $teacher = User::create([
            'name' => 'Giáo viên A',
            'email' => 'gva@test.local',
            'password' => Hash::make('gva@test.local'),
            'role_id' => 2,
            'status' => User::STATUS_ACTIVE,
        ]);

        $lockedStudent = User::create([
            'name' => 'Học viên Bị Khóa',
            'email' => 'hvlocked@test.local',
            'password' => Hash::make('hvlocked@test.local'),
            'role_id' => 4,
            'status' => User::STATUS_INACTIVE,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.accounts.index'));
        $response->assertOk();
        $response->assertSee($teacher->name);
        $response->assertSee($lockedStudent->name);
        $response->assertSee('Mở khóa');
        $response->assertSee(route('admin.accounts.destroy', $teacher->id));
        $response->assertDontSee("action: '" . route('admin.accounts.destroy', $this->admin->id) . "'", false);
        $response->assertDontSee(route('admin.accounts.toggleStatus', $this->admin->id));

        // Search by name
        $searchRes = $this->actingAs($this->admin)->get(route('admin.accounts.index', ['search' => 'Giáo viên A']));
        $searchRes->assertOk();
        $searchRes->assertSee('gva@test.local');
        $searchRes->assertDontSee('hvlocked@test.local');

        // Search by ID
        $idRes = $this->actingAs($this->admin)->get(route('admin.accounts.index', ['search' => (string) $lockedStudent->id]));
        $idRes->assertOk();
        $idRes->assertSee('hvlocked@test.local');
    }

    public function test_admin_can_create_single_account_with_default_password_as_email(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.accounts.store'), [
            'name' => 'Nguyễn Văn An',
            'email' => 'an.nguyen@example.com',
            'role' => 'student',
        ]);

        $response->assertRedirect(route('admin.accounts.index'));
        $response->assertSessionHas('success', 'Tạo tài khoản thành công');

        $created = User::where('email', 'an.nguyen@example.com')->first();
        $this->assertNotNull($created);
        $this->assertSame(4, $created->role_id);
        $this->assertSame(User::STATUS_ACTIVE, $created->status);
        $this->assertTrue(Hash::check('an.nguyen@example.com', $created->password));
    }

    public function test_single_account_validation_shows_errors_for_invalid_inputs(): void
    {
        User::create([
            'name' => 'Existing User',
            'email' => 'exists@example.com',
            'password' => Hash::make('exists@example.com'),
            'role_id' => 4,
            'status' => User::STATUS_ACTIVE,
        ]);

        // Empty fields
        $resEmpty = $this->actingAs($this->admin)
            ->from(route('admin.accounts.create'))
            ->post(route('admin.accounts.store'), [
                'name' => '',
                'email' => '',
                'role' => '',
            ]);
        $resEmpty->assertSessionHasErrors(['name', 'email', 'role']);

        // Invalid email and duplicate email
        $resBadEmail = $this->actingAs($this->admin)
            ->from(route('admin.accounts.create'))
            ->post(route('admin.accounts.store'), [
                'name' => 'Test',
                'email' => 'not-an-email',
                'role' => 'teacher',
            ]);
        $resBadEmail->assertSessionHasErrors(['email']);

        $resDup = $this->actingAs($this->admin)
            ->from(route('admin.accounts.create'))
            ->post(route('admin.accounts.store'), [
                'name' => 'Test',
                'email' => 'exists@example.com',
                'role' => 'teacher',
            ]);
        $resDup->assertSessionHasErrors(['email']);
    }

    public function test_sample_xlsx_download_returns_valid_xlsx(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.accounts.sample'));
        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('content-type')
        );
    }

    public function test_bulk_preview_rejects_invalid_extension_and_oversized_file(): void
    {
        $csvFile = UploadedFile::fake()->create('accounts.csv', 10, 'text/csv');
        $resFormat = $this->actingAs($this->admin)
            ->from(route('admin.accounts.create'))
            ->post(route('admin.accounts.preview'), ['import_file' => $csvFile]);
        $resFormat->assertSessionHasErrors(['import_file']);
        $this->assertStringContainsString(
            'Sai định dạng file .xlsx',
            session('errors')->first('import_file')
        );

        // Size > 10MB (10240 KB)
        $bigFile = UploadedFile::fake()->create('big.xlsx', 10241);
        $resSize = $this->actingAs($this->admin)
            ->from(route('admin.accounts.create'))
            ->post(route('admin.accounts.preview'), ['import_file' => $bigFile]);
        $resSize->assertSessionHasErrors(['import_file']);
        $this->assertStringContainsString(
            'Vượt quá dung lượng',
            session('errors')->first('import_file')
        );
    }

    public function test_bulk_preview_rejects_invalid_column_structure(): void
    {
        $service = app(AccountImportService::class);
        $xlsxPath = $service->buildXlsxFile([
            ['name', 'wrong_col', 'role'],
            ['Nguyen A', 'a@example.com', 'student'],
        ]);

        $uploaded = new UploadedFile($xlsxPath, 'bad_cols.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $response = $this->actingAs($this->admin)
            ->from(route('admin.accounts.create'))
            ->post(route('admin.accounts.preview'), ['import_file' => $uploaded]);

        $response->assertSessionHasErrors(['import_file']);
        $this->assertStringContainsString("Cột 'email' không hợp lệ", session('errors')->first('import_file'));
    }

    public function test_bulk_preview_displays_valid_and_invalid_rows_and_store_bulk_validates_again(): void
    {
        User::create([
            'name' => 'Đã tồn tại',
            'email' => 'taken@example.com',
            'password' => Hash::make('taken@example.com'),
            'role_id' => 4,
            'status' => User::STATUS_ACTIVE,
        ]);

        $service = app(AccountImportService::class);
        $xlsxPath = $service->buildXlsxFile([
            ['name', 'email', 'role'],
            ['Học viên Một', 'hv1@example.com', 'student'],
            ['Trùng Email', 'taken@example.com', 'teacher'],
            ['', 'missing@example.com', 'ta'],
            ['Sai Email', 'bad-email', 'student'],
        ]);

        $uploaded = new UploadedFile($xlsxPath, 'accounts.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $previewRes = $this->actingAs($this->admin)
            ->post(route('admin.accounts.preview'), ['import_file' => $uploaded]);

        $previewRes->assertRedirect(route('admin.accounts.create'));
        $previewUsers = session('previewUsers');
        $this->assertCount(4, $previewUsers);
        $this->assertEmpty($previewUsers[0]['errors']);
        $this->assertSame('hv1@example.com', $previewUsers[0]['password']);
        $this->assertContains('Email đã tồn tại trong hệ thống', $previewUsers[1]['errors']);
        $this->assertContains('Thông tin bị thiếu', $previewUsers[2]['errors']);
        $this->assertContains('Email sai định dạng', $previewUsers[3]['errors']);

        // Verify create view renders the preview table with error rows
        $renderedPreview = $this->actingAs($this->admin)
            ->withSession(['previewUsers' => $previewUsers])
            ->get(route('admin.accounts.create'));
        $renderedPreview->assertOk();
        $renderedPreview->assertSee('Danh sách xem trước');
        $renderedPreview->assertSee('hv1@example.com');

        // Submitting invalid preview rows fails and returns to preview without creating partial users
        $failStore = $this->actingAs($this->admin)->post(route('admin.accounts.store_bulk'), [
            'verified_data' => json_encode($previewUsers),
        ]);
        $failStore->assertRedirect(route('admin.accounts.create'));
        $failStore->assertSessionHas('bulk_error');
        $this->assertNull(User::where('email', 'hv1@example.com')->first());

        // Fix row 2, delete rows 1 & 3 -> only valid rows remain -> storeBulk succeeds
        $fixedRows = [
            $previewUsers[0],
            [
                'id' => $previewUsers[2]['id'],
                'name' => 'Trợ lý Mới',
                'email' => 'ta.new@example.com',
                'role' => 'ta',
            ],
        ];

        $successStore = $this->actingAs($this->admin)->post(route('admin.accounts.store_bulk'), [
            'verified_data' => json_encode($fixedRows),
        ]);
        $successStore->assertRedirect(route('admin.accounts.index'));
        $successStore->assertSessionHas('success', 'Tạo tài khoản thành công');

        $hv1 = User::where('email', 'hv1@example.com')->first();
        $taNew = User::where('email', 'ta.new@example.com')->first();
        $this->assertNotNull($hv1);
        $this->assertNotNull($taNew);
        $this->assertSame(3, $taNew->role_id);
        $this->assertTrue(Hash::check('hv1@example.com', $hv1->password));
        $this->assertTrue(Hash::check('ta.new@example.com', $taNew->password));
    }

    public function test_lock_and_unlock_respect_role_constraints(): void
    {
        $courseId = DB::table('courses')->insertGetId([
            'name' => 'IELTS Foundation',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $runningClassId = DB::table('course_classes')->insertGetId([
            'class_name' => 'Lớp Đang Chạy 01',
            'status' => config('lms.class_status_running'),
            'course_id' => $courseId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $endedClassId = DB::table('course_classes')->insertGetId([
            'class_name' => 'Lớp Đã Kết Thúc 01',
            'status' => config('lms.class_status_ended'),
            'course_id' => $courseId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $teacher = User::create([
            'name' => 'GV Ràng Buộc',
            'email' => 'gv.locked@test.local',
            'password' => Hash::make('gv.locked@test.local'),
            'role_id' => 2,
            'status' => User::STATUS_ACTIVE,
        ]);

        DB::table('class_user')->insert([
            'course_class_id' => $runningClassId,
            'user_id' => $teacher->id,
            'status' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // TH1: Blocked teacher lock (class not ended: running or upcoming)
        $blockRes = $this->actingAs($this->admin)->patch(route('admin.accounts.toggleStatus', $teacher));
        $blockRes->assertSessionHas(
            'error',
            'Không thể khóa tài khoản này do đang phụ trách các lớp học: [Lớp Đang Chạy 01]. Vui lòng chuyển lớp hoặc xóa thành viên khỏi lớp trước khi thực hiện.'
        );
        $this->assertSame(User::STATUS_ACTIVE, $teacher->fresh()->status);

        // TH1: Blocked TA lock when assigned to upcoming class (not ended)
        $upcomingClassId = DB::table('course_classes')->insertGetId([
            'class_name' => 'Lớp A Sắp Mở',
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addMonths(2)->toDateString(),
            'status' => config('lms.class_status_running'),
            'course_id' => $courseId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $ta = User::create([
            'name' => 'TA Ràng Buộc',
            'email' => 'ta.locked@test.local',
            'password' => Hash::make('ta.locked@test.local'),
            'role_id' => 3,
            'status' => User::STATUS_ACTIVE,
        ]);
        DB::table('class_user')->insert([
            'course_class_id' => $upcomingClassId,
            'user_id' => $ta->id,
            'status' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $taBlockRes = $this->actingAs($this->admin)->patch(route('admin.accounts.toggleStatus', $ta));
        $taBlockRes->assertSessionHas(
            'error',
            'Không thể khóa tài khoản này do đang phụ trách các lớp học: [Lớp A Sắp Mở]. Vui lòng chuyển lớp hoặc xóa thành viên khỏi lớp trước khi thực hiện.'
        );
        $this->assertSame(User::STATUS_ACTIVE, $ta->fresh()->status);

        // TH2: Student in "Đang học", "Bảo lưu", or "Tiếp tục học" is blocked with student-specific message
        $studentActive = User::create([
            'name' => 'HV Đang Học',
            'email' => 'hv.active@test.local',
            'password' => Hash::make('hv.active@test.local'),
            'role_id' => 4,
            'status' => User::STATUS_ACTIVE,
        ]);
        DB::table('class_user')->insert([
            [
                'course_class_id' => $runningClassId,
                'user_id' => $studentActive->id,
                'status' => ClassMemberStatus::DangHoc->value,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'course_class_id' => $upcomingClassId,
                'user_id' => $studentActive->id,
                'status' => ClassMemberStatus::BaoLuu->value,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        $studentBlock = $this->actingAs($this->admin)->patch(route('admin.accounts.toggleStatus', $studentActive));
        $studentBlock->assertSessionHas(
            'error',
            'Không thể khóa tài khoản này do học viên đang có trạng thái Đang học/Bảo lưu/Tiếp tục học tại các lớp: [Lớp A Sắp Mở], [Lớp Đang Chạy 01]. Vui lòng cập nhật trạng thái học viên trong lớp trước khi thực hiện.'
        );
        $this->assertSame(User::STATUS_ACTIVE, $studentActive->fresh()->status);

        // TH2: Student in "Tiếp tục học" is also blocked
        $studentResumed = User::create([
            'name' => 'HV Tiếp Tục Học',
            'email' => 'hv.resumed@test.local',
            'password' => Hash::make('hv.resumed@test.local'),
            'role_id' => 4,
            'status' => User::STATUS_ACTIVE,
        ]);
        DB::table('class_user')->insert([
            'course_class_id' => $runningClassId,
            'user_id' => $studentResumed->id,
            'status' => ClassMemberStatus::TiepTucHoc->value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $resumedBlock = $this->actingAs($this->admin)->patch(route('admin.accounts.toggleStatus', $studentResumed));
        $resumedBlock->assertSessionHas(
            'error',
            'Không thể khóa tài khoản này do học viên đang có trạng thái Đang học/Bảo lưu/Tiếp tục học tại các lớp: [Lớp Đang Chạy 01]. Vui lòng cập nhật trạng thái học viên trong lớp trước khi thực hiện.'
        );
        $this->assertSame(User::STATUS_ACTIVE, $studentResumed->fresh()->status);

        // TH3: Student only in Hoàn thành / Hủy class CAN be locked (with confirm modal in index) and unlocked
        $studentDone = User::create([
            'name' => 'HV Hoàn Thành',
            'email' => 'hv.done@test.local',
            'password' => Hash::make('hv.done@test.local'),
            'role_id' => 4,
            'status' => User::STATUS_ACTIVE,
        ]);
        DB::table('class_user')->insert([
            [
                'course_class_id' => $endedClassId,
                'user_id' => $studentDone->id,
                'status' => ClassMemberStatus::HoanThanh->value,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'course_class_id' => $runningClassId,
                'user_id' => $studentDone->id,
                'status' => ClassMemberStatus::Huy->value,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $indexRes = $this->actingAs($this->admin)->get(route('admin.accounts.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('Xác nhận khóa tài khoản');

        $lockOk = $this->actingAs($this->admin)->patch(route('admin.accounts.toggleStatus', $studentDone));
        $lockOk->assertSessionHas('success', 'Khóa tài khoản thành công');
        $this->assertSame(User::STATUS_INACTIVE, $studentDone->fresh()->status);

        $unlockOk = $this->actingAs($this->admin)->patch(route('admin.accounts.toggleStatus', $studentDone));
        $unlockOk->assertSessionHas('success', 'Mở khóa tài khoản thành công');
        $this->assertSame(User::STATUS_ACTIVE, $studentDone->fresh()->status);

        // TH3: Teacher only assigned to ended class CAN be locked
        $teacherEnded = User::create([
            'name' => 'GV Lớp Đã Kết Thúc',
            'email' => 'gv.ended@test.local',
            'password' => Hash::make('gv.ended@test.local'),
            'role_id' => 2,
            'status' => User::STATUS_ACTIVE,
        ]);
        DB::table('class_user')->insert([
            'course_class_id' => $endedClassId,
            'user_id' => $teacherEnded->id,
            'status' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $lockTeacherOk = $this->actingAs($this->admin)->patch(route('admin.accounts.toggleStatus', $teacherEnded));
        $lockTeacherOk->assertSessionHas('success', 'Khóa tài khoản thành công');
        $this->assertSame(User::STATUS_INACTIVE, $teacherEnded->fresh()->status);

        // Cannot lock admin
        $otherAdmin = User::create([
            'name' => 'Admin Khác',
            'email' => 'admin2@test.local',
            'password' => Hash::make('admin2@test.local'),
            'role_id' => 1,
            'status' => User::STATUS_ACTIVE,
        ]);
        $adminLock = $this->actingAs($this->admin)->patch(route('admin.accounts.toggleStatus', $otherAdmin));
        $adminLock->assertSessionHas('error');
        $this->assertSame(User::STATUS_ACTIVE, $otherAdmin->fresh()->status);
    }

    public function test_delete_account_respects_data_constraints(): void
    {
        $courseId = DB::table('courses')->insertGetId([
            'name' => 'IELTS',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $classId = DB::table('course_classes')->insertGetId([
            'class_name' => 'Lớp 1',
            'status' => config('lms.class_status_ended'),
            'course_id' => $courseId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Student with class_user (even Hoàn thành) cannot be deleted per 05_GHI_CHU_TONG_HOP & AccountLockService
        $studentWithClass = User::create([
            'name' => 'HV Có Lớp',
            'email' => 'hv.class@test.local',
            'password' => Hash::make('hv.class@test.local'),
            'role_id' => 4,
            'status' => User::STATUS_ACTIVE,
        ]);
        DB::table('class_user')->insert([
            'course_class_id' => $classId,
            'user_id' => $studentWithClass->id,
            'status' => ClassMemberStatus::HoanThanh->value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $failDel = $this->actingAs($this->admin)->delete(route('admin.accounts.destroy', $studentWithClass));
        $failDel->assertSessionHas('error');
        $this->assertNotNull(User::find($studentWithClass->id));

        // Student without class_user BUT with submissions cannot be deleted
        $studentWithSubmission = User::create([
            'name' => 'HV Có Bài Nộp',
            'email' => 'hv.sub@test.local',
            'password' => Hash::make('hv.sub@test.local'),
            'role_id' => 4,
            'status' => User::STATUS_ACTIVE,
        ]);
        DB::table('submissions')->insert([
            'user_id' => $studentWithSubmission->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $failDelSub = $this->actingAs($this->admin)->delete(route('admin.accounts.destroy', $studentWithSubmission));
        $failDelSub->assertSessionHas('error');
        $this->assertNotNull(User::find($studentWithSubmission->id));

        // Clean student with no class and no submissions can be deleted
        $cleanStudent = User::create([
            'name' => 'HV Sạch',
            'email' => 'hv.clean@test.local',
            'password' => Hash::make('hv.clean@test.local'),
            'role_id' => 4,
            'status' => User::STATUS_ACTIVE,
        ]);

        $okDel = $this->actingAs($this->admin)->delete(route('admin.accounts.destroy', $cleanStudent));
        $okDel->assertSessionHas('success', 'Xóa tài khoản thành công');
        $this->assertNull(User::find($cleanStudent->id));
    }

    public function test_create_view_renders_default_single_tab_and_preview_tab(): void
    {
        $createRes = $this->actingAs($this->admin)->get(route('admin.accounts.create'));
        $createRes->assertOk();
        $createRes->assertSee('Tạo lẻ');
        $createRes->assertSee('Tạo hàng loạt');
        $createRes->assertSee('Xác nhận tạo');
        $createRes->assertSee('Tải file Excel mẫu (.xlsx)');
    }

    public function test_admin_can_view_account_detail_with_classes_and_index_disables_blocked_lock_button(): void
    {
        $courseId = DB::table('courses')->insertGetId([
            'name' => 'IELTS Intensive',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $runningClassId = DB::table('course_classes')->insertGetId([
            'class_name' => 'Lớp Intensive 01',
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(25)->toDateString(),
            'status' => config('lms.class_status_running'),
            'course_id' => $courseId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $student = User::create([
            'name' => 'Nguyễn Minh Anh',
            'email' => 'minhanh@test.local',
            'phone' => '0987654321',
            'gender' => 'Nữ',
            'dob' => '2004-05-15',
            'password' => Hash::make('minhanh@test.local'),
            'role_id' => 4,
            'status' => User::STATUS_ACTIVE,
        ]);

        DB::table('class_user')->insert([
            'course_class_id' => $runningClassId,
            'user_id' => $student->id,
            'status' => ClassMemberStatus::DangHoc->value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Index links to show and renders disabled lock button (no active PATCH form for blocked user)
        $indexRes = $this->actingAs($this->admin)->get(route('admin.accounts.index'));
        $indexRes->assertOk();
        $indexRes->assertSee(route('admin.accounts.show', $student->id));
        $indexRes->assertSee('cursor-not-allowed');
        $indexRes->assertDontSee('action="' . route('admin.accounts.toggleStatus', $student->id) . '"', false);

        // Detail page shows profile info, enrolled classes, and lock block notice
        $showRes = $this->actingAs($this->admin)->get(route('admin.accounts.show', $student->id));
        $showRes->assertOk();
        $showRes->assertSee('Nguyễn Minh Anh');
        $showRes->assertSee('minhanh@test.local');
        $showRes->assertSee('0987654321');
        $showRes->assertSee('15/05/2004');
        $showRes->assertSee('Lớp Intensive 01');
        $showRes->assertSee('IELTS Intensive');
        $showRes->assertSee(ClassMemberStatus::DangHoc->value);
        $showRes->assertSee('Không thể khóa tài khoản này');
    }
}
