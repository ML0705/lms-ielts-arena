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
            $table->string('study_days', 20)->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('room')->nullable();
            $table->text('description')->nullable();
            $table->string('status')->default('Đang diễn ra');
            $table->boolean('is_hidden')->default(false);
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
        // 20 giờ -> ceil(20 / 2) = 10 buổi
        $course = Course::create([
            'name' => 'IELTS Foundation',
            'duration' => '20',
            'is_hidden' => false,
        ]);

        $service = app(ClassService::class);

        // Lớp cũ chỉ có số buổi/tuần: 3 buổi/tuần, bắt đầu 01/12/2026 => ceil(10/3)=4 tuần => +28 ngày = 29/12/2026
        $this->assertSame('2026-12-29', $service->calculateEndDate($course, '2026-12-01', 3)->format('Y-m-d'));

        // Lịch theo thứ: Thứ 2, 4, 6 bắt đầu 01/12/2026 (Thứ 3) => buổi 1 là 02/12, buổi 10 là 23/12/2026
        $this->assertSame('2026-12-23', $service->calculateEndDate($course, '2026-12-01', [1, 3, 5])->format('Y-m-d'));
        $dates = array_map(fn ($d) => $d->format('Y-m-d'), $service->scheduleDates('2026-12-01', [5, 1, 3], 4));
        $this->assertSame(['2026-12-02', '2026-12-04', '2026-12-07', '2026-12-09'], $dates);

        $this->assertSame('22:00', $service->calculateEndTime('20:00'));
        $this->assertSame('IF01', $service->generateClassCode($course));
        $this->assertSame('IELTS Foundation - K1', $service->generateClassName($course));
    }

    public function test_admin_can_create_class_with_auto_code_name_schedule_and_member_prompt_popup(): void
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
        $createRes->assertSee('Tên lớp học (tự sinh)');
        $createRes->assertSee('Thứ học trong tuần');
        $createRes->assertSee('Giờ bắt đầu');
        $createRes->assertSee('Giờ kết thúc (tự tính)');
        $createRes->assertSee('Thời gian mở lớp học');
        $createRes->assertSee('Thời gian kết thúc lớp học');
        $createRes->assertSee('Thông tin mô tả chung');
        $createRes->assertSee('Tiếp tục');
        $createRes->assertSee('Xác nhận tạo lớp học');
        $createRes->assertDontSee('name="status"', false);
        $createRes->assertDontSee('name="class_name"', false);

        $startDate = now()->addDays(5)->format('Y-m-d');
        $service = app(ClassService::class);
        $expectedEndDate = $service->calculateEndDate($course, $startDate, [1, 3, 5])->format('Y-m-d');

        $storeRes = $this->actingAs($this->admin)->post(route('admin.classes.store'), [
            'course_id' => $course->id,
            'class_name' => 'Tên nhập tay phải bị bỏ qua',
            'study_days' => ['5', '1', '3'],
            'start_time' => '20:00',
            'start_date' => $startDate,
            'end_date' => $expectedEndDate,
            'room' => 'P.301',
            'description' => 'Lớp học buổi tối.',
            'status' => 'Đã đóng', // Must be ignored; always Đang diễn ra
        ]);

        $storeRes->assertRedirect(route('admin.classes.index', ['course_id' => $course->id]));
        $storeRes->assertSessionHas('success', 'Tạo lớp học thành công');
        $storeRes->assertSessionHas('created_class_id');

        $class = CourseClass::where('class_code', 'IF01')->first();
        $this->assertNotNull($class);
        $this->assertSame('IELTS Foundation - K1', $class->class_name);
        $this->assertSame(3, $class->sessions_per_week);
        $this->assertSame('1,3,5', $class->study_days);
        $this->assertSame('Thứ 2, Thứ 4, Thứ 6', $class->studyDaysLabel());
        $this->assertSame('20:00 - 22:00', $class->timeSlotLabel());
        $this->assertSame($startDate, $class->start_date->format('Y-m-d'));
        $this->assertSame($expectedEndDate, $class->end_date->format('Y-m-d'));
        $this->assertSame(config('lms.class_status_running'), $class->status);
        $this->assertSame('Lớp học buổi tối.', $class->description);
        $this->assertSame(10, $class->lessonSessions()->count());
        foreach ($class->lessonSessions as $session) {
            $this->assertContains(\Carbon\Carbon::parse($session->lesson_date)->dayOfWeekIso, [1, 3, 5]);
        }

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
        $indexAfterCreate->assertSee('Thứ 2, Thứ 4, Thứ 6');
        $indexAfterCreate->assertSee('20:00 - 22:00');

        // Second class in same course: code IF02, name K2, and supports extending end_date
        $extendedEndDate = $service->calculateEndDate($course, $startDate, [2, 4])->addDays(7)->format('Y-m-d');
        $this->actingAs($this->admin)->post(route('admin.classes.store'), [
            'course_id' => $course->id,
            'study_days' => ['2', '4'],
            'start_time' => '18:00',
            'start_date' => $startDate,
            'end_date' => $extendedEndDate,
        ])->assertRedirect(route('admin.classes.index', ['course_id' => $course->id]));

        $secondClass = CourseClass::where('class_code', 'IF02')->first();
        $this->assertSame('IELTS Foundation - K2', $secondClass->class_name);
        $this->assertSame(2, $secondClass->sessions_per_week);
        $this->assertSame('18:00 - 20:00', $secondClass->timeSlotLabel());
        $this->assertSame($extendedEndDate, $secondClass->end_date->format('Y-m-d'));
    }

    public function test_create_class_validates_required_fields_schedule_and_end_date_lower_bound(): void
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
                'start_time' => '',
                'start_date' => '',
                'end_date' => '',
            ]);

        $emptyRes->assertSessionHasErrors(['course_id', 'study_days', 'start_time', 'start_date', 'end_date']);
        $emptyRes->assertSessionDoesntHaveErrors(['class_name', 'sessions_per_week']);

        $startDate = now()->addDays(3)->format('Y-m-d');
        $calculated = app(ClassService::class)->calculateEndDate($course, $startDate, [1, 3, 5]);

        // Giờ bắt đầu sau 22:00 (buổi học 2 tiếng sẽ qua ngày hôm sau) và thứ học không hợp lệ
        $badTime = $this->actingAs($this->admin)
            ->from(route('admin.classes.create'))
            ->post(route('admin.classes.store'), [
                'course_id' => $course->id,
                'study_days' => ['1', '9'],
                'start_time' => '22:30',
                'start_date' => $startDate,
                'end_date' => $calculated->format('Y-m-d'),
            ]);
        $badTime->assertSessionHasErrors(['start_time', 'study_days.1']);

        // End date earlier than calculated end date
        $badEndRes = $this->actingAs($this->admin)
            ->from(route('admin.classes.create'))
            ->post(route('admin.classes.store'), [
                'course_id' => $course->id,
                'study_days' => ['1', '3', '5'],
                'start_time' => '19:00',
                'start_date' => $startDate,
                'end_date' => $calculated->copy()->subDay()->format('Y-m-d'),
            ]);

        $badEndRes->assertSessionHasErrors(['end_date']);
        $this->assertSame(0, CourseClass::count());
    }

    public function test_edit_delete_and_hide_buttons_follow_membership_and_status_rules(): void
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
        $teacher = User::create([
            'name' => 'Giảng viên 1',
            'email' => 'gv1@test.local',
            'password' => Hash::make('password'),
            'role_id' => 2,
            'status' => User::STATUS_ACTIVE,
        ]);

        $make = fn (string $code, string $name, array $extra = []) => CourseClass::create(array_merge([
            'class_code' => $code,
            'class_name' => $name,
            'course_id' => $course->id,
            'start_date' => now()->addDays(7)->format('Y-m-d'),
            'end_date' => now()->addDays(35)->format('Y-m-d'),
            'sessions_per_week' => 3,
            'status' => config('lms.class_status_running'),
        ], $extra));

        // 1. Chưa có thành viên => Sửa, Xóa, Ẩn
        $cleanClass = $make('IM01', 'Clean Future Class');
        // 2. Đã mở lớp nhưng chưa có thành viên => vẫn Sửa, Xóa, Ẩn
        $startedEmptyClass = $make('IM02', 'Started Empty Class', ['start_date' => today()->format('Y-m-d')]);
        // 3. Có học viên => không Sửa, Xóa, Ẩn
        $withStudentClass = $make('IM03', 'With Student Class');
        $withStudentClass->users()->attach($student->id, ['status' => ClassMemberStatus::DangHoc->value]);
        // 4. Chỉ có giảng viên (chưa có học viên) => vẫn tính là có thành viên
        $withTeacherClass = $make('IM04', 'With Teacher Class');
        $withTeacherClass->users()->attach($teacher->id, ['status' => null]);
        // 5. Đã có dữ liệu bài tập / điểm danh / điểm số => không Sửa, Xóa
        $withAssignmentClass = $make('IM05', 'With Assignment Class');
        $assignSession = $withAssignmentClass->lessonSessions()->create(['lesson_date' => now()->addDays(7)->format('Y-m-d')]);
        DB::table('assignment_distributions')->insert(['lesson_session_id' => $assignSession->id, 'created_at' => now(), 'updated_at' => now()]);
        $withAttendanceClass = $make('IM06', 'With Attendance Class');
        $attSession = $withAttendanceClass->lessonSessions()->create(['lesson_date' => now()->addDays(7)->format('Y-m-d')]);
        DB::table('attendances')->insert(['lesson_session_id' => $attSession->id, 'user_id' => $student->id, 'status' => 'present', 'created_at' => now(), 'updated_at' => now()]);
        $withGradeClass = $make('IM07', 'With Grade Class');
        DB::table('learning_results')->insert(['user_id' => $student->id, 'course_class_id' => $withGradeClass->id, 'created_at' => now(), 'updated_at' => now()]);
        // 6. Lớp đã kết thúc (có thành viên) => chỉ Ẩn
        $endedClass = $make('IM08', 'Ended Class', [
            'status' => config('lms.class_status_ended'),
            'start_date' => now()->subDays(60)->format('Y-m-d'),
            'end_date' => now()->subDays(5)->format('Y-m-d'),
        ]);
        $endedClass->users()->attach($student->id, ['status' => ClassMemberStatus::HoanThanh->value]);
        // 7. Lớp đã ẩn => chỉ hiện ở tab "Lớp học đã ẩn", có nút Bỏ ẩn
        $hiddenClass = $make('IM09', 'Hidden Class', ['is_hidden' => true]);

        $indexRes = $this->actingAs($this->admin)->get(route('admin.classes.index', ['course_id' => $course->id]));
        $indexRes->assertOk();
        $indexRes->assertSee('Lớp học đang hiển thị');
        $indexRes->assertSee('Lớp học đã ẩn');
        $indexRes->assertDontSee('Hidden Class');

        $editLink = fn ($c) => route('admin.classes.edit', $c->id);
        $deleteAction = fn ($c) => "action: '".route('admin.classes.destroy', $c->id)."'";
        $hideAction = fn ($c) => "action: '".route('admin.classes.hide', $c->id)."'";

        foreach ([$cleanClass, $startedEmptyClass] as $editable) {
            $indexRes->assertSee($editLink($editable));
            $indexRes->assertSee($deleteAction($editable), false);
            $indexRes->assertSee($hideAction($editable), false);
        }

        foreach ([$withStudentClass, $withTeacherClass, $withAssignmentClass, $withAttendanceClass, $withGradeClass] as $blocked) {
            $indexRes->assertDontSee($editLink($blocked));
            $indexRes->assertDontSee($deleteAction($blocked), false);
            $indexRes->assertDontSee($hideAction($blocked), false);

            $this->actingAs($this->admin)->get(route('admin.classes.edit', $blocked))->assertSessionHas('error');
            $this->actingAs($this->admin)->delete(route('admin.classes.destroy', $blocked))->assertSessionHas('error');
            $this->actingAs($this->admin)->patch(route('admin.classes.hide', $blocked))->assertSessionHas('error');
            $this->assertNotNull(CourseClass::find($blocked->id));
            $this->assertFalse(CourseClass::find($blocked->id)->is_hidden);
        }
        $this->actingAs($this->admin)->get(route('admin.classes.edit', $withTeacherClass))
            ->assertSessionHas('error', 'Không thể thao tác vì lớp học đã có thành viên tham gia.');

        // Lớp đã kết thúc: chỉ có nút Ẩn
        $indexRes->assertDontSee($editLink($endedClass));
        $indexRes->assertDontSee($deleteAction($endedClass), false);
        $indexRes->assertSee($hideAction($endedClass), false);

        $this->actingAs($this->admin)->patch(route('admin.classes.hide', $endedClass))
            ->assertSessionHas('success', 'Ẩn lớp học thành công');
        $this->assertTrue($endedClass->fresh()->is_hidden);

        // Tab đã ẩn: có lớp đã ẩn và nút Bỏ ẩn
        $hiddenRes = $this->actingAs($this->admin)->get(route('admin.classes.index', ['course_id' => $course->id, 'tab' => 'hidden']));
        $hiddenRes->assertOk();
        $hiddenRes->assertSee('Hidden Class');
        $hiddenRes->assertSee('Ended Class');
        $hiddenRes->assertSee("action: '".route('admin.classes.unhide', $hiddenClass->id)."'", false);
        $hiddenRes->assertDontSee('Clean Future Class');

        $this->actingAs($this->admin)->patch(route('admin.classes.unhide', $hiddenClass))
            ->assertSessionHas('success', 'Bỏ ẩn lớp học thành công');
        $this->assertFalse($hiddenClass->fresh()->is_hidden);
    }

    public function test_admin_can_update_and_delete_eligible_class(): void
    {
        $course = Course::create([
            'name' => 'IELTS Intensive',
            'duration' => '20', // 10 buổi
            'is_hidden' => false,
        ]);

        $service = app(ClassService::class);
        $start = now()->addDays(5)->format('Y-m-d');
        $class = $service->create([
            'course_id' => $course->id,
            'study_days' => [2, 4],
            'start_time' => '18:00',
            'start_date' => $start,
            'end_date' => $service->calculateEndDate($course, $start, [2, 4])->format('Y-m-d'),
            'description' => 'Mô tả cũ',
        ]);
        $this->assertSame('IELTS Intensive - K1', $class->class_name);

        $editPage = $this->actingAs($this->admin)->get(route('admin.classes.edit', $class));
        $editPage->assertOk();
        $editPage->assertSee('Lưu cập nhật');
        $editPage->assertSee('Xác nhận sửa lớp học');
        $editPage->assertSee('IELTS Intensive - K1');
        $editPage->assertDontSee('name="status"', false);

        $newStart = now()->addDays(10)->format('Y-m-d');
        $newEnd = $service->calculateEndDate($course, $newStart, [1, 2, 3, 4, 5])->format('Y-m-d');

        $updateRes = $this->actingAs($this->admin)->put(route('admin.classes.update', $class), [
            'class_name' => 'Không được đổi tên',
            'study_days' => ['1', '2', '3', '4', '5'],
            'start_time' => '07:30',
            'start_date' => $newStart,
            'end_date' => $newEnd,
            'room' => 'P.505',
            'description' => 'Mô tả mới',
        ]);

        $updateRes->assertRedirect(route('admin.classes.index', ['course_id' => $course->id]));
        $updateRes->assertSessionHas('success', 'Cập nhật lớp học thành công');

        $fresh = $class->fresh();
        $this->assertSame('II01', $fresh->class_code);
        $this->assertSame('IELTS Intensive - K1', $fresh->class_name);
        $this->assertSame(5, $fresh->sessions_per_week);
        $this->assertSame('07:30 - 09:30', $fresh->timeSlotLabel());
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
