<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;

/**
 * [M4 - Người 4] KHUNG: tách từ Student\ClassController (506 dòng) cho gọn.
 * Chuyển các phương thức: submitAssignment, viewSubmission (chấm tự động trắc nghiệm/điền từ dùng IeltsScoreService)
 * Sau khi chuyển: cập nhật tên controller trong routes/web.php, xóa phương thức cũ ở ClassController.
 * Ghi nhớ (2.1.12-2.1.14): ghi submit_method; nút xem chi tiết bài chỉ bật khi DeadlineService::canRevealAnswers().
 */
class SubmissionController extends Controller
{
    // TODO
}
