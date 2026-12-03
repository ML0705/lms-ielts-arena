# Lưu ý theo từng quy trình (dùng khi code, sửa Word và bảo vệ)

Chi tiết quyết định xem `05_GHI_CHU_TONG_HOP.md`. File này tóm tắt theo quy trình và module.

## 1. Vòng đời trạng thái học viên trong lớp (`class_user.status`)
| Từ | Đến | Ai / khi nào | Quy trình |
| --- | --- | --- | --- |
| (chưa có) | Đang học | Admin thêm học viên vào lớp | 2.1.5 |
| Đang học | Bảo lưu | Trợ lý bấm "Bảo lưu" (mỗi lớp 1 lần) | 2.1.16 |
| Bảo lưu | Tiếp tục học | Test lại đạt: `Re_Overall ≥ mục tiêu − 0.5` | 2.1.16 |
| Bảo lưu | Hủy | Test lại không đạt | 2.1.16 |
| Bảo lưu | Hủy | Quá ngày kết thúc lớp mà chưa quay lại (hằng ngày) | 2.1.16 |
| Đang học, Tiếp tục học, Bảo lưu | Hủy | Trợ lý bấm "Hủy" | 2.1.16 |
| Đang học, Tiếp tục học | Hoàn thành / Không hoàn thành | Trợ lý phê duyệt tổng kết (Đạt / Không đạt) | 2.1.15 |

Không có chuyển trạng thái nào từ Hủy, Hoàn thành, Không hoàn thành.

## 2. Theo module

**M1 (Người 1): 2.1.1 đến 2.1.5**
- 2.1.1: captcha từ lần sai thứ 2; Admin/GV/TA bị khóa không đăng nhập; học viên bị khóa đăng nhập được kèm thông báo.
- 2.1.2: nút Khóa không hiện với Admin; ràng buộc khóa theo vai trò; xóa chỉ khi chưa phát sinh dữ liệu (không có điều kiện thời gian lưu trữ).
- 2.1.3: mục tiêu kỹ năng (ít nhất 1); Overall tự tính.
- 2.1.4: lớp 2 trạng thái; sửa/xóa khi chưa đến thời gian mở lớp và chưa có dữ liệu; sửa lỗi đánh số HĐ5, HĐ11, HĐ12 trong Word.
- 2.1.5: học viên mới = Đang học; cảnh báo mềm ≥ 30 / 3 / 5 / 4; xóa khỏi lớp chỉ khi chưa có dữ liệu.

**M2 (Người 2): 2.1.6, 2.1.7, 2.1.8, 2.1.16, 2.1.17**
- 2.1.6: dropdown hiện mọi lớp, thông báo riêng cho Bảo lưu / Hủy / đã kết thúc / tài khoản khóa; minh chứng 2MB pdf, jpg, jpeg, png.
- 2.1.8: chỉ điểm danh học viên Đang học, Tiếp tục học; cảnh báo mức 1 khi 3-4 buổi, mức 2 khi > 4.
- 2.1.16: bảo lưu 1 lần, lưu ngày bảo lưu / ngày tiếp tục học; test lại không có ô Overall; lớp đã kết thúc ẩn mọi nút.
- 2.1.17: chỉ Trợ lý nhập; 2 tab; kỹ năng trống bỏ qua; ghi đè.

**M3 (Người 3): 2.1.9, 2.1.10, 2.1.11, 2.1.18**
- 2.1.9: file lưu đĩa local, tải qua `FileController` + `MaterialPolicy`.
- 2.1.10: Excel có đoạn văn + câu hỏi; trắc nghiệm đủ 4 phương án, đúng 1 đáp án; nút "Tải đề" PDF; ngân hàng đề dùng chung.
- 2.1.11: loại bài tập chọn lúc giao (về nhà / trên lớp); thời gian đóng là hạn chung.
- 2.1.18: xin trước hạn; duyệt chốt hạn riêng; từ chối khi hạn cũ đã qua thì xử lý ngay.

**M4 (Người 4): 2.1.12 đến 2.1.15**
- 2.1.12: dùng hạn của học viên; đồng hồ không vượt hạn; hết giờ hoặc thoát màn hình tự nộp; quá hạn chưa làm nộp trắng 0 điểm (tạm hoãn khi đang chờ gia hạn).
- 2.1.13: xét Đủ/Thiếu theo hạn từng học viên; bỏ bài trong thời gian bảo lưu; cảnh báo 7-8 / > 8.
- 2.1.14: chỉ xem chi tiết và đáp án khi hạn muộn nhất đã qua và không còn yêu cầu chờ duyệt.
- 2.1.15: điều kiện phê duyệt có thêm gia hạn; Tiếp tục học chỉ cần điểm cuối khóa; phê duyệt chốt trạng thái và kết thúc lớp.

## 3. Câu hỏi thầy có thể hỏi và gợi ý trả lời
- *Trợ lý lớp này có xem được lớp khác không?* Không: middleware `class.assigned` kiểm tra bản ghi Người dùng_Lớp học của Trợ lý với lớp đó.
- *Học viên bảo lưu gõ URL vào lớp được không?* Không: `EnsureClassAccess` kiểm tra `class_user.status` trên mọi route có `{class}`.
- *Vì sao bảo lưu không khóa tài khoản?* Học viên có thể học nhiều lớp; bảo lưu chỉ một lớp nên chỉ chặn quyền vào lớp đó.
- *Bảo lưu rồi quay lại thì các bài trong thời gian nghỉ tính sao?* Không tính thiếu bài: hệ thống lưu ngày bảo lưu và ngày tiếp tục học, bài có hạn trong khoảng đó được bỏ qua.
- *Gia hạn cho một học viên có lộ đáp án cho học viên đó không?* Không: đáp án chỉ mở khi hạn muộn nhất của lượt giao bài (tính cả gia hạn) đã qua.
- *Vì sao không lưu cột "hạn nộp riêng"?* Tính từ bảng gia hạn khi cần để tránh dữ liệu lệch nhau; bảng gia hạn còn giữ lý do, minh chứng, người duyệt.
- *Vì sao một bài đọc có nhiều câu hỏi lại tách bảng Đoạn văn?* Tránh lặp nội dung bài đọc ở từng câu, và để hiển thị bài đọc cùng nhóm câu hỏi của nó.
- *Controller có viết SQL không?* Không: Controller gọi Service/Model; View chỉ hiển thị.
- *File có bị tải trái phép không?* Lưu ở đĩa `local` ngoài vùng web, tải qua `FileController` có kiểm tra quyền.
- *CSRF làm thế nào?* `@csrf` trong mọi form và middleware CSRF của Laravel (lỗi 419 khi thiếu token).
