<?php

namespace Tests\Feature\M3;

use App\Enums\ClassMemberStatus;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Material;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaterialManagementTest extends TestCase
{
    private Course $course;
    private CourseClass $classA;
    private CourseClass $classB;
    private User $teacherA;
    private User $teacherB;
    private User $teacherOutside;
    private User $studentActive;
    private User $studentReserved;
    private User $studentCancelled;
    private User $studentFinished;
    private User $studentLocked;
    private User $studentOutside;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createMaterialTestSchema();

        Storage::fake('local');
        Storage::fake('public');

        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'admin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'assistant', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->course = Course::create([
            'name' => 'IELTS 6.5+',
        ]);

        $this->classA = CourseClass::create([
            'class_name' => 'IELTS-K20',
            'status'     => config('lms.class_status_running'),
            'course_id'  => $this->course->id,
        ]);

        $this->classB = CourseClass::create([
            'class_name' => 'IELTS-K21',
            'status'     => config('lms.class_status_ended'),
            'course_id'  => $this->course->id,
        ]);

        $this->teacherA = $this->makeUser('Teacher A', 'teacher-a@test.local', 2);
        $this->teacherB = $this->makeUser('Teacher B', 'teacher-b@test.local', 2);
        $this->teacherOutside = $this->makeUser('Teacher Outside', 'teacher-out@test.local', 2);

        $this->studentActive = $this->makeUser('Student Active', 'stu-active@test.local', 4);
        $this->studentReserved = $this->makeUser('Student Reserved', 'stu-reserved@test.local', 4);
        $this->studentCancelled = $this->makeUser('Student Cancelled', 'stu-cancelled@test.local', 4);
        $this->studentFinished = $this->makeUser('Student Finished', 'stu-finished@test.local', 4);
        $this->studentLocked = $this->makeUser('Student Locked', 'stu-locked@test.local', 4, User::STATUS_INACTIVE);
        $this->studentOutside = $this->makeUser('Student Outside', 'stu-out@test.local', 4);

        $this->attachMember($this->classA, $this->teacherA, null);
        $this->attachMember($this->classA, $this->teacherB, null);
        $this->attachMember($this->classA, $this->studentActive, ClassMemberStatus::DangHoc->value);
        $this->attachMember($this->classA, $this->studentReserved, ClassMemberStatus::BaoLuu->value);
        $this->attachMember($this->classA, $this->studentCancelled, ClassMemberStatus::Huy->value);
        $this->attachMember($this->classA, $this->studentLocked, ClassMemberStatus::DangHoc->value);

        $this->attachMember($this->classB, $this->studentFinished, ClassMemberStatus::HoanThanh->value);
        $this->attachMember($this->classB, $this->studentLocked, ClassMemberStatus::HoanThanh->value);
    }

    public function test_assigned_teacher_can_view_and_filter_materials(): void
    {
        Material::create([
            'title'           => 'Tài liệu Reading Band 7',
            'file_path'       => 'uploads/materials/reading.pdf',
            'file_type'       => 'pdf',
            'course_class_id' => $this->classA->id,
            'user_id'         => $this->teacherA->id,
        ]);
        Material::create([
            'title'           => 'Bài tập Listening Tuần 1',
            'file_path'       => 'uploads/materials/listening.docx',
            'file_type'       => 'docx',
            'course_class_id' => $this->classA->id,
            'user_id'         => $this->teacherB->id,
        ]);

        $response = $this->actingAs($this->teacherA)
            ->get(route('teacher.materials.index', ['class' => $this->classA->id, 'type' => 'pdf']));

        $response->assertOk();
        $response->assertSee('Tài liệu Reading Band 7');
        $response->assertDontSee('Bài tập Listening Tuần 1');
    }

    public function test_unassigned_teacher_cannot_access_class_materials(): void
    {
        $this->actingAs($this->teacherOutside)
            ->get(route('teacher.materials.index', $this->classA->id))
            ->assertForbidden();
    }

    public function test_teacher_can_upload_valid_material_to_local_disk(): void
    {
        $file = UploadedFile::fake()->create('cam-nang.pdf', 512, 'application/pdf');

        $response = $this->actingAs($this->teacherA)
            ->post(route('teacher.materials.store'), [
                'class_id' => $this->classA->id,
                'titles'   => ['Cẩm nang IELTS'],
                'files'    => [$file],
            ]);

        $response->assertRedirect(route('teacher.materials.index', ['class' => $this->classA->id]));
        $response->assertSessionHas('success', 'Upload tài liệu thành công');

        $material = Material::firstWhere('title', 'Cẩm nang IELTS');
        $this->assertNotNull($material);
        $this->assertSame('pdf', $material->file_type);
        $this->assertSame($this->teacherA->id, $material->user_id);

        Storage::disk('local')->assertExists($material->file_path);
        Storage::disk('public')->assertMissing($material->file_path);
    }

    public function test_teacher_can_upload_multiple_materials_at_once(): void
    {
        $file1 = UploadedFile::fake()->create('reading-week-1.pdf', 256, 'application/pdf');
        $file2 = UploadedFile::fake()->create('listening-notes.pdf', 300, 'application/pdf');

        $response = $this->actingAs($this->teacherA)
            ->post(route('teacher.materials.store'), [
                'class_id' => $this->classA->id,
                'titles'   => ['Đề Reading tuần 1', ''],
                'files'    => [$file1, $file2],
            ]);

        $response->assertRedirect(route('teacher.materials.index', ['class' => $this->classA->id]));
        $response->assertSessionHas('success', 'Upload tài liệu thành công (2 file)');

        $this->assertDatabaseCount('materials', 2);

        $m1 = Material::firstWhere('title', 'Đề Reading tuần 1');
        $m2 = Material::firstWhere('title', 'listening-notes');
        $this->assertNotNull($m1);
        $this->assertNotNull($m2);

        Storage::disk('local')->assertExists($m1->file_path);
        Storage::disk('local')->assertExists($m2->file_path);
    }

    public function test_teacher_upload_rejects_invalid_format_and_oversize_file(): void
    {
        $validFile = UploadedFile::fake()->create('ok.pdf', 100, 'application/pdf');
        $invalidFile = UploadedFile::fake()->create('script.exe', 100);

        $this->actingAs($this->teacherA)
            ->from(route('teacher.materials.index', $this->classA->id))
            ->post(route('teacher.materials.store'), [
                'class_id' => $this->classA->id,
                'titles'   => ['Ok file', 'Bad file'],
                'files'    => [$validFile, $invalidFile],
            ])
            ->assertRedirect(route('teacher.materials.index', $this->classA->id))
            ->assertSessionHasErrors('files.1');

        $maxKb = (int) config('lms.upload.material_max_kb', 20480);
        $oversizeFile = UploadedFile::fake()->create('huge.pdf', $maxKb + 10, 'application/pdf');

        $this->actingAs($this->teacherA)
            ->from(route('teacher.materials.index', $this->classA->id))
            ->post(route('teacher.materials.store'), [
                'class_id' => $this->classA->id,
                'titles'   => ['Huge file'],
                'files'    => [$oversizeFile],
            ])
            ->assertRedirect(route('teacher.materials.index', $this->classA->id))
            ->assertSessionHasErrors('files.0');

        $this->assertDatabaseCount('materials', 0);
    }

    public function test_unassigned_teacher_cannot_upload_to_class(): void
    {
        $file = UploadedFile::fake()->create('hack.pdf', 100, 'application/pdf');

        $this->actingAs($this->teacherOutside)
            ->post(route('teacher.materials.store'), [
                'class_id' => $this->classA->id,
                'titles'   => ['Unauthorized'],
                'files'    => [$file],
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('materials', 0);
    }

    public function test_only_uploader_teacher_can_delete_material(): void
    {
        $pathA = UploadedFile::fake()->create('a.pdf', 100, 'application/pdf')->store('uploads/materials', 'local');
        $materialA = Material::create([
            'title'           => 'Tài liệu của thầy A',
            'file_path'       => $pathA,
            'file_type'       => 'pdf',
            'course_class_id' => $this->classA->id,
            'user_id'         => $this->teacherA->id,
        ]);

        // Teacher B (cùng lớp nhưng không phải người tải lên) bị chặn khi xóa tài liệu của Teacher A
        $this->actingAs($this->teacherB)
            ->delete(route('teacher.materials.destroy', $materialA->id))
            ->assertForbidden();

        $this->assertDatabaseHas('materials', ['id' => $materialA->id]);
        Storage::disk('local')->assertExists($pathA);

        // Teacher B xem trang danh sách thấy nút Xóa bị disable cho tài liệu của Teacher A
        $pageB = $this->actingAs($this->teacherB)
            ->get(route('teacher.materials.index', $this->classA->id));
        $pageB->assertOk();
        $pageB->assertSee('Chỉ giáo viên tải lên mới được xóa tài liệu này');

        // Chính Teacher A xóa được
        $this->actingAs($this->teacherA)
            ->delete(route('teacher.materials.destroy', $materialA->id))
            ->assertRedirect(route('teacher.materials.index', ['class' => $this->classA->id]))
            ->assertSessionHas('success', 'Xóa tài liệu thành công');

        $this->assertDatabaseMissing('materials', ['id' => $materialA->id]);
        Storage::disk('local')->assertMissing($pathA);
    }

    public function test_download_enforces_material_policy_and_class_access(): void
    {
        $pathA = UploadedFile::fake()->create('class-a.pdf', 50, 'application/pdf')->store('uploads/materials', 'local');
        $materialA = Material::create([
            'title'           => 'Unit 1/2 Reading',
            'file_path'       => $pathA,
            'file_type'       => 'pdf',
            'course_class_id' => $this->classA->id,
            'user_id'         => $this->teacherA->id,
        ]);

        $pathB = UploadedFile::fake()->create('class-b.pdf', 50, 'application/pdf')->store('uploads/materials', 'local');
        $materialB = Material::create([
            'title'           => 'Tổng ôn cuối khóa',
            'file_path'       => $pathB,
            'file_type'       => 'pdf',
            'course_class_id' => $this->classB->id,
            'user_id'         => $this->teacherA->id,
        ]);

        // Giáo viên của lớp tải thành công (kể cả tiêu đề có dấu '/')
        $this->actingAs($this->teacherA)
            ->get(route('files.material', $materialA))
            ->assertOk()
            ->assertDownload('Unit 1-2 Reading.pdf');

        // Giáo viên ngoài lớp bị 403
        $this->actingAs($this->teacherOutside)
            ->get(route('files.material', $materialA))
            ->assertForbidden();

        // Học viên Đang học xem danh sách và tải thành công
        $this->actingAs($this->studentActive)
            ->get(route('student.classes.materials', $this->classA->id))
            ->assertOk()
            ->assertSee('Unit 1/2 Reading');

        $this->actingAs($this->studentActive)
            ->get(route('files.material', $materialA))
            ->assertOk();

        // Học viên Bảo lưu / Hủy / Ngoài lớp bị chặn xem trang & bị 403 khi tải
        foreach ([$this->studentReserved, $this->studentCancelled, $this->studentOutside] as $blockedStudent) {
            $this->actingAs($blockedStudent)
                ->get(route('student.classes.materials', $this->classA->id))
                ->assertRedirect(route('student.dashboard'));

            $this->actingAs($blockedStudent)
                ->get(route('files.material', $materialA))
                ->assertForbidden();
        }

        // Học viên bị khóa tài khoản: bị chặn ở lớp đang học, nhưng xem & tải được lớp đã kết thúc
        $this->actingAs($this->studentLocked)
            ->get(route('student.classes.materials', $this->classA->id))
            ->assertRedirect(route('student.dashboard'));

        $this->actingAs($this->studentLocked)
            ->get(route('files.material', $materialA))
            ->assertForbidden();

        $this->actingAs($this->studentLocked)
            ->get(route('student.classes.materials', $this->classB->id))
            ->assertOk()
            ->assertSee('Tổng ôn cuối khóa');

        $this->actingAs($this->studentLocked)
            ->get(route('files.material', $materialB))
            ->assertOk();

        // Học viên lớp đã kết thúc (active) xem & tải bình thường
        $this->actingAs($this->studentFinished)
            ->get(route('student.classes.materials', $this->classB->id))
            ->assertOk();
        $this->actingAs($this->studentFinished)
            ->get(route('files.material', $materialB))
            ->assertOk();
    }

    public function test_dashboard_to_materials_navigation_for_teacher_and_student(): void
    {
        $pathA = UploadedFile::fake()->create('hd3.pdf', 50, 'application/pdf')->store('uploads/materials', 'local');
        $material = Material::create([
            'title'           => 'Tài liệu HĐ3',
            'file_path'       => $pathA,
            'file_type'       => 'pdf',
            'course_class_id' => $this->classA->id,
            'user_id'         => $this->teacherA->id,
        ]);

        // HĐ2 -> HĐ3 -> HĐ4 -> HĐ5 -> HĐ6 (Giáo viên)
        $teacherDash = $this->actingAs($this->teacherA)->get(route('teacher.dashboard'));
        $teacherDash->assertOk();
        $teacherDash->assertSee(route('teacher.classes.show', $this->classA->id));
        $teacherDash->assertSee('Chi tiết');

        $teacherClassPage = $this->actingAs($this->teacherA)->get(route('teacher.classes.show', $this->classA->id));
        $teacherClassPage->assertOk();
        $teacherClassPage->assertSee(route('teacher.materials.index', ['class' => $this->classA->id]));

        $teacherMaterials = $this->actingAs($this->teacherA)->get(route('teacher.materials.index', ['class' => $this->classA->id]));
        $teacherMaterials->assertOk();
        $teacherMaterials->assertSee('Upload tài liệu');
        $teacherMaterials->assertSee('Download tài liệu');
        $teacherMaterials->assertSee(route('files.material', $material));

        // HĐ2 -> HĐ3 (Học viên trang chủ có nút Chi tiết -> student.classes.show)
        $studentDash = $this->actingAs($this->studentActive)->get(route('student.dashboard'));
        $studentDash->assertOk();
        $studentDash->assertSee(route('student.classes.show', $this->classA->id));
        $studentDash->assertSee('Chi tiết');

        // HĐ6 -> HĐ16 (Học viên xem danh sách tài liệu theo phân quyền: có Download tài liệu, không có Upload/Xóa)
        $studentMaterials = $this->actingAs($this->studentActive)->get(route('student.classes.materials', $this->classA->id));
        $studentMaterials->assertOk();
        $studentMaterials->assertSee('Download tài liệu');
        $studentMaterials->assertSee(route('files.material', $material));
        $studentMaterials->assertDontSee('Upload tài liệu');
        $studentMaterials->assertDontSee('Xác nhận xóa tài liệu');
    }

    private function createMaterialTestSchema(): void
    {
        foreach (['materials', 'notification_recipients', 'notifications', 'class_user', 'course_classes', 'courses', 'users', 'roles'] as $table) {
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
            $table->foreignId('course_class_id')->constrained('course_classes');
            $table->foreignId('user_id')->constrained('users');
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

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('content')->nullable();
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

        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->timestamp('uploaded_at')->nullable();
            $table->string('file_path');
            $table->string('file_type', 50)->nullable();
            $table->foreignId('course_class_id')->constrained('course_classes');
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
        });
    }

    private function makeUser(string $name, string $email, int $roleId, string $status = User::STATUS_ACTIVE): User
    {
        return User::create([
            'name'     => $name,
            'email'    => $email,
            'password' => Hash::make('12345678'),
            'role_id'  => $roleId,
            'status'   => $status,
        ]);
    }

    private function attachMember(CourseClass $class, User $user, ?string $status): void
    {
        DB::table('class_user')->insert([
            'course_class_id' => $class->id,
            'user_id'         => $user->id,
            'status'          => $status,
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);
    }
}
