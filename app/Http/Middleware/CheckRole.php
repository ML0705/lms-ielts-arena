<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * [KHUNG - Người 3 sửa, THAY file cũ; M1 - Người 1 sở hữu đăng nhập] Chặn theo vai trò và theo tài khoản bị khóa.
 *
 * Tài khoản bị khóa (users.status = inactive):
 *  - Admin, Giáo viên, Trợ lý lớp học: KHÔNG truy cập được hệ thống (đăng xuất ngay, báo bị khóa).
 *  - Học viên: vẫn đăng nhập được, nhưng không vào được các lớp đang hoạt động (nộp bài, làm bài);
 *    chỉ xem kết quả các lớp đã kết thúc (Hoàn thành hoặc Không hoàn thành). Phần này do EnsureClassAccess xử lý theo từng lớp.
 */
class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        // Lấy tên role từ bảng quan hệ ('admin', 'teacher', 'assistant', 'student')
        $userRole = $user->roleRelation ? $user->roleRelation->name : '';

        // Đồng bộ: trong DB là 'assistant' thì chuyển thành 'ta' như các route đang dùng
        if ($userRole === 'assistant') {
            $userRole = 'ta';
        }

        // Tài khoản bị khóa: chỉ học viên được đi tiếp (bị giới hạn ở EnsureClassAccess)
        if ($user->status === User::STATUS_INACTIVE && $userRole !== 'student') {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ Admin.',
            ]);
        }

        // Kiểm tra vai trò của user có nằm trong danh sách được phép không
        if (in_array($userRole, $roles)) {
            return $next($request);
        }

        // Sai vai trò: điều hướng về đúng phân hệ
        return match ($userRole) {
            'admin'   => redirect()->route('admin.accounts.index'),
            'teacher' => redirect()->route('teacher.dashboard'),
            'student' => redirect()->route('student.dashboard'),
            'ta'      => redirect()->route('ta.dashboard'),
            default   => redirect('/'),
        };
    }
}
