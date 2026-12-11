<?php

namespace Tests\Feature\M3;

use App\Enums\ClassMemberStatus;
use App\Models\Assignment;
use App\Models\AssignmentDistribution;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\LessonSession;
use App\Models\Passage;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PassageAudioStreamTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        foreach ([
            'assignment_distributions', 'passages', 'assignments', 'assignment_types',
            'skills', 'lesson_sessions', 'class_user', 'course_classes', 'courses', 'users', 'roles',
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
            $table->string('status')->default('Đang diễn ra');
            $table->foreignId('course_id')->constrained('courses');
            $table->timestamps();
        });
        Schema::create('class_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_class_id')->constrained('course_classes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status')->nullable();
            $table->timestamps();
        });
        Schema::create('lesson_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_class_id')->constrained('course_classes')->cascadeOnDelete();
            $table->date('lesson_date');
            $table->timestamps();
        });
        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('name');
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
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
        });
        Schema::create('passages', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('order_number');
            $table->string('section', 100);
            $table->string('title', 300)->nullable();
            $table->longText('content')->nullable();
            $table->string('file_path', 500)->nullable();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills');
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

        DB::table('roles')->insert([
            ['id' => 2, 'name' => 'teacher'],
            ['id' => 4, 'name' => 'student'],
        ]);
        DB::table('skills')->insert(['id' => 1, 'name' => 'Listening']);
        DB::table('assignment_types')->insert(['id' => 1, 'name' => 'Bài tập về nhà']);
    }

    public function test_streams_google_drive_audio_for_enrolled_student_and_blocks_outsider(): void
    {
        $teacher = User::create([
            'name' => 'GV', 'email' => 'gv@test.local', 'password' => Hash::make('12345678'), 'role_id' => 2, 'status' => 'active',
        ]);
        $studentEnrolled = User::create([
            'name' => 'HV1', 'email' => 'hv1@test.local', 'password' => Hash::make('12345678'), 'role_id' => 4, 'status' => 'active',
        ]);
        $studentOutsider = User::create([
            'name' => 'HV2', 'email' => 'hv2@test.local', 'password' => Hash::make('12345678'), 'role_id' => 4, 'status' => 'active',
        ]);

        $course = Course::create(['name' => 'IELTS']);
        $class = CourseClass::create(['class_name' => 'L1', 'status' => 'Đang diễn ra', 'course_id' => $course->id]);
        DB::table('class_user')->insert([
            'course_class_id' => $class->id,
            'user_id'         => $studentEnrolled->id,
            'status'          => ClassMemberStatus::DangHoc->value,
        ]);

        $session = LessonSession::create(['course_class_id' => $class->id, 'lesson_date' => now()->toDateString()]);
        $exam = Assignment::create(['title' => 'Listening 01', 'user_id' => $teacher->id]);
        $passage = Passage::create([
            'assignment_id' => $exam->id,
            'skill_id'      => 1,
            'order_number'  => 1,
            'section'       => 'Part 1',
            'file_path'     => 'https://drive.google.com/file/d/19RS4yjQACwyQmh4HlwIvQxIoLW09vVzP/view?usp=drive_link',
        ]);

        AssignmentDistribution::create([
            'assignment_id'      => $exam->id,
            'assignment_type_id' => 1,
            'user_id'            => $teacher->id,
            'lesson_session_id'  => $session->id,
            'open_time'          => now()->subMinute(),
            'close_time'         => now()->addDay(),
            'status'             => 'Đang mở',
        ]);

        Http::fake([
            'https://drive.google.com/uc*' => Http::response('FAKE_MP3_BYTES', 200, ['Content-Type' => 'audio/mpeg']),
        ]);

        // Học viên ngoài lớp bị chặn 403
        $this->actingAs($studentOutsider)
            ->get(route('files.passage-audio', $passage->id))
            ->assertForbidden();

        // Học viên trong lớp phát được và cache lại file trên đĩa local
        $res = $this->actingAs($studentEnrolled)->get(route('files.passage-audio', $passage->id));
        $res->assertOk();
        $res->assertHeader('Content-Type', 'audio/mpeg');
        Storage::disk('local')->assertExists('audio-cache/19RS4yjQACwyQmh4HlwIvQxIoLW09vVzP.audio');
    }
}
