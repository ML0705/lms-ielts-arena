<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\CourseClass;
use App\Models\User;
use App\Services\CourseTargetService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CourseManagementTest extends TestCase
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
            'name' => 'Admin Course Test',
            'email' => 'admin.course@test.local',
            'password' => Hash::make('password'),
            'role_id' => 1,
            'status' => User::STATUS_ACTIVE,
        ]);
    }

    private function createMinimalSchema(): void
    {
        foreach (['notification_recipients', 'course_classes', 'courses', 'users', 'roles'] as $table) {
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
            $table->string('class_name');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('room')->nullable();
            $table->string('status')->default('Đang diễn ra');
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->timestamps();
        });

        Schema::create('notification_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    public function test_index_displays_two_tabs_and_respects_button_visibility_rules(): void
    {
        $noClassCourse = Course::create([
            'name' => 'IELTS No Class',
            'description' => 'Mô tả 1',
            'duration' => '40',
            'target_listening' => 6.0,
            'is_hidden' => false,
        ]);
        app(CourseTargetService::class)->syncOverall($noClassCourse);

        $endedOnlyCourse = Course::create([
            'name' => 'IELTS Ended Only',
            'description' => 'Mô tả 2',
            'duration' => '50',
            'target_reading' => 6.5,
            'is_hidden' => false,
        ]);
        app(CourseTargetService::class)->syncOverall($endedOnlyCourse);
        CourseClass::create([
            'class_name' => 'Lớp Đã Kết Thúc',
            'course_id' => $endedOnlyCourse->id,
            'status' => config('lms.class_status_ended'),
        ]);

        $runningCourse = Course::create([
            'name' => 'IELTS Running Class',
            'description' => 'Mô tả 3',
            'duration' => '60',
            'target_writing' => 7.0,
            'is_hidden' => false,
        ]);
        app(CourseTargetService::class)->syncOverall($runningCourse);
        CourseClass::create([
            'class_name' => 'Lớp Đang Chạy',
            'course_id' => $runningCourse->id,
            'status' => config('lms.class_status_running'),
        ]);

        $hiddenCourse = Course::create([
            'name' => 'IELTS Hidden Course',
            'description' => 'Mô tả ẩn',
            'duration' => '30',
            'target_speaking' => 5.5,
            'is_hidden' => true,
        ]);
        app(CourseTargetService::class)->syncOverall($hiddenCourse);

        // Open tab
        $openRes = $this->actingAs($this->admin)->get(route('admin.courses.index'));
        $openRes->assertOk();
        $openRes->assertSee('Khóa học đang mở');
        $openRes->assertSee('Khóa học đã ẩn');
        $openRes->assertSee('Tạo khóa học');
        $openRes->assertSee($noClassCourse->name);
        $openRes->assertSee($endedOnlyCourse->name);
        $openRes->assertSee($runningCourse->name);
        $openRes->assertSee('Overall 7.0');
        $openRes->assertDontSee($hiddenCourse->name);

        // Chưa có lớp: Sửa, Xóa, Ẩn. Chỉ còn lớp đã kết thúc: chỉ Ẩn. Còn lớp đang chạy: không có nút nào
        $openRes->assertSee(route('admin.courses.edit', $noClassCourse->id));
        $openRes->assertSee(route('admin.courses.hide', $noClassCourse->id));
        $openRes->assertSee("action: '" . route('admin.courses.destroy', $noClassCourse->id) . "'", false);

        $openRes->assertDontSee(route('admin.courses.edit', $endedOnlyCourse->id));
        $openRes->assertSee(route('admin.courses.hide', $endedOnlyCourse->id));
        $openRes->assertDontSee("action: '" . route('admin.courses.destroy', $endedOnlyCourse->id) . "'", false);

        $openRes->assertDontSee(route('admin.courses.edit', $runningCourse->id));
        $openRes->assertDontSee(route('admin.courses.hide', $runningCourse->id));
        $openRes->assertDontSee("action: '" . route('admin.courses.destroy', $runningCourse->id) . "'", false);

        // Hidden tab
        $hiddenRes = $this->actingAs($this->admin)->get(route('admin.courses.index', ['tab' => 'hidden']));
        $hiddenRes->assertOk();
        $hiddenRes->assertSee($hiddenCourse->name);
        $hiddenRes->assertSee(route('admin.courses.unhide', $hiddenCourse->id));
        $hiddenRes->assertDontSee($noClassCourse->name);

        // Search inside open tab does not leak hidden courses
        $searchRes = $this->actingAs($this->admin)->get(route('admin.courses.index', ['tab' => 'open', 'search' => 'IELTS']));
        $searchRes->assertOk();
        $searchRes->assertDontSee($hiddenCourse->name);
    }

    public function test_admin_can_create_course_and_system_calculates_overall_using_ielts_rounding(): void
    {
        // 6.5, 6.0, 6.5, 6.0 => average 6.25 => rounds UP at .25 to 6.5
        $res = $this->actingAs($this->admin)->post(route('admin.courses.store'), [
            'name' => 'IELTS Intensive 6.5',
            'description' => 'Khóa luyện thi cấp tốc 4 kỹ năng.',
            'duration' => '48',
            'target_listening' => '6.5',
            'target_reading' => '6.0',
            'target_writing' => '6.5',
            'target_speaking' => '6.0',
            'output_overall' => '9.0', // Must be ignored
        ]);

        $res->assertRedirect(route('admin.courses.index'));
        $res->assertSessionHas('success', 'Tạo khóa học thành công');

        $course = Course::where('name', 'IELTS Intensive 6.5')->first();
        $this->assertNotNull($course);
        $this->assertSame('48', $course->duration);
        $this->assertSame(6.5, (float) $course->target_listening);
        $this->assertSame(6.0, (float) $course->target_reading);
        $this->assertSame(6.5, (float) $course->target_writing);
        $this->assertSame(6.0, (float) $course->target_speaking);
        $this->assertSame(6.5, (float) $course->output_overall);
        $this->assertFalse($course->is_hidden);

        // Verify create form renders required elements and confirmation modal
        $createRes = $this->actingAs($this->admin)->get(route('admin.courses.create'));
        $createRes->assertOk();
        $createRes->assertSee('Mã khóa học (tự sinh)');
        $createRes->assertSee('Mục tiêu Overall (tự tính)');
        $createRes->assertSee('Xác nhận tạo khóa học');
        $createRes->assertSee('Đồng ý');
        $createRes->assertSee('Hủy');

        // .75 rounds UP to next integer: (6.5 + 7.0 + 6.5 + 7.0) / 4 = 6.75 -> 7.0
        $this->actingAs($this->admin)->post(route('admin.courses.store'), [
            'name' => 'IELTS 7.0',
            'description' => 'Mục tiêu 7.0',
            'duration' => '60',
            'target_listening' => '6.5',
            'target_reading' => '7.0',
            'target_writing' => '6.5',
            'target_speaking' => '7.0',
        ]);
        $course7 = Course::where('name', 'IELTS 7.0')->first();
        $this->assertSame(7.0, (float) $course7->output_overall);
    }

    public function test_create_course_validates_required_fields_duration_range_and_all_four_skills(): void
    {
        // Missing all required fields
        $emptyRes = $this->actingAs($this->admin)
            ->from(route('admin.courses.create'))
            ->post(route('admin.courses.store'), [
                'name' => '',
                'description' => '',
                'duration' => '',
                'target_listening' => '',
                'target_reading' => '',
                'target_writing' => '',
                'target_speaking' => '',
            ]);

        $emptyRes->assertSessionHasErrors(['name', 'description', 'duration', 'target_listening', 'target_reading', 'target_writing', 'target_speaking']);
        $this->assertStringContainsString('Chưa nhập tên khóa học', session('errors')->first('name'));
        $this->assertStringContainsString('Chưa nhập mô tả khóa học', session('errors')->first('description'));
        $this->assertStringContainsString('Chưa nhập thời lượng khóa học', session('errors')->first('duration'));
        $this->assertStringContainsString('Chưa nhập mục tiêu Listening', session('errors')->first('target_listening'));

        // Bắt buộc đủ 4 kỹ năng: thiếu Writing, Speaking thì báo lỗi 2 kỹ năng này
        $missingSkills = $this->actingAs($this->admin)
            ->from(route('admin.courses.create'))
            ->post(route('admin.courses.store'), [
                'name' => 'Thiếu kỹ năng',
                'description' => 'Mô tả',
                'duration' => '30',
                'target_listening' => '6.0',
                'target_reading' => '6.0',
            ]);
        $missingSkills->assertSessionHasErrors(['target_writing', 'target_speaking']);
        $missingSkills->assertSessionDoesntHaveErrors(['target_listening', 'target_reading']);
        $this->assertStringContainsString('Chưa nhập mục tiêu Writing', session('errors')->first('target_writing'));
        $this->assertNull(Course::where('name', 'Thiếu kỹ năng')->first());

        // Invalid durations: 0, 101, 12.5, abc, -5
        foreach (['0', '101', '12.5', 'abc', '-5'] as $badDuration) {
            $durRes = $this->actingAs($this->admin)
                ->from(route('admin.courses.create'))
                ->post(route('admin.courses.store'), [
                    'name' => 'Test Course',
                    'description' => 'Mô tả',
                    'duration' => $badDuration,
                    'target_listening' => '6.0',
                ]);
            $durRes->assertSessionHasErrors(['duration']);
            $this->assertStringContainsString('không hợp lệ', session('errors')->first('duration'));
        }

        // Invalid skill step (6.3) and out of range (9.5)
        $badSkill = $this->actingAs($this->admin)
            ->from(route('admin.courses.create'))
            ->post(route('admin.courses.store'), [
                'name' => 'Test Course',
                'description' => 'Mô tả',
                'duration' => '30',
                'target_writing' => '6.3',
                'target_speaking' => '9.5',
            ]);
        $badSkill->assertSessionHasErrors(['target_writing', 'target_speaking']);
    }

    public function test_edit_and_update_course_respect_class_status_constraints(): void
    {
        $runningCourse = Course::create([
            'name' => 'Running Course',
            'description' => 'Desc',
            'duration' => '40',
            'target_listening' => 6.0,
            'output_overall' => 6.0,
        ]);
        CourseClass::create([
            'class_name' => 'Running Class',
            'course_id' => $runningCourse->id,
            'status' => config('lms.class_status_running'),
        ]);

        // Blocked from opening edit form and updating
        $editBlocked = $this->actingAs($this->admin)->get(route('admin.courses.edit', $runningCourse));
        $editBlocked->assertRedirect(route('admin.courses.index', ['tab' => 'open']));
        $editBlocked->assertSessionHas('error');

        $updateBlocked = $this->actingAs($this->admin)->put(route('admin.courses.update', $runningCourse), [
            'name' => 'Should Not Update',
            'description' => 'New Desc',
            'duration' => '50',
            'target_listening' => '7.0',
            'target_reading' => '7.0',
            'target_writing' => '7.0',
            'target_speaking' => '7.0',
        ]);
        $updateBlocked->assertSessionHas('error');
        $this->assertSame('Running Course', $runningCourse->fresh()->name);

        // Khóa học chỉ còn lớp đã kết thúc: KHÔNG được sửa (chỉ được ẩn)
        $endedCourse = Course::create([
            'name' => 'Ended Course',
            'description' => 'Old Desc',
            'duration' => '40',
            'target_listening' => 5.5,
            'output_overall' => 5.5,
        ]);
        CourseClass::create([
            'class_name' => 'Ended Class',
            'course_id' => $endedCourse->id,
            'status' => config('lms.class_status_ended'),
        ]);

        $editEndedBlocked = $this->actingAs($this->admin)->get(route('admin.courses.edit', $endedCourse));
        $editEndedBlocked->assertRedirect(route('admin.courses.index', ['tab' => 'open']));
        $editEndedBlocked->assertSessionHas('error', 'Chỉ được sửa khóa học khi khóa học chưa có lớp nào.');

        $updateEndedBlocked = $this->actingAs($this->admin)->put(route('admin.courses.update', $endedCourse), [
            'name' => 'Should Not Update',
            'description' => 'New Desc',
            'duration' => '72',
            'target_listening' => '7.0',
            'target_reading' => '7.5',
            'target_writing' => '6.5',
            'target_speaking' => '7.0',
        ]);
        $updateEndedBlocked->assertSessionHas('error');
        $this->assertSame('Ended Course', $endedCourse->fresh()->name);

        // Khóa học chưa có lớp nào: được sửa
        $freeCourse = Course::create([
            'name' => 'Free Course',
            'description' => 'Old Desc',
            'duration' => '40',
            'target_listening' => 5.5,
            'output_overall' => 5.5,
        ]);

        $editOk = $this->actingAs($this->admin)->get(route('admin.courses.edit', $freeCourse));
        $editOk->assertOk();
        $editOk->assertSee('Lưu cập nhật');
        $editOk->assertSee('Xác nhận sửa khóa học');
        $editOk->assertSee('Mục tiêu Overall (tự tính)');

        $updateOk = $this->actingAs($this->admin)->put(route('admin.courses.update', $freeCourse), [
            'name' => 'Updated Course Name',
            'description' => 'Updated Desc',
            'duration' => '72',
            'target_listening' => '7.0',
            'target_reading' => '7.5',
            'target_writing' => '6.5',
            'target_speaking' => '7.0',
        ]);
        $updateOk->assertRedirect(route('admin.courses.index', ['tab' => 'open']));
        $updateOk->assertSessionHas('success', 'Sửa khóa học thành công');

        $fresh = $freeCourse->fresh();
        $this->assertSame('Updated Course Name', $fresh->name);
        $this->assertSame('72', $fresh->duration);
        $this->assertSame(7.0, (float) $fresh->output_overall);
    }

    public function test_delete_course_only_allowed_when_course_has_no_classes(): void
    {
        $courseWithClass = Course::create([
            'name' => 'Course With Ended Class',
            'description' => 'Desc',
            'duration' => '30',
            'target_listening' => 6.0,
            'output_overall' => 6.0,
        ]);
        CourseClass::create([
            'class_name' => 'Ended Class',
            'course_id' => $courseWithClass->id,
            'status' => config('lms.class_status_ended'),
        ]);

        $failDel = $this->actingAs($this->admin)->delete(route('admin.courses.destroy', $courseWithClass));
        $failDel->assertSessionHas('error');
        $this->assertNotNull(Course::find($courseWithClass->id));

        $cleanCourse = Course::create([
            'name' => 'Clean Course',
            'description' => 'Desc',
            'duration' => '30',
            'target_listening' => 6.0,
            'output_overall' => 6.0,
        ]);

        $okDel = $this->actingAs($this->admin)->delete(route('admin.courses.destroy', $cleanCourse));
        $okDel->assertRedirect(route('admin.courses.index', ['tab' => 'open']));
        $okDel->assertSessionHas('success', 'Xóa khóa học thành công');
        $this->assertNull(Course::find($cleanCourse->id));
    }

    public function test_hide_and_unhide_course_and_hidden_course_not_listed_when_creating_class(): void
    {
        $runningCourse = Course::create([
            'name' => 'Course Still Running',
            'description' => 'Desc',
            'duration' => '40',
            'target_listening' => 6.0,
            'output_overall' => 6.0,
        ]);
        CourseClass::create([
            'class_name' => 'Class Active',
            'course_id' => $runningCourse->id,
            'status' => config('lms.class_status_running'),
        ]);

        // Cannot hide while running class exists
        $failHide = $this->actingAs($this->admin)->patch(route('admin.courses.hide', $runningCourse));
        $failHide->assertSessionHas('error');
        $this->assertFalse($runningCourse->fresh()->is_hidden);

        // Can hide when only ended classes exist
        $endedCourse = Course::create([
            'name' => 'Course Ready To Hide',
            'description' => 'Desc',
            'duration' => '40',
            'target_listening' => 6.5,
            'output_overall' => 6.5,
        ]);
        CourseClass::create([
            'class_name' => 'Class Ended',
            'course_id' => $endedCourse->id,
            'status' => config('lms.class_status_ended'),
        ]);

        $okHide = $this->actingAs($this->admin)->patch(route('admin.courses.hide', $endedCourse));
        $okHide->assertRedirect(route('admin.courses.index', ['tab' => 'hidden']));
        $okHide->assertSessionHas('success', 'Ẩn khóa học thành công');
        $this->assertTrue($endedCourse->fresh()->is_hidden);

        // Hidden course does not appear on create class page and cannot be used to create a class
        $createClassPage = $this->actingAs($this->admin)->get(route('admin.classes.create'));
        $createClassPage->assertOk();
        $createClassPage->assertSee($runningCourse->name);
        $createClassPage->assertDontSee($endedCourse->name);

        $storeHiddenClass = $this->actingAs($this->admin)->post(route('admin.classes.store'), [
            'class_name' => 'Lớp Từ Khóa Ẩn',
            'start_time' => now()->addDay()->format('Y-m-d'),
            'course_id' => $endedCourse->id,
            'status' => config('lms.class_status_running'),
            'days_of_week' => [1, 3],
        ]);
        $storeHiddenClass->assertSessionHasErrors(['course_id']);

        // Unhide moves back to open tab
        $okUnhide = $this->actingAs($this->admin)->patch(route('admin.courses.unhide', $endedCourse));
        $okUnhide->assertRedirect(route('admin.courses.index', ['tab' => 'open']));
        $okUnhide->assertSessionHas('success', 'Bỏ ẩn khóa học thành công');
        $this->assertFalse($endedCourse->fresh()->is_hidden);
    }

    public function test_non_admin_cannot_access_course_management(): void
    {
        $teacher = User::create([
            'name' => 'Teacher',
            'email' => 'teacher@test.local',
            'password' => Hash::make('password'),
            'role_id' => 2,
            'status' => User::STATUS_ACTIVE,
        ]);

        $course = Course::create([
            'name' => 'Sample',
            'description' => 'Desc',
            'duration' => '20',
            'target_listening' => 5.0,
            'output_overall' => 5.0,
        ]);

        $this->actingAs($teacher)->get(route('admin.courses.index'))->assertRedirect(route('teacher.dashboard'));
        $this->actingAs($teacher)->patch(route('admin.courses.hide', $course))->assertRedirect(route('teacher.dashboard'));
        $this->actingAs($teacher)->patch(route('admin.courses.unhide', $course))->assertRedirect(route('teacher.dashboard'));
    }
}
