<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * [KHUNG - Người 3 dựng] Giáo viên, Trợ lý chỉ thao tác trên lớp MÌNH tham gia (có bản ghi trong class_user).
 *
 * Dùng cho route nhóm role:ta (và role:teacher) có tham số {class}:
 *   ->middleware('class.assigned')
 * Trợ lý lớp A không xem hay thao tác được dữ liệu lớp B (điểm danh, đơn nghỉ, tổng kết, bảo lưu, nhập điểm...).
 */
class EnsureAssignedToClass
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $class = $request->route('class');
        $classId = $class instanceof Model ? $class->getKey() : $class;

        $assigned = $user && DB::table('class_user')
            ->where('course_class_id', $classId)
            ->where('user_id', $user->id)
            ->exists();

        abort_unless($assigned, 403, 'Bạn không có quyền truy cập dữ liệu lớp học này.');

        return $next($request);
    }
}
