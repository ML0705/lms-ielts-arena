# Hướng dẫn tích hợp khung vào dự án (Người 3 làm theo thứ tự)

Chép `app/`, `config/`, `database/`, `resources/` của khung vào dự án LMS rồi làm các bước dưới đây.

## 1. Thư viện và migration
```
composer require barryvdh/laravel-dompdf
php artisan migrate
```
7 migration (chi tiết ở `05_GHI_CHU_TONG_HOP.md` mục 4). Lưu ý:
- 000003 đổi `courses.output_overall` từ TEXT sang số; giá trị cũ không phải số thành NULL, Admin nhập lại mục tiêu kỹ năng.
- 000005 **xóa cột `assignments.assignment_type_id`** (loại bài chuyển sang lượt giao). Sửa code đang dùng cột này ở bước 5.
- 000004 tạo đoạn văn "Chung" cho câu hỏi cũ, nên đề cũ vẫn chạy.

## 2. Model
| Model | Sửa |
| --- | --- |
| `User` | `courseClasses()`, `classes()`: `->withPivot('status', 'reserved_at', 'resumed_at', 're_l', 're_r', 're_w', 're_s', 're_overall')` |
| `CourseClass` | `users()`, `students()`: cùng `withPivot(...)`; cast `start_date`, `end_date` là `date` |
| `Course` | `$fillable` thêm `target_listening`, `target_reading`, `target_writing`, `target_speaking`; sau khi lưu gọi `CourseTargetService::syncOverall()` |
| `Assignment` | bỏ `assignment_type_id` khỏi `$fillable` và quan hệ `type()`; thêm `passages(): hasMany(Passage::class)->orderBy('order_number')` |
| `Question` | `$fillable` thêm `passage_id`; thêm `passage(): belongsTo(Passage::class)` |
| `AssignmentDistribution` | `$fillable` thêm `assignment_type_id`; thêm `type()`, `extensions(): hasMany(AssignmentExtension::class)`; cast `open_time`, `close_time` là `datetime` |
| `Submission` | `$fillable` thêm `submit_method` |
| `LearningResult` | `$fillable` thêm `gk_*`, `ck_*`, `total_absent`, `total_missing`, `guarantee_status`, `outcome`, `approver_id` |

## 3. Middleware, lệnh, lịch chạy (`bootstrap/app.php`, `routes/console.php`)
```php
->withCommands([
    \App\Console\Commands\SendDueNotifications::class,
    \App\Console\Commands\CancelExpiredReservations::class,
    \App\Console\Commands\ProcessOverdueSubmissions::class,
])
->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias([
        'role' => \App\Http\Middleware\CheckRole::class,           // THAY file cũ bằng file trong khung
        'class.access' => \App\Http\Middleware\EnsureClassAccess::class,
        'class.assigned' => \App\Http\Middleware\EnsureAssignedToClass::class,
    ]);
})
```
```php
// routes/console.php
Schedule::command('reservations:cancel-expired')->daily();
Schedule::command('submissions:process-overdue')->everyFifteenMinutes();
```
Đăng ký policy trong `AppServiceProvider::boot()`: `Gate::policy(Material::class, MaterialPolicy::class);`

## 4. Routes (`routes/web.php`)
```php
// ===== Trợ lý lớp học (prefix ta, name ta.) =====
Route::middleware(['auth', 'role:ta', 'class.assigned'])->prefix('ta/classes/{class}')->name('ta.classes.')->group(function () {
    // M2 - 2.1.16
    Route::get('reservations', [TA\ReservationController::class, 'index'])->name('reservations.index');
    Route::post('reservations/{user}/reserve', [TA\ReservationController::class, 'reserve'])->name('reservations.reserve');
    Route::post('reservations/{user}/cancel', [TA\ReservationController::class, 'cancel'])->name('reservations.cancel');
    Route::get('reservations/{user}/retest', [TA\ReservationController::class, 'retestForm'])->name('reservations.retest');
    Route::post('reservations/{user}/retest', [TA\ReservationController::class, 'retestStore'])->name('reservations.retest.store');
    // M2 - 2.1.17
    Route::get('exam-scores', [TA\ExamScoreController::class, 'index'])->name('exam-scores.index');
    Route::post('exam-scores/{user}', [TA\ExamScoreController::class, 'store'])->name('exam-scores.store');
    // M4 - 2.1.15 (thay TAClassController::summary, approveSummary)
    Route::get('summary', [TA\SummaryController::class, 'show'])->name('summary');
    Route::post('summary/approve', [TA\SummaryController::class, 'approve'])->name('summary.approve');
    // Gắn thêm vào nhóm này các route có sẵn: attendance, leave-requests
});

// ===== Giáo viên =====
Route::middleware(['auth', 'role:teacher'])->prefix('teacher')->name('teacher.')->group(function () {
    // M3 - Tải đề (ngân hàng đề dùng chung)
    Route::get('exams/{assignment}/download/{part}', [Teacher\ExamExportController::class, 'download'])->name('exams.download');
    // M3 - 2.1.18
    Route::middleware('class.assigned')->prefix('classes/{class}')->name('classes.')->group(function () {
        Route::get('extensions', [Teacher\ExtensionController::class, 'index'])->name('extensions.index');
        Route::post('extensions/{extension}/approve', [Teacher\ExtensionController::class, 'approve'])->name('extensions.approve');
        Route::post('extensions/{extension}/reject', [Teacher\ExtensionController::class, 'reject'])->name('extensions.reject');
    });
});

// ===== Học viên =====
Route::middleware(['auth', 'role:student'])->prefix('student/classes/{class}')->name('student.classes.')->group(function () {
    // Chỉ XEM: cả lớp đã kết thúc (Hoàn thành, Không hoàn thành); học viên bị khóa chỉ xem được loại lớp này
    Route::middleware('class.access:view')->group(function () {
        // show, chi tiết bài tập (name: assignments.show), xem bài đã nộp, tài liệu, tổng kết, xem phản hồi
    });
    // Phải Đang học / Tiếp tục học và tài khoản không bị khóa
    Route::middleware('class.access')->group(function () {
        // làm bài, nộp bài, gửi phản hồi
        Route::get('assignments/{distribution}/extension', [Student\ExtensionController::class, 'create'])->name('extensions.create');
        Route::post('assignments/{distribution}/extension', [Student\ExtensionController::class, 'store'])->name('extensions.store');
    });
});

// ===== Admin (M1) =====
Route::post('admin/classes/{class}/members', [Admin\MemberController::class, 'addSingle'])->name('admin.classes.members.add');
Route::delete('admin/classes/{class}/members/{user}', [Admin\MemberController::class, 'remove'])->name('admin.classes.members.remove');

// ===== Tải file có kiểm tra quyền =====
Route::middleware('auth')->group(function () {
    Route::get('files/materials/{material}', [FileController::class, 'material'])->name('files.material');
    Route::get('files/extensions/{extension}', [FileController::class, 'extensionEvidence'])->name('files.extension-evidence');
});

// Thay 2 closure
Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');
Route::get('/captcha-image', [CaptchaController::class, 'image']);
```
Tắt route đăng ký tự do của Breeze (tài khoản do Admin cấp).

## 5. Sửa code cũ theo nghiệp vụ mới

### M1 (Người 1)
- `LoginRequest::authenticate()`: sau `Auth::attempt` thành công, nếu tài khoản bị khóa và không phải học viên thì `Auth::logout()` và báo "Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên."; học viên bị khóa: `session()->flash('warning', 'Tài khoản của bạn đang bị khóa...')`.
- `Admin\AccountController::toggleStatus`: khi khóa, nếu `$user->isAdmin()` thì từ chối; gọi `AccountLockService::blockingClassNames()`, có lớp thì báo `blockedMessage()`. Mở khóa không kiểm tra. View: hiện nút Khóa theo `canShowLockButton()`.
- `Admin\AccountController::destroy`: chặn nếu `! AccountLockService::canDelete($user)`; view chỉ hiện nút Xóa khi `canDelete`.
- `Admin\CourseController`: form nhập 4 mục tiêu kỹ năng (ít nhất 1), Overall chỉ đọc; lưu xong gọi `CourseTargetService::syncOverall()`.
- `Admin\ClassController`: bỏ ô chọn trạng thái; lớp mới có `status = 'Đang diễn ra'`; Sửa/Xóa chỉ khi chưa có học viên, chưa có bài tập/điểm danh/điểm và `start_date > today()`.
- Mọi chỗ `$class->users()->attach(...)` (thêm lẻ, import Excel, seeder) đổi thành `ClassMemberService::addMember()`.

### M2 (Người 2)
- `Student\LeaveRequestController`: khi chọn lớp, đọc `class_user.status`; nếu không phải Đang học/Tiếp tục học hoặc tài khoản khóa thì báo `ClassMemberStatus::blockedMessage()` (hoặc "Tài khoản của bạn đang bị khóa"); minh chứng `mimes:` và `max:` lấy từ `config('lms.upload')`; lưu đĩa `local`.
- `TA\LeaveRequestController::update`: kiểm tra đơn thuộc lớp của Trợ lý (abort 403).
- `TA\AttendanceController`: chỉ lấy học viên có `status` Đang học / Tiếp tục học; ngưỡng cảnh báo từ `config('lms.attendance_*')`.
- Menu `layouts/taclassroom.blade.php`: thêm "Học viên của lớp" và "Điểm giữa khóa / cuối khóa".

### M3 (Người 3)
- `Teacher\ExamController` (tạo đề): đọc Excel thành `$passages`, `$questions`, gọi `QuestionImportService::validate()` để hiện xem trước, `save()` khi xác nhận. File Excel mẫu thêm sheet "Đoạn văn". **Lưu ý:** dự án đang gọi `ExcelImportService` nhưng file này chưa có trong `app/Services`; viết lại bằng PhpSpreadsheet.
- `Teacher\ExamController::index`: thêm nút "Tải đề" (2 liên kết `exams.download` với `de` và `dap-an`); bỏ chọn loại bài khi tạo đề.
- `Teacher\AssignmentController::assignStore`: lưu `assignment_type_id` (chỉ 1 hoặc 2) vào lượt giao; `open_time`, `close_time` bắt buộc.
- `Teacher\MaterialController`: lưu đĩa `local`, giới hạn từ `config('lms.upload')`; tải qua `files.material`.
- Menu không gian lớp của giáo viên: thêm "Yêu cầu gia hạn".

### M4 (Người 4)
- `Student\AssignmentController` (chi tiết, làm bài): dùng `DeadlineService::forStudent()` thay `close_time`; đồng hồ = `min(duration_minutes, hạn − bây giờ)`; hiển thị theo đoạn văn (`$assignment->passages`); nút "Xin gia hạn" khi `ExtensionService::canRequest()`.
- `Student\SubmissionController`: ghi `submit_method`; nút xem chi tiết bài khi `DeadlineService::canRevealAnswers()`.
- `Teacher\SubmissionController::postGrade`: **xóa đoạn dò chữ "giữa"/"cuối" để ghi điểm vào `learning_results`** (thi giữa/cuối khóa ngoài hệ thống, Trợ lý nhập ở 2.1.17).
- `teacher/submissions/index.blade.php`: bỏ `Feedback::where()` trong view, đưa vào controller.
- `TAClassController::summary/approveSummary`: xóa, dùng `TA\SummaryController`. Bỏ việc gửi cảnh báo mỗi lần mở trang tổng kết (cảnh báo gửi lúc điểm danh xong và lúc xét Đủ/Thiếu bài).
- `Teacher\ClassroomSummaryController`, `Student\SummaryController`: lấy số liệu từ `OutputEvaluationService::rows()`.
- Mọi chỗ đếm thiếu bài (`TAClassController`, `ClassroomSummaryController`, `ClassroomController`, `Student\ClassController::summary`, `SendDueNotifications`): thay bằng `AssignmentStatusService::missingCount()`.
- `NotificationService::notifyMissingAssignmentWarning` / `notifyAttendanceWarning`: lấy ngưỡng từ `config('lms.*')`, giữ cơ chế chống gửi trùng.
- `SummaryApprovalService::blockingReasons` kiểm tra `lesson_sessions.attendance_status = 'Đã điểm danh'`; nếu dự án dùng giá trị khác thì sửa cho khớp.

## 6. Giao diện học viên theo trạng thái lớp (khung, Người 3)
- Trang chủ học viên: Đang học/Tiếp tục học bình thường; Bảo lưu mờ, nhãn "Đang bảo lưu", không bấm được; Hủy ẩn; Hoàn thành/Không hoàn thành nhãn "Đã kết thúc", chỉ xem.
- Học viên bị khóa: chỉ hiện lớp đã kết thúc kèm biểu ngữ "Tài khoản của bạn đang bị khóa. Bạn chỉ xem được kết quả các lớp đã kết thúc".
- Layout: đếm thông báo chưa đọc đưa vào View Composer, không truy vấn trong `layouts/sidebar.blade.php`.

## 7. Lưu file ngoài vùng web
Mọi `store(..., 'public')` đổi sang đĩa `local`. File cũ trong `storage/app/public` chuyển sang `storage/app/private` và cập nhật đường dẫn trong CSDL.
