# Phân công 4 người theo 4 module

Hệ thống có **18 quy trình** (2.1.1 đến 2.1.18), chia thành **4 module**. Mỗi người nhận trọn 1 module, không chia một quy trình cho hai người. Trưởng nhóm (Người 3) dựng thêm phần khung chung một lần ở đầu.

## 1. Bảng phân công

| Người | Module | Quy trình | Số QT | Điểm |
| --- | --- | --- | --- | --- |
| 1 | **M1. Tài khoản và Quản lý đào tạo** (Admin, đăng nhập) | 2.1.1 Đăng nhập, quên mật khẩu · 2.1.2 Quản lý tài khoản · 2.1.3 Quản lý khóa học · 2.1.4 Quản lý lớp học · 2.1.5 Quản lý thành viên lớp | 5 | 15 |
| 2 | **M2. Chuyên cần và Vòng đời học viên** (Trợ lý lớp học) | 2.1.6 Quản lý đơn xin nghỉ · 2.1.7 Gửi và duyệt đơn · 2.1.8 Điểm danh · 2.1.16 Bảo lưu, Hủy, Test lại · 2.1.17 Điểm giữa/cuối khóa | 5 | 15 |
| 3 (trưởng nhóm) | **M3. Học liệu, Ngân hàng đề và Giao bài** (Giáo viên) + khung chung | 2.1.9 Quản lý tài liệu · 2.1.10 Ngân hàng đề (đoạn văn, tải đề PDF) · 2.1.11 Giao bài · 2.1.18 Gia hạn nộp bài | 4 | 13 + 3 khung = 16 |
| 4 | **M4. Làm bài, Chấm bài và Tổng kết** | 2.1.12 Làm bài · 2.1.13 Chấm bài, Đủ/Thiếu bài · 2.1.14 Xem kết quả, phản hồi · 2.1.15 Tổng kết, phê duyệt, dashboard | 4 | 16 |

Tổng 18 quy trình (5 + 5 + 4 + 4). Điểm là ước lượng độ khó; chênh lệch giữa các người không quá 1 điểm.

### Cách tính điểm (để cả nhóm thấy chia đều)
| Quy trình | Điểm | Lý do |
| --- | --- | --- |
| 2.1.1 | 3 | Captcha từ lần sai thứ 2, học viên bị khóa vẫn đăng nhập, quên mật khẩu |
| 2.1.2 | 4 | Tạo hàng loạt từ Excel có xem trước, ràng buộc khóa theo vai trò, điều kiện xóa |
| 2.1.3 | 2 | CRUD, ẩn/bỏ ẩn, mục tiêu Overall tự tính |
| 2.1.4 | 2 | CRUD, tự tính ngày kết thúc, điều kiện sửa/xóa |
| 2.1.5 | 4 | Import Excel xem trước, cảnh báo mềm, xóa chỉ khi chưa có dữ liệu |
| 2.1.6 | 3 | Đơn nháp, upload minh chứng, thông báo theo trạng thái lớp |
| 2.1.7 | 3 | Duyệt/từ chối/hoàn tác, tự điền điểm danh |
| 2.1.8 | 3 | Bảng điểm danh, cộng dồn, cảnh báo mức 1/2 |
| 2.1.16 | 4 | 6 trạng thái, bảo lưu 1 lần, test lại, tự hủy quá hạn |
| 2.1.17 | 2 | 2 tab điểm, kỹ năng để trống bỏ qua |
| 2.1.9 | 2 | Upload/tải có kiểm tra quyền, lưu đĩa local |
| 2.1.10 | 5 | Excel có đoạn văn + câu hỏi, kiểm tra 4 phương án, xem trước, tải đề PDF |
| 2.1.11 | 2 | Form cấu hình giao bài, loại bài tập |
| 2.1.18 | 4 | Xin/duyệt/từ chối gia hạn, hạn riêng từng học viên |
| 2.1.12 | 5 | Đồng hồ, tự nộp, ghi âm, hạn riêng, tự nộp trắng |
| 2.1.13 | 4 | Chấm tay, Đủ/Thiếu theo hạn riêng, bỏ thời gian bảo lưu, cảnh báo |
| 2.1.14 | 3 | Khung phản hồi, đổi điểm có lịch sử, chỉ xem khi hết hạn muộn nhất |
| 2.1.15 | 4 | Xét đầu ra, điều kiện phê duyệt, chốt trạng thái, dashboard |

## 2. Từng module gồm những gì (file code)

| Module | Controller | Service / Model | View |
| --- | --- | --- | --- |
| **M1** (Người 1) | `Auth/*`, `ProfileController`, `Admin/AccountController`, `Admin/CourseController`, `Admin/ClassController`, `Admin/MemberController` | `AccountLockService`, `ClassMemberService`, `CourseTargetService`, `AccountImportService`, `ClassMemberImportService` | `auth/*`, `admin/*` |
| **M2** (Người 2) | `Student/LeaveRequestController`, `TA/LeaveRequestController`, `TA/AttendanceController`, `TA/ReservationController`, `TA/ExamScoreController` | `ReservationService`, `LearningResultService`, lệnh `reservations:cancel-expired` | `student/leave_requests/*`, `ta/classes/{attendance, leave_requests, reservations, retest, exam_scores}` |
| **M3** (Người 3) | `Teacher/MaterialController`, `Student/MaterialController`, `FileController`, `Teacher/ExamController` (ngân hàng đề), `Teacher/ExamExportController`, `Teacher/AssignmentController` (giao bài), `Teacher/ExtensionController`, `Student/ExtensionController` | `QuestionImportService`, `ExamPdfService`, `DeadlineService`, `ExtensionService`, model `Passage`, `AssignmentExtension`, `MaterialPolicy` | `teacher/{materials, exams, assignments, extensions}`, `student/extensions/*` |
| **M4** (Người 4) | `Student/AssignmentController`, `Student/SubmissionController`, `Student/FeedbackController`, `Student/SummaryController`, `Teacher/SubmissionController`, `Teacher/ClassroomSummaryController`, `TA/SummaryController` | `AssignmentStatusService`, `OutputEvaluationService`, `SummaryApprovalService`, `IeltsScoreService`, `NotificationService`, model `SubmissionStatus`, lệnh `submissions:process-overdue` | `student/classes/*` (làm bài, kết quả, tổng kết), `teacher/submissions/*`, `ta/classes/summary` |

## 3. Phần khung chung (Người 3 dựng trước khi chia việc)
- 7 migration, `ClassMemberStatus`, `config/lms.php`, `withPivot` cho Model, đăng ký middleware và lệnh trong `bootstrap/app.php`.
- `CheckRole`, `EnsureClassAccess`, `EnsureAssignedToClass`, `DashboardController`, `CaptchaController`.
- Tách `Student\ClassController` (506 dòng) thành các controller nhỏ; tách phần thành viên khỏi `Admin\ClassController`; bỏ closure trong routes; bỏ truy vấn trong view.
- Chuyển nơi lưu file sang đĩa `local`, tải qua `FileController`.
- Gom và merge `routes/web.php`, `layouts/*` (người khác gửi đoạn route trong Pull Request).

## 4. Chỗ nối giữa các module (cần báo nhau)

| Từ | Đến | Nối bằng |
| --- | --- | --- |
| M1 | M2, M3, M4 | Lớp, thành viên, `class_user.status` (thêm thành viên luôn qua `ClassMemberService::addMember`) |
| M1 | M2, M4 | Mục tiêu Overall của khóa học (`CourseTargetService::overallTarget`) cho test lại và xét đầu ra |
| M2 | M4 | Số buổi nghỉ; ngày bảo lưu / tiếp tục học (`DeadlineService::inReservation` bỏ bài trong thời gian bảo lưu); điểm giữa/cuối khóa (`learning_results`) |
| M3 | M4 | Lượt giao bài (`AssignmentDistribution`), đoạn văn và câu hỏi để làm bài; **hạn nộp của học viên** (`DeadlineService::forStudent`), có yêu cầu gia hạn chờ duyệt (`hasPending`) |
| M3 | M4 | Từ chối gia hạn khi hạn cũ đã qua: `ExtensionService` gọi `AssignmentStatusService` để tự nộp trắng và xét Đủ/Thiếu |
| M4 | M2 | Phê duyệt tổng kết đổi `class_user.status` sang Hoàn thành / Không hoàn thành và lớp sang Đã kết thúc (M2 ẩn nút bảo lưu khi lớp kết thúc) |
| M4 | M1 | Lớp Đã kết thúc là điều kiện để Admin khóa giáo viên, trợ lý (`AccountLockService`) |

## 5. Thứ tự làm
1. Người 3 dựng khung rồi gắn tag `v0.1-khung` (xem `02_HUONG_DAN_XAY_KHUNG_BAN_DAU.md`). Khung chưa xong thì chưa chia việc.
2. Cả 4 người làm song song module của mình trên nhánh `feature/m1-...`, `feature/m2-...`.
3. `routes/web.php` và `layouts/*` chỉ Người 3 merge.
4. Kiểm thử chéo theo cặp: Người 1 test M2, Người 2 test M4, Người 3 test M1, Người 4 test M3; tập trung vào các chỗ nối ở mục 4.

## 6. Việc chung của mỗi người
- Viết biểu đồ hoạt động, kịch bản ca sử dụng, biểu đồ tuần tự (Chương 2) và testcase (Chương 4) cho các quy trình trong module của mình.
- Chuẩn bị phần trình bày module (mục đích, chức năng, đoạn mã chính, demo một luồng).
- Pull Request vào `develop`, Người 3 review rồi merge.
