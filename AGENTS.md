Dự án Laravel MVC.
- Controller không viết SQL; View không truy vấn; nghiệp vụ đặt trong app/Services.
- Ngưỡng lấy từ config('lms.*'). Hạn nộp dùng DeadlineService::forStudent. Đếm thiếu bài dùng AssignmentStatusService::missingCount.
- Form POST có @csrf; file lưu đĩa local.
- Quyết định nghiệp vụ: docs/05_GHI_CHU_TONG_HOP.md (ưu tiên cao nhất).
- Chỉ sửa file thuộc module được giao (docs/01_PHAN_CONG_4_NGUOI_THEO_MODULE.md).
- Giao diện chỉ dùng layouts/app và components, xem docs/07_GIAO_DIEN.md.
- Lưu ý đã sửa các chỗ thuộc phạm vi M4 trên nhánh `feature/m3` (để M4 đối chiếu khi tách `Student\AssignmentController` và ghép nhánh):
  1. `app/Http/Controllers/Student/ClassController.php`:
     - `show()`: đổi eager-load `'assignment.assignmentType'` -> `'assignment', 'type'`, truyền thêm `$studentDeadlines` (tính từ `DeadlineService::forStudent()`).
     - `assignmentDetail()`: đổi dùng `$studentDeadline` (`DeadlineService::forStudent()`), `$canRequestExtension` (`ExtensionService::canRequest()`), `$canRevealAnswers` (`DeadlineService::canRevealAnswers()`), `$extensions` (`AssignmentExtension` của học viên).
  2. `resources/views/student/classes/assignments/index.blade.php`: bỏ `$dist->assignment->assignmentType->name`, chỉ dùng `$dist->type->name`; hiển thị hạn từ `$studentDeadlines[$dist->id]` (kèm nhãn `Đã gia hạn` nếu có).
  3. `resources/views/student/classes/assignments/detail.blade.php`: hiển thị `Hạn nộp hiện tại` theo `$studentDeadline`, hiện nút `Xin gia hạn` khi `$canRequestExtension`, mở chi tiết bài nộp theo `$canRevealAnswers`, và hiển thị bảng `Yêu cầu gia hạn của bạn` (`$extensions`).