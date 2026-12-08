<?php

namespace App\Console\Commands;

use App\Services\AssignmentDistributionService;
use Illuminate\Console\Command;

/**
 * [M3 - Người 3] Quy trình 2.1.11 (HĐ13.1 - HĐ14):
 * Kích hoạt các bài tập đang ở trạng thái "Chưa mở" khi đã đến thời gian mở bài
 * và gửi thông báo tài khoản + email đến học viên trong lớp.
 */
class ActivateDueAssignments extends Command
{
    protected $signature = 'assignments:activate-due';

    protected $description = 'Kích hoạt các bài tập đã đến thời gian mở bài và gửi thông báo cho học viên.';

    public function handle(AssignmentDistributionService $distributions): int
    {
        $count = $distributions->activateDueDistributions();
        $this->info("Đã kích hoạt {$count} bài tập đến giờ mở.");

        return self::SUCCESS;
    }
}
