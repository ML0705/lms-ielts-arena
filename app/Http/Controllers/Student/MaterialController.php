<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;

/**
 * [M3 - Người 3] KHUNG (2.1.9): tách từ Student\ClassController (506 dòng) cho gọn.
 * Chuyển các phương thức: materials, downloadMaterial (dùng FileController + MaterialPolicy)
 * Sau khi chuyển: cập nhật tên controller trong routes/web.php, xóa phương thức cũ ở ClassController.
 * Ghi nhớ (2.1.9): tải qua FileController::material (MaterialPolicy); học viên bị khóa chỉ tải tài liệu lớp đã kết thúc.
 */
class MaterialController extends Controller
{
    // TODO
}
