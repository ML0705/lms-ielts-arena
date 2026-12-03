# Ghi chú tổng hợp (bản mới nhất)

Tập hợp mọi quyết định đã chốt. **Khi mâu thuẫn với file khác hoặc tài liệu Word, lấy file này.**

## 1. Đề tài, công nghệ, kiến trúc
- LMS cho trung tâm IELTS Arena, 4 vai trò: Admin, Trợ lý lớp học, Giáo viên, Học viên.
- Laravel + PHP, kiến trúc MVC 3 thành phần tách biệt:
  - Controller: đọc request, gọi Model/Service, chọn View. **Không viết SQL, không in HTML.**
  - Model: Eloquent + Service cho nghiệp vụ dùng chung.
  - View (Blade): chỉ hiển thị, **không truy vấn, không nghiệp vụ.**
- Tài liệu Word dùng tên bảng tiếng Việt và cú pháp SQL Server; code dùng tên tiếng Anh: `NguoiDung_LopHoc` = `class_user`, `KetQuaHocTap` = `learning_results`, `LopHoc` = `course_classes`, `KhoaHoc` = `courses`, `DoanVan` = `passages`, `GiaHanNopBai` = `assignment_extensions`, `TinhTrangNopBai` = `submission_statuses`.

## 2. Yêu cầu môn PHP và chỗ thực hiện
| Yêu cầu | Làm ở |
| --- | --- |
| Upload file nhiều định dạng (mỗi lần 1 file) | Tài liệu lớp (M3), minh chứng đơn nghỉ (M2), minh chứng gia hạn (M3), audio Speaking (M4), import Excel (M1, M3) |
| Session, cookie | Đăng nhập (Breeze), cookie ghi nhớ (M1) |
| Captcha | Từ lần đăng nhập sai thứ 2 (M1) |
| Chặn xem file trực tiếp, redirect, htaccess | `FileController` + `MaterialPolicy`, file trên đĩa `local`, `public/.htaccess`, `Route::redirect` |
| RewriteURL | Route dạng `/student/classes/5` |
| CSRF | `@csrf` mọi form |
| MVC | Toàn dự án |

## 3. Quy tắc nghiệp vụ đã chốt

### 3.1 Trạng thái học viên trong lớp (`class_user.status`)
- 6 trạng thái: Đang học, Bảo lưu, Hủy, Tiếp tục học, Hoàn thành, Không hoàn thành. Giáo viên, trợ lý, admin: NULL.
- Học viên mới thêm vào lớp: Đang học.
- Đang học → Bảo lưu: Trợ lý bấm. **Mỗi học viên chỉ bảo lưu 1 lần trong một lớp** (Tiếp tục học không được bảo lưu lại). Lưu **Ngày bảo lưu**.
- Bảo lưu → Tiếp tục học: test lại `Re_Overall ≥ mục tiêu Overall − 0.5`. Lưu **Ngày tiếp tục học**.
- Hủy có 3 trường hợp: test lại không đạt; bảo lưu quá ngày kết thúc lớp (tự động hằng ngày); Trợ lý bấm Hủy thủ công (từ Đang học, Tiếp tục học, Bảo lưu).
- Hoàn thành / Không hoàn thành: chỉ khi Trợ lý phê duyệt tổng kết (Đạt / Không đạt).
- Bảo lưu và Hủy chỉ khóa quyền vào lớp đó, không khóa tài khoản.
- Học viên Hủy không được thêm lại vào chính lớp đó; muốn học thì Admin xếp lớp khác.
- **Buổi học và bài tập trong thời gian bảo lưu không tính vắng, thiếu bài, cảnh báo, nhãn đầu ra.**

### 3.2 Test lại và điểm
- Overall luôn do hệ thống tính (không có ô nhập Overall). Kỹ năng để trống được bỏ qua, phải nhập ít nhất 1 kỹ năng.
- Làm tròn IELTS: phần lẻ < .25 xuống; .25 đến < .75 thành .5; ≥ .75 lên số nguyên. Mốc .25 và .75 làm tròn lên.
- Mục tiêu Overall của khóa học **tự tính** từ mục tiêu các kỹ năng (cùng quy tắc). Admin chỉ nhập mục tiêu kỹ năng.

### 3.3 Điểm giữa khóa / cuối khóa (2.1.17)
- Thi giữa kỳ, cuối khóa **ngoài hệ thống**. Giáo viên dùng "Tải đề" (PDF Đề + Đáp án, Speaking chỉ in câu hỏi) để in.
- **Chỉ Trợ lý nhập điểm**, không có ghi điểm tự động. 2 tab Giữa khóa / Cuối khóa. Lần lưu sau ghi đè lần trước.
- Ô nhập khóa với học viên Bảo lưu, Hủy hoặc kết quả đã phê duyệt.

### 3.4 Ngân hàng đề và giao bài
- Ngân hàng đề dùng chung, đề **không mang loại**. Mọi đề có nút "Giao bài" và "Tải đề". Tải đề không tính là đã giao.
- Một **đoạn văn** (bài đọc, audio, đề chung) có nhiều câu hỏi. Câu trắc nghiệm có đủ 4 phương án A–D và đúng 1 đáp án đúng. Câu Đúng/Sai dùng A = Đúng, B = Sai.
- Loại bài tập chọn **lúc giao bài**: chỉ còn Bài tập về nhà / Bài tập trên lớp.

### 3.5 Đủ / Thiếu bài
- Tính cả bài về nhà và bài trên lớp. Thiếu = chưa nộp hoặc điểm = 0. Chỉ xét khi đã qua **hạn của học viên**.
- Bỏ qua bài đang có yêu cầu gia hạn chờ duyệt và bài có hạn trong thời gian bảo lưu.
- Mọi chỗ đếm dùng `AssignmentStatusService::missingCount`.

### 3.6 Gia hạn nộp bài (2.1.18)
- Học viên xin **trước khi hết hạn**, còn lượt làm, không có yêu cầu đang chờ. Minh chứng pdf, jpg, jpeg, png ≤ 2MB.
- Giáo viên đã giao bài duyệt (chốt hạn mới, không sau ngày kết thúc lớp) hoặc từ chối kèm lý do. Hạn mới chỉ áp dụng cho học viên đó; số lần làm giữ nguyên.
- Hạn của học viên = hạn được duyệt mới nhất, nếu không có thì là hạn chung (không lưu cột riêng).
- Đang chờ duyệt: tạm hoãn tự nộp trắng và xét Đủ/Thiếu. Từ chối khi hạn cũ đã qua: xử lý ngay.
- Xem chi tiết bài và đáp án chỉ khi hạn muộn nhất của lượt giao bài đã qua và không còn yêu cầu chờ duyệt.

### 3.7 Tổng kết (2.1.15)
- Chỉ xét học viên khác Bảo lưu và Hủy. Hai tiêu chí độc lập: nhãn đảm bảo (nghỉ ≥ 5 hoặc thiếu ≥ 9 là "Không được đảm bảo") và Đạt/Không đạt (chỉ theo điểm cuối khóa).
- Nút Phê duyệt bật khi: đã điểm danh mọi buổi, không còn bài chờ chấm, **không còn yêu cầu gia hạn chờ duyệt và mọi hạn riêng đã qua**, đủ điểm giữa và cuối khóa (**học viên Tiếp tục học chỉ cần điểm cuối khóa**; điểm giữa khóa hiển thị "—").
- Phê duyệt: Đạt → Hoàn thành, Không đạt → Không hoàn thành, lớp → Đã kết thúc, khóa chỉnh sửa, gửi thông báo.

### 3.8 Lớp học
- **2 trạng thái:** Đang diễn ra, Đã kết thúc. Lớp chỉ kết thúc khi Trợ lý phê duyệt tổng kết. **Không có chức năng đóng lớp** (tài liệu gốc không có).
- Sửa/Xóa lớp chỉ khi: chưa có học viên, chưa phát sinh bài tập, điểm danh, điểm số, **chưa đến thời gian mở lớp**. Admin không chọn trạng thái lớp trong form.

### 3.9 Tài khoản (2.1.1, 2.1.2)
- Captcha từ lần sai thứ 2.
- Khóa: nút Khóa không hiện với tài khoản Admin. Học viên chặn khi còn lớp Đang học, Bảo lưu, Tiếp tục học; giáo viên, trợ lý chặn khi còn lớp chưa Đã kết thúc. Thông báo liệt kê tên lớp. Mở khóa không kiểm tra.
- Xóa: không dùng ràng buộc của khóa. Chỉ khi không phải Admin; học viên chưa từng được xếp lớp và chưa làm bài; giáo viên, trợ lý chưa từng được phân công. **Bỏ điều kiện "khóa quá thời gian lưu trữ"** (không thêm cột Ngày khóa).
- Sau khi khóa: Admin, Giáo viên, Trợ lý không đăng nhập được. Học viên vẫn đăng nhập (có thông báo), chỉ xem lớp đã kết thúc.

### 3.10 Thành viên lớp (2.1.5)
- Cảnh báo mềm theo Word: ≥ 30 học viên, ≥ 3 giáo viên, ≥ 5 trợ lý, giáo viên/trợ lý phụ trách ≥ 4 lớp cùng thời gian.
- Admin "Xóa khỏi lớp" chỉ với thành viên **chưa phát sinh dữ liệu** (chưa điểm danh, chưa nộp bài, chưa có đơn nghỉ). Học viên đã học thì Trợ lý dùng "Hủy".

### 3.11 Đơn xin nghỉ (2.1.6)
- Dropdown hiện tất cả lớp. Chọn lớp Bảo lưu, Hủy, đã kết thúc, hoặc tài khoản bị khóa thì hiện thông báo riêng, không cho lưu.
- Minh chứng pdf, jpg, jpeg, png, ≤ 2MB, mỗi đơn 1 file.

### 3.12 Trợ lý
- Chỉ thao tác trên lớp mình phụ trách (middleware `class.assigned`).

## 4. Thay đổi CSDL (7 migration trong khung)
| Migration | Nội dung |
| --- | --- |
| 000001 | `class_user`: `status`, `reserved_at`, `resumed_at`, `re_l`, `re_r`, `re_w`, `re_s`, `re_overall` |
| 000002 | `learning_results`: `gk_*`, `ck_*`, `total_absent`, `total_missing`, `guarantee_status`, `outcome`, `approver_id` |
| 000003 | `courses`: `target_listening/reading/writing/speaking`; `output_overall` đổi sang số, tự tính |
| 000004 | Bảng `passages` (đoạn văn); `questions.passage_id`; unique `(question_id, option_letter)` |
| 000005 | `assignment_type_id` chuyển từ `assignments` sang `assignment_distributions`; loại chỉ còn 2; `open_time`, `close_time` bắt buộc |
| 000006 | Bảng `assignment_extensions` (gia hạn nộp bài) |
| 000007 | `submissions.submit_method`, `submission_time` nullable; bảng `submission_statuses` (Đủ/Thiếu bài) |

## 5. Việc còn mở
- Tài liệu lớp học có giữ `zip, rar` như code không (đang giữ trong `config/lms.php`).
- Bản CSDL trong Project (`thiet-ke-csdl-da-chinh-sua`) còn ghi lớp 3 trạng thái (có "Sắp diễn ra"), cột `NgayKhoa` và minh chứng 5MB có docx. Khung theo quyết định ở file này (2 trạng thái, không có Ngày khóa, 2MB không docx); cần sửa lại tài liệu CSDL cho khớp.
