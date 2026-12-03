<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;

/**
 * [M4 - Người 4] KHUNG: tách từ Student\ClassController (506 dòng) cho gọn.
 * Chuyển các phương thức: assignmentDetail, takeAssignment
 * Sau khi chuyển: cập nhật tên controller trong routes/web.php, xóa phương thức cũ ở ClassController.
 * Ghi nhớ (2.1.12): dùng DeadlineService::forStudent() thay close_time (hạn riêng khi được gia hạn);
 *   đồng hồ = min(thời gian làm bài, hạn - bây giờ); hiển thị đoạn văn cùng nhóm câu hỏi; nút "Xin gia hạn" khi ExtensionService::canRequest().
 */
class AssignmentController extends Controller
{
    // TODO
}
