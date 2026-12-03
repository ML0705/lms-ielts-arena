<?php

namespace App\Enums;

// [KHUNG - Người 3 dựng; M2 (Người 2) và M4 (Người 4) dùng nhiều nhất]
// Trạng thái của HỌC VIÊN trong lớp (cột class_user.status). Giáo viên, trợ lý, admin: NULL.
enum ClassMemberStatus: string
{
    case DangHoc        = 'Đang học';
    case BaoLuu         = 'Bảo lưu';
    case Huy            = 'Hủy';
    case TiepTucHoc     = 'Tiếp tục học';
    case HoanThanh      = 'Hoàn thành';
    case KhongHoanThanh = 'Không hoàn thành';

    /** Được vào lớp, làm bài, nộp bài, được điểm danh, được nhập điểm */
    public function canAttend(): bool
    {
        return in_array($this, [self::DangHoc, self::TiepTucHoc], true);
    }

    /** Chỉ học viên Đang học mới được bảo lưu (mỗi lớp 1 lần; Tiếp tục học là đã dùng lượt) */
    public function canReserve(): bool
    {
        return $this === self::DangHoc;
    }

    /** Trợ lý hủy thủ công được: Đang học, Tiếp tục học, Bảo lưu */
    public function canCancel(): bool
    {
        return in_array($this, [self::DangHoc, self::TiepTucHoc, self::BaoLuu], true);
    }

    /** Lớp đã kết thúc với học viên này (đã xét đầu ra) */
    public function isFinished(): bool
    {
        return in_array($this, [self::HoanThanh, self::KhongHoanThanh], true);
    }

    /** Chỉ xem (tài liệu, kết quả, tổng kết): đang học hoặc đã kết thúc */
    public function canView(): bool
    {
        return $this->canAttend() || $this->isFinished();
    }

    /** Được xét đầu ra ở 2.1.15: mọi trạng thái trừ Bảo lưu và Hủy */
    public function isEvaluated(): bool
    {
        return ! in_array($this, [self::BaoLuu, self::Huy], true);
    }

    /** Còn ràng buộc khi Admin khóa tài khoản (2.1.2) */
    public function blocksAccountLock(): bool
    {
        return in_array($this, [self::DangHoc, self::BaoLuu, self::TiepTucHoc], true);
    }

    /** Câu thông báo khi học viên không được vào lớp (EnsureClassAccess, form đơn xin nghỉ) */
    public function blockedMessage(): ?string
    {
        return match ($this) {
            self::BaoLuu => 'Bạn đang bảo lưu lớp này. Vui lòng liên hệ Trợ lý lớp học để test lại và quay lại học.',
            self::Huy => 'Bạn không còn học lớp này.',
            self::HoanThanh, self::KhongHoanThanh => 'Lớp học đã kết thúc, bạn chỉ xem được kết quả.',
            default => null,
        };
    }
}
