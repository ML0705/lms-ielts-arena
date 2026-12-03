# Cây cấu trúc toàn dự án LMS IELTS Arena (Laravel, MVC)

Chú thích: **[CÓ]** đã có trong code nhóm · **[SỬA]** có rồi, cần sửa · **[MỚI]** file trong khung này.
`M#` là module, số trong ngoặc là người phụ trách. Thư mục code vẫn tổ chức theo vai trò (Admin, TA, Teacher, Student) theo quy ước Laravel; phân công gom theo module.

| Module | Quy trình | Người |
| --- | --- | --- |
| M1 Tài khoản và Quản lý đào tạo | 2.1.1, 2.1.2, 2.1.3, 2.1.4, 2.1.5 | 1 |
| M2 Chuyên cần và Vòng đời học viên | 2.1.6, 2.1.7, 2.1.8, 2.1.16, 2.1.17 | 2 |
| M3 Học liệu, Ngân hàng đề và Giao bài + khung | 2.1.9, 2.1.10, 2.1.11, 2.1.18 | 3 (trưởng nhóm) |
| M4 Làm bài, Chấm bài và Tổng kết | 2.1.12, 2.1.13, 2.1.14, 2.1.15 | 4 |

## Controller (tầng C)
```
app/Http/Controllers/
├── Auth/*                              [SỬA] M1 (1)  2.1.1 đăng nhập (captcha, khóa theo vai trò), quên mật khẩu
├── ProfileController.php               [CÓ]  M1 (1)
├── CaptchaController.php               [MỚI] khung (3) dựng; M1 (1) gắn vào đăng nhập
├── DashboardController.php             [MỚI] khung (3) thay closure /dashboard
├── FileController.php                  [MỚI] M3 (3) tải file có kiểm tra quyền; M2 thêm minh chứng nghỉ; M4 thêm audio
├── NotificationController.php          [CÓ]  M4 (4)
├── Admin/
│   ├── AccountController.php           [SỬA] M1 (1) 2.1.2 khóa (AccountLockService), xóa (canDelete), import Excel
│   ├── CourseController.php            [SỬA] M1 (1) 2.1.3 mục tiêu kỹ năng, Overall tự tính (CourseTargetService)
│   ├── ClassController.php             [SỬA] M1 (1) 2.1.4 bỏ ô chọn trạng thái, sửa/xóa khi chưa mở lớp
│   └── MemberController.php            [MỚI] M1 (1) 2.1.5 thêm (ClassMemberService), cảnh báo mềm, xóa khi chưa có dữ liệu
├── TA/
│   ├── LeaveRequestController.php      [SỬA] M2 (2) 2.1.7 duyệt đơn (chỉ lớp mình)
│   ├── AttendanceController.php        [SỬA] M2 (2) 2.1.8 chỉ học viên Đang học / Tiếp tục học
│   ├── ReservationController.php       [MỚI] M2 (2) 2.1.16 bảo lưu, hủy, test lại
│   ├── ExamScoreController.php         [MỚI] M2 (2) 2.1.17 nhập điểm giữa/cuối khóa
│   ├── SummaryController.php           [MỚI] M4 (4) 2.1.15 tổng kết, phê duyệt (thay summary/approveSummary)
│   └── TAClassController.php           [SỬA] chỉ giữ index (danh sách lớp)
├── Teacher/
│   ├── ClassController, ClassWorkspaceController, ClassroomController   [CÓ] M3 (3) không gian lớp giáo viên
│   ├── MaterialController.php          [SỬA] M3 (3) 2.1.9 lưu đĩa local
│   ├── ExamController.php              [SỬA] M3 (3) 2.1.10 ngân hàng đề, import có đoạn văn (QuestionImportService)
│   ├── ExamExportController.php        [MỚI] M3 (3) 2.1.10 Tải đề PDF
│   ├── AssignmentController.php        [SỬA] M3 (3) 2.1.11 giao bài, loại bài tập lưu ở lượt giao
│   ├── ExtensionController.php         [MỚI] M3 (3) 2.1.18 duyệt / từ chối gia hạn
│   ├── SubmissionController.php        [SỬA] M4 (4) 2.1.13, 2.1.14 chấm bài, phản hồi (bỏ đoạn ghi điểm giữa/cuối tự động)
│   └── ClassroomSummaryController.php  [SỬA] M4 (4) tổng kết phía giáo viên (chỉ xem)
└── Student/
    ├── ClassController.php             [SỬA] khung (3) chỉ giữ dashboard + show
    ├── LeaveRequestController.php      [SỬA] M2 (2) 2.1.6 thông báo theo trạng thái lớp, minh chứng 2MB
    ├── MaterialController.php          [MỚI] M3 (3) 2.1.9 tải tài liệu
    ├── ExtensionController.php         [MỚI] M3 (3) 2.1.18 xin gia hạn
    ├── AssignmentController.php        [MỚI] M4 (4) 2.1.12 làm bài
    ├── SubmissionController.php        [MỚI] M4 (4) nộp bài, xem bài đã nộp
    ├── FeedbackController.php          [MỚI] M4 (4) 2.1.14 phản hồi
    └── SummaryController.php           [MỚI] M4 (4) 2.1.15 tổng kết, dashboard cá nhân
```

## Model và Service (tầng M)
```
app/Models/
├── User, CourseClass, Course, Assignment, Question, AssignmentDistribution, LearningResult   [SỬA] khung (3): withPivot, quan hệ, fillable
├── Passage.php                         [MỚI] M3 (3) đoạn văn
├── AssignmentExtension.php             [MỚI] M3 (3) gia hạn nộp bài
└── SubmissionStatus.php                [MỚI] M4 (4) Đủ / Thiếu bài
app/Enums/ClassMemberStatus.php         [MỚI] khung (3) 6 trạng thái và các quy tắc
app/Services/
├── AccountImportService, ClassMemberImportService   [CÓ]  M1 (1)
├── AccountLockService.php              [MỚI] M1 (1) ràng buộc khóa, điều kiện xóa
├── ClassMemberService.php              [MỚI] M1 (1) thêm thành viên, cảnh báo mềm, xóa khỏi lớp
├── CourseTargetService.php             [MỚI] M1 (1) mục tiêu Overall tự tính
├── ReservationService.php              [MỚI] M2 (2) bảo lưu, hủy, test lại, tự hủy quá hạn
├── LearningResultService.php           [MỚI] M2 (2) điểm giữa/cuối khóa
├── QuestionImportService.php           [MỚI] M3 (3) đọc đề có đoạn văn, kiểm tra 4 phương án
├── ExamPdfService.php                  [MỚI] M3 (3) Tải đề PDF
├── DeadlineService.php                 [MỚI] M3 (3) hạn nộp của học viên, hạn muộn nhất, thời gian bảo lưu
├── ExtensionService.php                [MỚI] M3 (3) xin / duyệt / từ chối gia hạn
├── IeltsScoreService.php               [CÓ]  M4 (4) làm tròn IELTS, Overall bỏ qua kỹ năng trống
├── NotificationService.php             [CÓ]  M4 (4), các module cùng gọi
├── AssignmentStatusService.php         [MỚI] M4 (4) tự nộp trắng, Đủ/Thiếu, đếm thiếu bài
├── OutputEvaluationService.php         [MỚI] M4 (4) xét đầu ra từng học viên
└── SummaryApprovalService.php          [MỚI] M4 (4) điều kiện và thao tác phê duyệt
app/Http/Requests/
├── TA/RetestScoreRequest.php, TA/ExamScoreRequest.php      [MỚI] M2 (2)
├── Student/ExtensionRequest.php, Teacher/ExtensionDecisionRequest.php   [MỚI] M3 (3)
app/Http/Middleware/
├── CheckRole.php                       [MỚI] khung (3) thay file cũ
├── EnsureClassAccess.php               [MỚI] khung (3) dựng, M4 (4) sở hữu
└── EnsureAssignedToClass.php           [MỚI] khung (3)
app/Policies/MaterialPolicy.php         [MỚI] M3 (3)
app/Console/Commands/
├── SendDueNotifications.php            [CÓ]  M4 (4)
├── CancelExpiredReservations.php       [MỚI] M2 (2) hằng ngày
└── ProcessOverdueSubmissions.php       [MỚI] M4 (4) mỗi 15 phút
config/lms.php                          [MỚI] khung (3) ngưỡng nghiệp vụ
database/migrations/2026_06_20_00000{1..7}_*.php   [MỚI] khung (3), xem 05_GHI_CHU_TONG_HOP mục 4
```

## View (tầng V): Blade, không truy vấn
```
resources/views/
├── auth/, profile/, admin/*                         M1 (1)
├── student/leave_requests/*, ta/classes/{attendance, leave_requests}   M2 (2)
├── ta/classes/reservations, retest, exam_scores     [MỚI] M2 (2)
├── teacher/{materials, exams, assignments}          M3 (3)
├── teacher/extensions/index, teacher/exams/pdf      [MỚI] M3 (3)
├── student/extensions/create                        [MỚI] M3 (3)
├── student/classes/* (làm bài, kết quả, tổng kết), teacher/submissions/*   M4 (4)
└── ta/classes/summary                               [MỚI] M4 (4)
```
