<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

// [KHUNG - Người 3 dựng] Chuyển closure /dashboard trong routes/web.php vào Controller
class DashboardController extends Controller
{
    public function __invoke()
    {
        return match (Auth::user()->role) {
            'admin'   => redirect()->route('admin.accounts.index'),
            'teacher' => redirect()->route('teacher.dashboard'),
            'ta'      => redirect()->route('ta.dashboard'),
            'student' => redirect()->route('student.dashboard'),
            default   => abort(403, 'Tài khoản của bạn chưa được phân quyền truy cập.'),
        };
    }
}
