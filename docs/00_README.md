# Khung code LMS IELTS Arena (bản cập nhật)

Khung này **không phải dự án hoàn chỉnh**. Nó là nền chung (CSDL, phần lõi, file khung, hướng dẫn) để Người 3 (trưởng nhóm) dựng trước khi chia việc cho 4 người theo 4 module.
Chép các thư mục `app/`, `config/`, `database/`, `resources/` vào đúng đường dẫn của dự án, rồi làm theo `patches/HUONG_DAN_TICH_HOP.md`.

| File | Nội dung |
| --- | --- |
| `05_GHI_CHU_TONG_HOP.md` | **Đọc đầu tiên.** Mọi quyết định nghiệp vụ và CSDL bản mới nhất |
| `01_PHAN_CONG_4_NGUOI_THEO_MODULE.md` | 4 module, 18 quy trình, điểm độ khó, file của từng người, chỗ nối giữa các module |
| `06_LUU_Y_QUY_TRINH.md` | Vòng đời trạng thái học viên, lưu ý theo từng quy trình, câu hỏi bảo vệ |
| `00_CAY_CAU_TRUC_TOAN_DU_AN.md` | Cây thư mục toàn dự án, gắn module và người phụ trách |
| `02_HUONG_DAN_XAY_KHUNG_BAN_DAU.md` | Các bước Người 3 dựng khung |
| `03_HUONG_DAN_TRIEN_KHAI.md` | Cách làm một nghiệp vụ, ví dụ gia hạn nộp bài, lịch 4 tuần, triển khai |
| `04_VIEC_CON_LAI_CHO_TAI_LIEU_WORD.md` | Việc còn phải sửa trong tài liệu Word |
| `patches/HUONG_DAN_TICH_HOP.md` | Từng bước sửa file có sẵn (Model, route, middleware, controller cũ) |

Thứ tự đọc gợi ý: 05, 01, 06, 00_CAY, 02, patches, 03, 04.

**Lưu ý:** môi trường soạn khung không có dự án Laravel đầy đủ, nên mới kiểm tra cú pháp từng file (`php -l`). Người 3 cần chạy `php artisan migrate`, `php artisan route:list` và thử các luồng chính trước khi gắn tag `v0.1-khung`.
