<?php

namespace App\Http\Middleware;

use App\Enums\ClassMemberStatus;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * [KHUNG - Người 3 dựng; M4 - Người 4 sở hữu] Khóa quyền vào LỚP theo class_user.status
 * và theo trạng thái tài khoản của học viên.
 *
 * Dùng cho route học viên có tham số {class}:
 *   ->middleware('class.access')        phải đang học (Đang học / Tiếp tục học): làm bài, nộp bài, gửi phản hồi
 *   ->middleware('class.access:view')   chỉ xem: thêm lớp đã kết thúc (Hoàn thành, Không hoàn thành): kết quả, tổng kết, tài liệu
 *
 * Bảo lưu và Hủy: không vào được lớp đó, các lớp khác vẫn bình thường.
 * Tài khoản học viên bị khóa: chỉ được xem (mode view) các lớp đã kết thúc, không vào lớp đang hoạt động.
 */
class EnsureClassAccess
{
    public function handle(Request $request, Closure $next, string $mode = 'attend'): Response
    {
        $user = $request->user();

        // Chỉ áp dụng cho học viên; Admin, Giáo viên, Trợ lý có middleware role riêng
        if (! $user || $user->role !== 'student') {
            return $next($request);
        }

        $class = $request->route('class');
        $classId = $class instanceof Model ? $class->getKey() : $class;

        $value = DB::table('class_user')
            ->where('course_class_id', $classId)
            ->where('user_id', $user->id)
            ->value('status');

        $status = $value ? ClassMemberStatus::tryFrom($value) : null;
        $locked = $user->status === User::STATUS_INACTIVE;

        if ($locked) {
            // Tài khoản bị khóa: chỉ xem lớp đã kết thúc (Hoàn thành hoặc Không hoàn thành)
            $allowed = $mode === 'view' && $status?->isFinished();
        } else {
            $allowed = $mode === 'view' ? $status?->canView() : $status?->canAttend();
        }

        if ($allowed) {
            return $next($request);
        }

        $message = match (true) {
            $locked => 'Tài khoản của bạn đang bị khóa nên không thể vào lớp học đang hoạt động. Bạn chỉ xem được kết quả các lớp đã kết thúc.',
            $status === ClassMemberStatus::BaoLuu => 'Bạn đang bảo lưu lớp này. Vui lòng liên hệ Trợ lý lớp học để test lại và quay lại học.',
            $status === ClassMemberStatus::Huy => 'Bạn không còn học lớp này.',
            default => 'Bạn không có quyền truy cập lớp học này.',
        };

        return redirect()->route('student.dashboard')->with('error', $message);
    }
}
