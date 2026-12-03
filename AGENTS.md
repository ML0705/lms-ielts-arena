Dự án Laravel MVC.
- Controller không viết SQL; View không truy vấn; nghiệp vụ đặt trong app/Services.
- Ngưỡng lấy từ config('lms.*'). Hạn nộp dùng DeadlineService::forStudent. Đếm thiếu bài dùng AssignmentStatusService::missingCount.
- Form POST có @csrf; file lưu đĩa local.
- Quyết định nghiệp vụ: docs/05_GHI_CHU_TONG_HOP.md (ưu tiên cao nhất).
- Chỉ sửa file thuộc module được giao (docs/01_PHAN_CONG_4_NGUOI_THEO_MODULE.md).
- Giao diện chỉ dùng layouts/app và components, xem docs/07_GIAO_DIEN.md.