<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\User;
use App\Services\ClassMemberService;
use DomainException;
use Illuminate\Http\Request;

/**
 * [M1 - Người 1] Quy trình 2.1.5 Quản lý thành viên lớp học.
 * TODO (Người 1): chuyển từ Admin\ClassController các hàm members, previewMembers, storeBulkMembers,
 * searchUsers, downloadSample (dùng ClassMemberImportService). Mọi chỗ thêm thành viên gọi ClassMemberService::addMember()
 * và hiển thị softWarnings() trước khi lưu. Sau khi chuyển: cập nhật routes/web.php, xóa hàm cũ ở ClassController.
 */
class MemberController extends Controller
{
    public function __construct(private ClassMemberService $members) {}

    // Thêm lẻ: lần 1 trả cảnh báo mềm (nếu có); Admin bấm "Xác nhận" gửi lại kèm confirmed=1
    public function addSingle(Request $request, CourseClass $class)
    {
        $user = User::findOrFail($request->integer('user_id'));
        $warnings = $this->members->softWarnings($class, [$user]);
        if ($warnings && ! $request->boolean('confirmed')) {
            return back()->with('soft_warnings', $warnings)->withInput();
        }
        try {
            $this->members->addMember($class, $user);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Thêm thành viên lớp học thành công');
    }

    public function remove(CourseClass $class, User $user)
    {
        try {
            $this->members->remove($class, $user);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Xóa thành viên khỏi lớp thành công');
    }
}
