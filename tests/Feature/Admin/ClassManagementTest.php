<?php

namespace Tests\Feature\Admin;

use App\Enums\ClassMemberStatus;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\User;
use App\Services\ClassService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClassManagementTest extends TestCase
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
            'name' => 'Admin Class Test',
            'email' => 'admin.class@test.local',
            'password' => Hash::make('password'),
            'role_id' => 1,
            'status' => User::STATUS_ACTIVE,
        ]);
    }

    private function createMinimalSchema(): void
    {
        $tables = [
            'notification_recipients',
            'learning_results',
            'assignment_distributions',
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
            $table->text('description')->nullable();
            $table->text('output_target')->nullable();
            $table->decimal('output_overall', 3, 1)->nullable();
            $table->decimal('target_listening', 3, 1)->nullable();
            $table->decimal('target_reading', 3, 1)->nullable();
            $table->decimal('target_writing', 3, 1)->nullable();
            $table->decimal('target_speaking', 3, 1)->nullable();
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
            $table->string('room')->nullable();
            $table->text('description')->nullable();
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
            $table->string('attendance_status')->default('chưa điểm danh');
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_session_id')->constrained('lesson_sessions')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('status');
            $table->timestamps();
        });

        Schema::create('assignment_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_session_id')->nullable()->constrained('lesson_sessions')->onDelete('cascade');
            $table->timestamps();
        });

        Schema::create('learning_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('course_class_id')->constrained('course_classes')->onDelete('cascade');
            $table->timestamps();
        });

        Schema::create('notification_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    public function test_calculate_end_date_matches_process_formula_example(): void
    {
        // 20 giờ -> ceil(20 / 2) = 10 buổi; 3 buổi/tuần; bắt đầu 01/12/2026 => ceil(10/3)=4 tuần => +28 ngày = 29/12/2026
        $course = Course::create([
            'name' => 'IELTS Foundation',
            'duration' => '20',
            'is_hidden' => false,
        ]);

        $service = app(ClassService::class);
        $endDate = $service->calculateEndDate($course, '2026-12-01', 3);

        $this->assertNotNull($endDate);
        $this->assertSame('2026-12-29', $endDate->format('Y-m-d'));
        $this->assertSame('IF01', $service->generateClassCode($course));
    }

    public function test_admin_can_create_class_with_auto_code_end_date_and_member_prompt_popup(): void
    {
        $course = Course::create([
            'name' => 'IELTS Foundation',
            'description' => 'Khóa nền tảng',
            'duration' => '20', // 10 buổi
            'target_listening' => 5.5,
            'output_overall' => 5.5,
            'is_hidden' => false,
        ]);

        // Course index shows "Lớp học" button linking to course show -> redirects to class list
        $courseList = $this->actingAs($this->admin)->get(route('admin.courses.index'));
        $courseList->assertOk();
        $courseList->assertSee('Lớp học');

        $createRes = $this->actingAs($this->admin)->get(route('admin.classes.create', ['course_id' => $course->id]));
        $createRes->assertOk();
        $createRes->assertSee('Mã lớp học (tự sinh)');
        $createRes->assertSee('Số buổi học trong tuần');
        $createRes->assertSee('Thời gian mở lớp học');
        $createRes->assertSee('Thời gian kết thúc lớp học');
        $createRes->assertSee('Thông tin mô tả chung');
        $createRes->assertSee('Tiếp tục');
        $createRes->assertSee('Xác nhận tạo lớp học');
        $createRes->assertDontSee('name="status"', false);

        $startDate = now()->addDays(5)->format('Y-m-d');
        // 10 sessions, 3 sessions/week => 4 weeks = 28 days
        $expectedEndDate = now()->addDays(5 + 28)->format('Y-m-d');

        $storeRes = $this->actingAs($this->admin)->post(route('admin.classes.store'), [
            'course_id' => $course->id,
            'class_name' => 'Lớp Foundation Sáng',
            'sessions_per_week' => 3,
            'start_date' => $startDate,
            'end_date' => $expectedEndDate,
            'room' => 'P.301',
            'description' => 'Lớp học buổi sáng 3 buổi/tuần.',
            'status' => 'Đã đóng', // Must be ignored; always Đang diễn ra
        ]);

        $storeRes->assertRedirect(route('admin.classes.index', ['course_id' => $course->id]));
        $storeRes->assertSessionHas('success', 'Tạo lớp học thành công');
        $storeRes->assertSessionHas('created_class_id');

        $class = CourseClass::where('class_name', 'Lớp Foundation Sáng')->first();
        $this->assertNotNull($class);
        $this->assertSame('IF01', $class->class_code);
        $this->assertSame(3, $class->sessions_per_week);
        $this->assertSame($startDate, $class->start_date->format('Y-m-d'));
        $this->assertSame($expectedEndDate, $class->end_date->format('Y-m-d'));
        $this->assertSame(config('lms.class_status_running'), $class->status);
        $this->assertSame('Lớp học buổi sáng 3 buổi/tuần.', $class->description);
        $this->assertSame(10, $class->lessonSessions()->count());

        // Follow redirect to verify popup "Bạn có muốn thêm thành viên vào lớp học không?"
        $indexAfterCreate = $this->actingAs($this->admin)
            ->withSession([
                'success' => 'Tạo lớp học thành công',
                'created_class_id' => $class->id,
                'created_class_name' => $class->class_name,
            ])
            ->get(route('admin.classes.index', ['course_id' => $course->id]));

        $indexAfterCreate->assertOk();
        $indexAfterCreate->assertSee('Bạn có muốn thêm thành viên vào lớp học không?');
        $indexAfterCreate->assertSee(route('admin.classes.members', $class->id));
        $indexAfterCreate->assertSee('Có');
        $indexAfterCreate->assertSee('Không');

        // Second class in same course increments code to IF02 and supports extending end_date
        $extendedEndDate = now()->addDays(5 + 35)->format('Y-m-d');
        $this->actingAs($this->admin)->post(route('admin.classes.store'), [
            'course_id' => $course->id,
            'class_name' => 'Lớp Foundation Tối',
            'sessions_per_week' => 3,
            'start_date' => $startDate,
            'end_date' => $extendedEndDate,
        ])->assertRedirect(route('admin.classes.index', ['course_id' => $course->id]));

        $secondClass = CourseClass::where('class_name', 'Lớp Foundation Tối')->first();
        $this->assertSame('IF02', $secondClass->class_code);
        $this->assertSame($extendedEndDate, $secondClass->end_date->format('Y-m-d'));
    }

    public function test_create_class_validates_required_fields_and_end_date_lower_bound(): void
    {
        $course = Course::create([
            'name' => 'IELTS Academic',
            'duration' => '20', // 10 sessions
            'is_hidden' => false,
        ]);

        // Empty required fields
        $emptyRes = $this->actingAs($this->admin)
            ->from(route('admin.classes.create'))
            ->post(route('admin.classes.store'), [
                'course_id' => '',
                'class_name' => '',
                'sessions_per_week' => '',
                'start_date' => '',
                'end_date' => '',
            ]);

        $emptyRes->assertSessionHasErrors(['course_id', 'class_name', 'sessions_per_week', 'start_date', 'end_date']);

        // End date earlier than calculated end date
        $startDate = now()->addDays(3)->format('Y-m-d');
        $tooEarlyEndDate = now()->addDays(3 + 27)->format('Y-m-d'); // calculated is +28 days

        $badEndRes = $this->actingAs($this->admin)
            ->from(route('admin.classes.create'))
            ->post(route('admin.classes.store'), [
                'course_id' => $course->id,
                'class_name' => 'Lớp Lỗi Ngày',
                'sessions_per_week' => 3,
                'start_date' => $startDate,
                'end_date' => $tooEarlyEndDate,
            ]);

        $badEndRes->assertSessionHasErrors(['end_date']);
        $this->assertNull(CourseClass::where('class_name', 'Lớp Lỗi Ngày')->first());
    }

    public function test_edit_and_delete_buttons_and_endpoints_enforce_all_five_conditions(): void
    {
        $course = Course::create([
            'name' => 'IELTS Master',
            'duration' => '20',
            'is_hidden' => false,
        ]);

        $student = User::create([
            'name' => 'Học viên 1',
            'email' => 'hv1@test.local',
            'password' => Hash::make('password'),
            'role_id' => 4,
            'status' => User::STATUS_ACTIVE,
        ]);

        // 1. Clean future class => editable & deletable
        $cleanClass = CourseClass::create([
            'class_code' => 'IM01',
            'class_name' => 'Clean Future Class',
            'course_id' => $course->id,
            'start_date' => now()->addDays(7)->format('Y-m-d'),
            'end_date' => now()->addDays(35)->format('Y-m-d'),
            'sessions_per_week' => 3,
            'status' => config('lms.class_status_running'),
        ]);

        // 2. Started today => NOT editable/deletable
        $startedClass = CourseClass::create([
            'class_code' => 'IM02',
            'class_name' => 'Started Today Class',
            'course_id' => $course->id,
            'start_date' => today()->format('Y-m-d'),
            'end_date' => today()->addDays(28)->format('Y-m-d'),
            'sessions_per_week' => 3,
            'status' => config('lms.class_status_running'),
        ]);

        // 3. Future class with student => NOT editable/deletable
        $withStudentClass = CourseClass::create([
            'class_code' => 'IM03',
            'class_name' => 'With Student Class',
            'course_id' => $course->id,
            'start_date' => now()->addDays(7)->format('Y-m-d'),
            'end_date' => now()->addDays(35)->format('Y-m-d'),
            'sessions_per_week' => 3,
            'status' => config('lms.class_status_running'),
        ]);
        $withStudentClass->users()->attach($student->id, ['status' => ClassMemberStatus::DangHoc->value]);

        // 4. Future class with assignment distribution => NOT editable/deletable
        $withAssignmentClass = CourseClass::create([
            'class_code' => 'IM04',
            'class_name' => 'With Assignment Class',
            'course_id' => $course->id,
            'start_date' => now()->addDays(7)->format('Y-m-d'),
            'end_date' => now()->addDays(35)->format('Y-m-d'),
            'sessions_per_week' => 3,
            'status' => config('lms.class_status_running'),
        ]);
        $assignSession = $withAssignmentClass->lessonSessions()->create(['lesson_date' => now()->addDays(7)->format('Y-m-d')]);
        DB::table('assignment_distributions')->insert([
            'lesson_session_id' => $assignSession->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 5. Future class with attendance => NOT editable/deletable
        $withAttendanceClass = CourseClass::create([
            'class_code' => 'IM05',
            'class_name' => 'With Attendance Class',
            'course_id' => $course->id,
            'start_date' => now()->addDays(7)->format('Y-m-d'),
            'end_date' => now()->addDays(35)->format('Y-m-d'),
            'sessions_per_week' => 3,
            'status' => config('lms.class_status_running'),
        ]);
        $attSession = $withAttendanceClass->lessonSessions()->create(['lesson_date' => now()->addDays(7)->format('Y-m-d')]);
        DB::table('attendances')->insert([
            'lesson_session_id' => $attSession->id,
            'user_id' => $student->id,
            'status' => 'present',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 6. Future class with learning_results => NOT editable/deletable
        $withGradeClass = CourseClass::create([
            'class_code' => 'IM06',
            'class_name' => 'With Grade Class',
            'course_id' => $course->id,
            'start_date' => now()->addDays(7)->format('Y-m-d'),
            'end_date' => now()->addDays(35)->format('Y-m-d'),
            'sessions_per_week' => 3,
            'status' => config('lms.class_status_running'),
        ]);
        DB::table('learning_results')->insert([
            'user_id' => $student->id,
            'course_class_id' => $withGradeClass->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $indexRes = $this->actingAs($this->admin)->get(route('admin.classes.index', ['course_id' => $course->id]));
        $indexRes->assertOk();

        // Only clean class displays Sửa & Xóa
        $indexRes->assertSee(route('admin.classes.edit', $cleanClass->id));
        $indexRes->assertSee("action: '" . route('admin.classes.destroy', $cleanClass->id) . "'", false);

        foreach ([$startedClass, $withStudentClass, $withAssignmentClass, $withAttendanceClass, $withGradeClass] as $blocked) {
            $indexRes->assertDontSee(route('admin.classes.edit', $blocked->id));
            $indexRes->assertDontSee("action: '" . route('admin.classes.destroy', $blocked->id) . "'", false);

            $this->actingAs($this->admin)->get(route('admin.classes.edit', $blocked))->assertSessionHas('error');
            $this->actingAs($this->admin)->delete(route('admin.classes.destroy', $blocked))->assertSessionHas('error');
            $this->assertNotNull(CourseClass::find($blocked->id));
        }
    }

    public function test_admin_can_update_and_delete_eligible_class(): void
    {
        $course = Course::create([
            'name' => 'IELTS Intensive',
            'duration' => '20', // 10 buổi
            'is_hidden' => false,
        ]);

        $class = app(ClassService::class)->create([
            'course_id' => $course->id,
            'class_name' => 'Lớp Ban Đầu',
            'sessions_per_week' => 2,
            'start_date' => now()->addDays(5)->format('Y-m-d'),
            'end_date' => now()->addDays(5 + 35)->format('Y-m-d'), // ceil(10/2)=5w=35d
            'description' => 'Mô tả cũ',
        ]);

        $editPage = $this->actingAs($this->admin)->get(route('admin.classes.edit', $class));
        $editPage->assertOk();
        $editPage->assertSee('Lưu cập nhật');
        $editPage->assertSee('Xác nhận sửa lớp học');
        $editPage->assertDontSee('name="status"', false);

        $newStart = now()->addDays(10)->format('Y-m-d');
        // Update to 5 sessions/week => ceil(10/5)=2 weeks = 14 days
        $newEnd = now()->addDays(10 + 14)->format('Y-m-d');

        $updateRes = $this->actingAs($this->admin)->put(route('admin.classes.update', $class), [
            'class_name' => 'Lớp Đã Cập Nhật',
            'sessions_per_week' => 5,
            'start_date' => $newStart,
            'end_date' => $newEnd,
            'room' => 'P.505',
            'description' => 'Mô tả mới',
        ]);

        $updateRes->assertRedirect(route('admin.classes.index', ['course_id' => $course->id]));
        $updateRes->assertSessionHas('success', 'Cập nhật lớp học thành công');

        $fresh = $class->fresh();
        $this->assertSame('II01', $fresh->class_code);
        $this->assertSame('Lớp Đã Cập Nhật', $fresh->class_name);
        $this->assertSame(5, $fresh->sessions_per_week);
        $this->assertSame($newStart, $fresh->start_date->format('Y-m-d'));
        $this->assertSame($newEnd, $fresh->end_date->format('Y-m-d'));
        $this->assertSame('P.505', $fresh->room);
        $this->assertSame('Mô tả mới', $fresh->description);
        $this->assertSame(config('lms.class_status_running'), $fresh->status);
        $this->assertSame(10, $fresh->lessonSessions()->count());

        // Delete eligible class
        $deleteRes = $this->actingAs($this->admin)->delete(route('admin.classes.destroy', $fresh));
        $deleteRes->assertRedirect(route('admin.classes.index', ['course_id' => $course->id]));
        $deleteRes->assertSessionHas('success', 'Xóa lớp học thành công');
        $this->assertNull(CourseClass::find($fresh->id));
    }

    public function test_non_admin_cannot_access_class_management(): void
    {
        $teacher = User::create([
            'name' => 'Teacher',
            'email' => 'teacher.class@test.local',
            'password' => Hash::make('password'),
            'role_id' => 2,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($teacher)->get(route('admin.classes.index'))->assertRedirect(route('teacher.dashboard'));
        $this->actingAs($teacher)->get(route('admin.classes.create'))->assertRedirect(route('teacher.dashboard'));
    }
}
