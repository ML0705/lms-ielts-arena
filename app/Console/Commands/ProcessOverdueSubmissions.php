<?php

namespace App\Console\Commands;

use App\Services\AssignmentStatusService;
use Illuminate\Console\Command;

// [M4 - Người 4] Chạy mỗi 15 phút: quá HẠN CỦA TỪNG HỌC VIÊN (có tính gia hạn) mà chưa làm thì nộp bài trắng 0 điểm,
// rồi xét Đủ/Thiếu bài và gửi cảnh báo thiếu bài. Học viên đang chờ duyệt gia hạn thì tạm hoãn.
class ProcessOverdueSubmissions extends Command
{
    protected $signature = 'submissions:process-overdue';

    protected $description = 'Tự nộp bài trắng khi quá hạn của học viên và xét Đủ/Thiếu bài.';

    public function handle(AssignmentStatusService $service): int
    {
        $service->processOverdue();
        $this->info('Đã xử lý bài quá hạn.');

        return self::SUCCESS;
    }
}
