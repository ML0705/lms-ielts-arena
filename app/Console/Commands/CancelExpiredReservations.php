<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

// [M2 - Người 2] Tự động chuyển Bảo lưu quá hạn lớp học thành Hủy
class CancelExpiredReservations extends Command
{
    protected $signature = 'reservations:cancel-expired';

    protected $description = 'Chuyển học viên Bảo lưu quá hạn lớp học sang trạng thái Hủy.';

    public function handle(ReservationService $reservations): int
    {
        $count = $reservations->cancelExpired();
        $this->info("Đã hủy {$count} học viên bảo lưu quá hạn.");

        return self::SUCCESS;
    }
}
