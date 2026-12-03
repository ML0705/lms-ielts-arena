<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// [KHUNG - Người 3 dựng; M3 (2.1.18) sở hữu] Gia hạn nộp bài cho RIÊNG một học viên.
// Hạn chung vẫn là assignment_distributions.close_time. Hạn của học viên = approved_deadline mới nhất
// ở trạng thái "Đã duyệt", nếu không có thì là close_time (DeadlineService::forStudent). Không lưu cột hạn riêng.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignment_extensions', function (Blueprint $table) {
            $table->id();
            $table->text('reason');                                   // Lý do xin nộp muộn
            $table->string('evidence_path', 500)->nullable();         // pdf, jpg, jpeg, png <= 2MB (đĩa local)
            $table->dateTime('requested_at');                         // phải trước hạn hiện tại của học viên
            $table->dateTime('desired_deadline');                     // hạn học viên đề xuất
            $table->dateTime('approved_deadline')->nullable();        // hạn giáo viên chốt (bắt buộc khi Đã duyệt)
            $table->string('status', 20)->default('Chờ duyệt');       // Chờ duyệt / Đã duyệt / Từ chối
            $table->text('reject_reason')->nullable();                // bắt buộc khi Từ chối
            $table->dateTime('processed_at')->nullable();
            $table->foreignId('assignment_distribution_id')->constrained('assignment_distributions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');       // học viên xin
            $table->foreignId('approver_id')->nullable()->constrained('users'); // giáo viên đã giao bài
            $table->timestamps();
            $table->index(['assignment_distribution_id', 'user_id', 'status'], 'ext_dist_user_status_idx');
        });
        // "Mỗi (lượt giao bài, học viên) chỉ có 1 yêu cầu Chờ duyệt" kiểm tra ở ExtensionService
        // (MySQL không hỗ trợ unique index có điều kiện như SQL Server).
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_extensions');
    }
};
