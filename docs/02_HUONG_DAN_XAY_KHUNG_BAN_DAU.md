# Khung code là gì và cách xây khung ban đầu (Người 3 làm)

## 1. Ý nghĩa của khung
Khung code là **nền chung dựng trước khi chia việc**, để 4 người code theo cùng một chuẩn:
- **Không xung đột:** mỗi người có file/thư mục riêng ngay từ đầu.
- **Không phải chờ nhau:** phần dùng chung (trạng thái, phân quyền, hạn nộp, CSDL) có sẵn.
- **Cùng chuẩn MVC:** Controller điều phối, Service giữ nghiệp vụ, View chỉ hiển thị.

Khung **không** chứa nghiệp vụ chi tiết của từng quy trình; phần đó từng người viết.

## 2. Các bước (khoảng 2 ngày)

**Bước 0. Môi trường:** PHP 8.3 (`gd`, `mbstring`, `pdo_mysql`, `fileinfo`), Composer, Node.js, MySQL, Git. Sao chép `.env.example` thành `.env`.

**Bước 1. Git:** `git init`, kiểm tra `.gitignore` loại `vendor/`, `node_modules/`, `.env`. Tạo nhánh `main` và `develop`, bảo vệ `main`.

**Bước 2. Cho dự án chạy:**
```
composer install
composer require barryvdh/laravel-dompdf      # cho nút "Tải đề"
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

**Bước 3. Áp khung:** chép các file vào đúng đường dẫn, làm lần lượt `patches/HUONG_DAN_TICH_HOP.md`, chạy:
```
php artisan migrate
php artisan route:list
php artisan reservations:cancel-expired
php artisan submissions:process-overdue
```

**Bước 4. Trả nợ kiến trúc trước khi chia việc** (quan trọng nhất)
- Chuyển 2 closure `/dashboard`, `/captcha-image` sang `DashboardController`, `CaptchaController`.
- Tách `Student\ClassController` (506 dòng) sang `AssignmentController`, `SubmissionController`, `FeedbackController`, `MaterialController`, `SummaryController`. Chỉ di chuyển hàm, không đổi logic.
- Tách phần thành viên khỏi `Admin\ClassController` sang `MemberController`.
- Chuyển `TAClassController::summary/approveSummary` sang `TA\SummaryController`.
- Bỏ truy vấn trong view (`teacher/submissions/index`, `layouts/sidebar`).
- Đổi nơi lưu file sang đĩa `local`.

**Bước 5. Quy ước (`CONVENTIONS.md`, 1 trang)**
- Controller: đọc request, gọi Service/Model, trả View/redirect; không SQL, không HTML.
- View: không `Model::where()`, chỉ `@foreach`, `@if`, `{{ }}`.
- Dữ liệu vào: Form Request; mọi form POST có `@csrf`.
- Ngưỡng nghiệp vụ lấy từ `config('lms.*')`, không viết cứng.
- Đếm thiếu bài luôn gọi `AssignmentStatusService::missingCount`; hạn nộp luôn gọi `DeadlineService::forStudent`.
- Git: nhánh `feature/m<số>-<tên>`, Pull Request vào `develop`, Người 3 review.

**Bước 6. Dữ liệu mẫu:** 1 Admin, 2 giáo viên, 1 trợ lý, khoảng 10 học viên; 1 khóa học có mục tiêu kỹ năng; 1 lớp Đang diễn ra; vài học viên Đang học, 1 học viên Bảo lưu; 1 đề có đoạn văn Reading 4 câu trắc nghiệm; 1 lượt giao bài.

**Bước 7. Chốt khung:** `php artisan test` chạy qua, viết `README.md`, gắn tag `v0.1-khung`, tạo Issue cho 18 quy trình theo `01_PHAN_CONG_4_NGUOI_THEO_MODULE.md`.

## 3. Tiêu chí "khung đã xong"
- Dự án chạy được trên máy cả 4 người, đăng nhập được 4 vai trò.
- 7 migration chạy không lỗi; `route:list` không lỗi.
- Bảo lưu một học viên học 2 lớp: học viên vẫn đăng nhập, không vào được lớp bảo lưu, vào được lớp còn lại.
- Không còn closure trong routes, không còn truy vấn trong view, file upload không nằm ở đĩa `public`.

## 4. Lỗi hay gặp
- Quên `withPivot('status', 'reserved_at', 'resumed_at', ...)` nên view không đọc được trạng thái.
- Quên gắn `class.access` cho route học viên, hoặc `class.assigned` cho route Trợ lý/Giáo viên.
- Dùng `close_time` trực tiếp thay vì `DeadlineService::forStudent` nên học viên được gia hạn vẫn bị tính thiếu bài.
- Nhầm khóa tài khoản (`users.status`, 2.1.2) với khóa theo lớp (`class_user.status`, bảo lưu/hủy).
