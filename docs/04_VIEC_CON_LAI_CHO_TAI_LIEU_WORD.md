# Việc còn lại cho tài liệu Word

Đã có bản cập nhật riêng: **2.5 Thiết kế giao diện** và **Thiết kế giả mã** (2 file Word đi kèm). Dưới đây là phần còn phải sửa trong tài liệu chính.

## A. Bảng quy trình (Chương 2)
| Quy trình | Việc cần sửa |
| --- | --- |
| 2.1.1 | Admin/GV/TA bị khóa không đăng nhập; học viên bị khóa đăng nhập được kèm thông báo, chỉ xem lớp đã kết thúc |
| 2.1.2 | Ràng buộc khóa theo vai trò (HĐ18); bỏ điều kiện xóa "khóa quá thời gian lưu trữ" (HĐ4) |
| 2.1.3 | Mục tiêu Overall tự tính, không nhập tay |
| 2.1.4 | Sửa số HĐ: HĐ5 TH2 → HĐ17, TH3 → HĐ25; HĐ11 TH1 → HĐ12; HĐ12 "chuyển đến HĐ14". Điều kiện 4 của Sửa/Xóa: "Chưa đến thời gian mở lớp học". Không có chức năng đóng lớp |
| 2.1.5 | HĐ6, HĐ7, HĐ9, HĐ21, HĐ22, HĐ23, HĐ28 theo bản đã soạn: xóa khỏi lớp chỉ khi chưa có dữ liệu, cảnh báo mềm ≥ 30/3/5/4, học viên mới Đang học |
| 2.1.6 | Thông báo riêng khi chọn lớp Bảo lưu/Hủy/đã kết thúc hoặc tài khoản khóa; minh chứng pdf, jpg, jpeg, png ≤ 2MB |
| 2.1.8 | Chỉ điểm danh học viên Đang học, Tiếp tục học |
| 2.1.10 | File Excel mẫu có phần Đoạn văn; câu trắc nghiệm đủ 4 phương án; nút "Tải đề" |
| 2.1.11 | Loại bài tập chỉ còn Bài tập về nhà / Bài tập trên lớp |
| 2.1.12 | "Thời gian đóng" → "hạn nộp của học viên" (HĐ4, HĐ6); đồng hồ không vượt hạn (HĐ8); nút "Xin gia hạn" |
| 2.1.13 | HĐ15 xét theo hạn từng học viên, chờ duyệt gia hạn thì chưa xét |
| 2.1.14 | HĐ4, HĐ6: chỉ xem chi tiết khi hạn muộn nhất đã qua |
| 2.1.15 | HĐ6 thêm điều kiện gia hạn; HĐ7, HĐ9, HĐ14 theo bản đã soạn |
| 2.1.16, 2.1.17 | Thay bằng bản đã thống nhất (2.1.16 có 22 HĐ; 2.1.17 có 10 HĐ, không ghi điểm tự động) |
| 2.1.18 (mới) | Thêm quy trình xin và duyệt gia hạn nộp bài (18 HĐ) |

## B. CSDL (mục 2.6)
- Thực thể/bảng mới: **Đoạn văn**, **Gia hạn nộp bài**; sửa Câu hỏi, Phương án lựa chọn, Bài làm trắc nghiệm, Giao bài tập, Thông báo; đánh lại số bảng (F9).
- Người dùng_Lớp học: Trạng thái (6, NULL với GV/TA), Ngày bảo lưu, Ngày tiếp tục học, Re_*.
- Lớp học: 2 trạng thái (Đang diễn ra / Đã kết thúc). Bản trong Project còn "Sắp diễn ra" và cột Ngày khóa ở Tài khoản: cần bỏ cho khớp.
- Khóa học: Mục tiêu Overall tự tính.

## C. Phần khác
- Biểu đồ hoạt động, kịch bản ca sử dụng, biểu đồ tuần tự, testcase cho 2.1.16, 2.1.17, 2.1.18.
- Use case: thêm "Xin gia hạn nộp bài" (Học viên), "Duyệt gia hạn nộp bài", "Tải đề" (Giáo viên).
- 2.3.1 Tác nhân và 2.3.2 Yêu cầu chức năng: bổ sung gia hạn, tải đề, bảo lưu.
- Mục mô-đun hệ thống: dùng bảng 4 module trong `01_PHAN_CONG_4_NGUOI_THEO_MODULE.md`.
- Cập nhật mục lục, số hình, số bảng.
