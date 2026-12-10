<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

/**
 * [M1 - Người 1] Quy trình 2.1.1: nghiệp vụ đăng nhập (kèm CAPTCHA ngay từ đầu) và quên mật khẩu.
 */
class AuthService
{
    public const SESSION_CAPTCHA_KEY = 'captcha_code';

    public const LOCKED_STAFF_MESSAGE = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.';
    public const LOCKED_STUDENT_WARNING = 'Tài khoản của bạn đang bị khóa, một số chức năng học tập (như làm bài, gửi đơn xin nghỉ) tạm thời không sử dụng được; bạn chỉ xem được kết quả các lớp đã kết thúc. Vui lòng liên hệ quản trị viên.';
    public const INVALID_CREDENTIALS_MESSAGE = 'Email hoặc mật khẩu không chính xác. Vui lòng thử lại.';
    public const INVALID_CAPTCHA_MESSAGE = 'Mã xác thực bảo mật CAPTCHA không chính xác. Vui lòng thử lại.';

    /**
     * Kiểm tra mã CAPTCHA (không phân biệt hoa/thường) và xóa mã cũ khỏi session.
     */
    public function verifyCaptcha(?string $input): bool
    {
        $expected = (string) session()->pull(self::SESSION_CAPTCHA_KEY, '');

        if ($expected === '' || ! is_string($input)) {
            return false;
        }

        return hash_equals(mb_strtoupper($expected), mb_strtoupper(trim($input)));
    }

    /**
     * HĐ5: Kiểm tra trạng thái & vai trò trước khi xác thực mật khẩu.
     * Admin, Giáo viên, Trợ lý bị khóa thì từ chối ngay; Học viên bị khóa được đi tiếp.
     *
     * @throws ValidationException
     */
    public function ensureAccountNotLockedStaff(string $email): void
    {
        $user = User::with('roleRelation')
            ->where('email', strtolower(trim($email)))
            ->first();

        if ($user && ! $user->isActive() && ! $user->isStudent()) {
            throw ValidationException::withMessages([
                'email' => self::LOCKED_STAFF_MESSAGE,
            ]);
        }
    }

    /**
     * Xử lý trạng thái tài khoản sau khi xác thực thông tin đăng nhập thành công.
     *
     * @throws ValidationException
     */
    public function handleAuthenticatedUser(User $user): void
    {
        if ($user->isActive()) {
            return;
        }

        if (! $user->isStudent()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => self::LOCKED_STAFF_MESSAGE,
            ]);
        }

        session()->flash('warning', self::LOCKED_STUDENT_WARNING);
    }

    public function redirectUrlFor(User $user): string
    {
        return match (true) {
            $user->isAdmin() => route('admin.accounts.index', absolute: false),
            $user->isTeacher() => route('teacher.dashboard', absolute: false),
            $user->isTA() => route('ta.dashboard', absolute: false),
            $user->isStudent() => route('student.dashboard', absolute: false),
            default => route('dashboard', absolute: false),
        };
    }

    /**
     * Gửi liên kết đặt lại mật khẩu và chuẩn hóa thông báo tiếng Việt.
     *
     * @return array{sent: bool, message: string}
     */
    public function sendPasswordResetLink(string $email): array
    {
        $status = Password::sendResetLink(['email' => $email]);

        if ($status === Password::RESET_LINK_SENT) {
            return [
                'sent' => true,
                'message' => 'Hệ thống đã gửi liên kết đặt lại mật khẩu đến email của bạn.',
            ];
        }

        $message = match ($status) {
            Password::INVALID_USER => 'Email chưa được đăng ký tài khoản.',
            Password::RESET_THROTTLED => 'Vui lòng đợi trước khi gửi lại yêu cầu đặt lại mật khẩu.',
            default => 'Không thể gửi liên kết đặt lại mật khẩu. Vui lòng thử lại.',
        };

        return [
            'sent' => false,
            'message' => $message,
        ];
    }

    public function resetErrorMessage(string $status): string
    {
        return match ($status) {
            Password::INVALID_USER => 'Email chưa được đăng ký tài khoản.',
            Password::INVALID_TOKEN => 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.',
            default => 'Không thể đặt lại mật khẩu. Vui lòng thử lại.',
        };
    }
}
