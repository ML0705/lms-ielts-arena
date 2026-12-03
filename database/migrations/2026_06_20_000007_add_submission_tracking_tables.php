<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// [KHUNG - Người 3 dựng; M4 (2.1.12, 2.1.13) sở hữu]
// - submissions: hình thức nộp (học viên nộp / tự động hết giờ / thoát màn hình / quá hạn), thời gian nộp được NULL khi đang làm.
// - submission_statuses (Tình trạng nộp bài): Đủ bài / Thiếu bài của từng học viên với từng lượt giao bài,
//   xét theo hạn của từng học viên (có tính gia hạn), bỏ qua thời gian bảo lưu.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->string('submit_method', 40)->nullable()->after('submission_time');
            $table->dateTime('submission_time')->nullable()->change();
        });

        Schema::create('submission_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_distribution_id')->constrained('assignment_distributions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20);                 // Đủ bài / Thiếu bài
            $table->dateTime('evaluated_at');
            $table->timestamps();
            $table->unique(['assignment_distribution_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_statuses');
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn('submit_method');
        });
    }
};
