<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LoginAndPasswordResetTest extends TestCase
{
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
    }

    private function createMinimalSchema(): void
    {
        foreach (['password_reset_tokens', 'users', 'roles'] as $table) {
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

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function test_login_screen_renders_captcha_immediately(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('captcha-img');
        $response->assertSee('name="captcha"', false);
    }

    public function test_login_rejects_invalid_captcha_before_authenticating(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.local',
            'password' => Hash::make('12345678'),
            'role_id' => 1,
            'status' => User::STATUS_ACTIVE,
        ]);

        $response = $this->from(route('login'))
            ->withSession([AuthService::SESSION_CAPTCHA_KEY => 'DWXM5'])
            ->post(route('login'), [
                'email' => $user->email,
                'password' => '12345678',
                'captcha' => 'WRONG',
            ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'captcha' => AuthService::INVALID_CAPTCHA_MESSAGE,
        ]);
        $this->assertNull(session(AuthService::SESSION_CAPTCHA_KEY));
        $this->assertGuest();
    }

    public function test_locked_staff_is_rejected_while_locked_student_can_login_with_warning(): void
    {
        $lockedTeacher = User::create([
            'name' => 'GV Khóa',
            'email' => 'gv.locked@test.local',
            'password' => Hash::make('12345678'),
            'role_id' => 2,
            'status' => User::STATUS_INACTIVE,
        ]);

        // HĐ5 TH1: locked non-student is rejected immediately
        $staffRes = $this->from(route('login'))
            ->withSession([AuthService::SESSION_CAPTCHA_KEY => 'DWXM5'])
            ->post(route('login'), [
                'email' => $lockedTeacher->email,
                'password' => 'wrong-pass',
                'captcha' => 'dwxm5',
            ]);

        $staffRes->assertRedirect(route('login'));
        $staffRes->assertSessionHasErrors([
            'email' => AuthService::LOCKED_STAFF_MESSAGE,
        ]);
        $this->assertGuest();

        // HĐ5 TH2 + HĐ9: locked student can login with warning banner
        $lockedStudent = User::create([
            'name' => 'HV Khóa',
            'email' => 'hv.locked@test.local',
            'password' => Hash::make('12345678'),
            'role_id' => 4,
            'status' => User::STATUS_INACTIVE,
        ]);

        $studentRes = $this->withSession([AuthService::SESSION_CAPTCHA_KEY => 'AB34K'])
            ->post(route('login'), [
                'email' => $lockedStudent->email,
                'password' => '12345678',
                'captcha' => 'ab34k',
            ]);

        $this->assertAuthenticatedAs($lockedStudent);
        $studentRes->assertRedirect(route('student.dashboard', absolute: false));
        $studentRes->assertSessionHas('warning', AuthService::LOCKED_STUDENT_WARNING);
    }

    public function test_invalid_credentials_fail_and_active_roles_redirect_correctly(): void
    {
        $ta = User::create([
            'name' => 'Trợ lý A',
            'email' => 'ta@test.local',
            'password' => Hash::make('12345678'),
            'role_id' => 3,
            'status' => User::STATUS_ACTIVE,
        ]);

        // HĐ7 TH2: wrong password
        $badRes = $this->from(route('login'))
            ->withSession([AuthService::SESSION_CAPTCHA_KEY => 'QWER2'])
            ->post(route('login'), [
                'email' => $ta->email,
                'password' => 'wrong-password',
                'captcha' => 'QWER2',
            ]);

        $badRes->assertRedirect(route('login'));
        $badRes->assertSessionHasErrors([
            'email' => AuthService::INVALID_CREDENTIALS_MESSAGE,
        ]);
        $this->assertNull(session(AuthService::SESSION_CAPTCHA_KEY));
        $this->assertGuest();

        // HĐ8-HĐ9: valid login redirects by role
        $okRes = $this->withSession([AuthService::SESSION_CAPTCHA_KEY => 'ZXCV9'])
            ->post(route('login'), [
                'email' => $ta->email,
                'password' => '12345678',
                'captcha' => 'ZXCV9',
            ]);

        $this->assertAuthenticatedAs($ta);
        $okRes->assertRedirect(route('ta.dashboard', absolute: false));
    }

    public function test_forgot_and_reset_password_flow_uses_vietnamese_messages(): void
    {
        Notification::fake();

        $user = User::create([
            'name' => 'Học viên',
            'email' => 'student@test.local',
            'password' => Hash::make('oldpass123'),
            'role_id' => 4,
            'status' => User::STATUS_ACTIVE,
        ]);

        // HĐ12 TH1: wrong CAPTCHA
        $badCaptcha = $this->from(route('password.request'))
            ->withSession([AuthService::SESSION_CAPTCHA_KEY => 'MNBV4'])
            ->post(route('password.email'), [
                'email' => $user->email,
                'captcha' => 'NOPE',
            ]);
        $badCaptcha->assertSessionHasErrors(['captcha' => AuthService::INVALID_CAPTCHA_MESSAGE]);

        // HĐ13 TH1: non-existent email
        $missingEmail = $this->from(route('password.request'))
            ->withSession([AuthService::SESSION_CAPTCHA_KEY => 'MNBV4'])
            ->post(route('password.email'), [
                'email' => 'missing@test.local',
                'captcha' => 'mnbv4',
            ]);
        $missingEmail->assertSessionHasErrors(['email' => 'Email chưa được đăng ký tài khoản.']);

        // HĐ14: valid email sends reset link
        $sentRes = $this->from(route('password.request'))
            ->withSession([AuthService::SESSION_CAPTCHA_KEY => 'MNBV4'])
            ->post(route('password.email'), [
                'email' => $user->email,
                'captcha' => 'MNBV4',
            ]);
        $sentRes->assertSessionHas('status', 'Hệ thống đã gửi liên kết đặt lại mật khẩu đến email của bạn.');

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            // HĐ18 TH1: password mismatch
            $mismatch = $this->from(route('password.reset', $notification->token))
                ->post(route('password.store'), [
                    'token' => $notification->token,
                    'email' => $user->email,
                    'password' => 'newpass123',
                    'password_confirmation' => 'different123',
                ]);
            $mismatch->assertSessionHasErrors(['password' => 'Mật khẩu xác nhận không khớp.']);

            // HĐ19: valid reset
            $okReset = $this->post(route('password.store'), [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ]);
            $okReset->assertRedirect(route('login'));
            $okReset->assertSessionHas('status', 'Đặt lại mật khẩu thành công.');

            return true;
        });

        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
    }
}
