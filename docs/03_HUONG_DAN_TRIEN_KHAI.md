# Hướng dẫn triển khai: từ khung đến sản phẩm

Áp dụng sau khi khung đã xong (tag `v0.1-khung`). Mỗi người làm quy trình của mình theo cùng một cách.

## 1. Quy trình làm một nghiệp vụ (7 bước)
1. **Đọc quy trình trong tài liệu** (bảng HĐ, các TH). Mỗi HĐ của "Hệ thống" là một việc code; mỗi TH là một nhánh kiểm tra. Đối chiếu giả mã cùng quy trình.
2. **Tạo nhánh:** `git checkout develop && git pull && git checkout -b feature/m<số>-<ten-quy-trinh>`.
3. **CSDL:** bảng/cột đã có trong 7 migration của khung chưa. Thiếu thì thêm migration mới (không sửa migration đã chạy).
4. **Service:** viết nghiệp vụ vào Service, dùng lại Service có sẵn (`DeadlineService`, `AssignmentStatusService`...).
5. **Controller + Form Request:** đọc request, gọi Service, bắt `DomainException` để báo lỗi, trả View/redirect.
6. **View:** chỉ hiển thị; form POST có `@csrf`.
7. **Kiểm thử và Pull Request:** chạy từng TH, viết testcase (Chương 4), mở Pull Request vào `develop`.

## 2. Ví dụ làm từ đầu đến cuối: 2.1.18 Gia hạn nộp bài (M3)
| HĐ trong tài liệu | Code tương ứng |
| --- | --- |
| HĐ4: hiện nút "Xin gia hạn" theo điều kiện | `ExtensionService::canRequest()` gọi trong `Student\AssignmentController` (view chi tiết bài) |
| HĐ6-HĐ8: form, kiểm tra hợp lệ | `Student\ExtensionController::create/store`, `ExtensionRequest` (lý do, file 2MB), `ExtensionService::request()` (hạn sau hạn hiện tại, không sau ngày kết thúc lớp) |
| HĐ9: lưu Chờ duyệt, báo giáo viên | `AssignmentExtension::create`, `NotificationService::send` |
| HĐ11: danh sách 3 tab | `Teacher\ExtensionController::index` + `teacher/extensions/index.blade.php` |
| HĐ13-HĐ15: duyệt, chốt hạn riêng | `ExtensionService::approve()`; từ đây `DeadlineService::forStudent()` trả hạn mới cho riêng học viên |
| HĐ16-HĐ18: từ chối, xử lý ngay nếu hạn cũ đã qua | `ExtensionService::reject()` gọi `AssignmentStatusService::submitBlankIfMissing()` và `evaluate()` |
| Ảnh hưởng 2.1.12 - 2.1.15 | M4 dùng `forStudent`, `hasPending`, `canRevealAnswers`; `SummaryApprovalService` chặn phê duyệt khi còn yêu cầu chờ |

## 3. Định nghĩa "xong" cho một nghiệp vụ
- Chạy được luồng chính và mọi TH trong tài liệu.
- Controller không có SQL, View không có truy vấn, form có `@csrf`, upload kiểm tra định dạng và dung lượng.
- Vai trò khác truy cập bị 403; Trợ lý/Giáo viên lớp khác bị 403.
- Có testcase và ảnh chụp giao diện.
- Pull Request được Người 3 review và merge.

## 4. Lịch gợi ý (4 tuần)
| Tuần | Việc |
| --- | --- |
| 0 | Người 3 dựng khung, gắn tag `v0.1-khung` |
| 1 | Mỗi người làm luồng chính các quy trình của module mình |
| 2 | Đủ TH, validate, phân quyền; Người 3 merge routes; nối M3 → M4 (hạn nộp, gia hạn) và M2 → M4 (bảo lưu, điểm) |
| 3 | Kiểm thử chéo theo cặp (1 test M2, 2 test M4, 3 test M1, 4 test M3), sửa lỗi |
| 4 | Báo cáo, ảnh chụp, kiểm thử bảo mật (CSRF, upload, truy cập file trực tiếp, đổi id trên URL), chuẩn bị demo |

## 5. Triển khai chạy thử trên máy chủ
- PHP 8.3, Apache/Nginx, MySQL, Composer. Thư mục gốc web trỏ vào `public/`.
- `composer install --no-dev`, `php artisan key:generate`, `php artisan migrate --force`, `php artisan config:cache`, `php artisan route:cache`.
- Cron `* * * * * php artisan schedule:run` để chạy: tự hủy bảo lưu quá hạn (hằng ngày), tự nộp bài trắng và xét Đủ/Thiếu bài (mỗi 15 phút), nhắc hạn nộp.
- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, `SESSION_SECURE_COOKIE=true`.
