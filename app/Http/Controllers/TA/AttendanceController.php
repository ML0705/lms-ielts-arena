<?php

namespace App\Http\Controllers\TA;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Services\AttendanceService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * [M2 - Người 2] Quy trình 2.1.8: Điểm danh học viên theo buổi học và cảnh báo chuyên cần.
 * Controller chỉ đọc request, gọi AttendanceService và trả View (không viết SQL).
 */
class AttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendance) {}

    public function classAttendance(CourseClass $class)
    {
        $data = $this->attendance->getMatrixData($class, Auth::user());

        return view('ta.classes.attendance', $data);
    }

    public function storeMatrix(Request $request, CourseClass $class)
    {
        $validated = $request->validate([
            'attendance' => 'nullable|array',
            'selected_session_id' => 'nullable|string',
        ]);

        try {
            $this->attendance->confirmAndSave(
                $class,
                Auth::user(),
                $validated['attendance'] ?? [],
                $validated['selected_session_id'] ?? null
            );
        } catch (DomainException $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->back()
            ->with('success', 'Xác nhận kết thúc điểm danh và cập nhật dữ liệu thành công!');
    }
}
