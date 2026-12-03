<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// [KHUNG - Người 3 dựng; dùng cho M2 (2.1.17) và M4 (2.1.15)] Bảng Kết quả học tập (learning_results).
// - Điểm từng kỹ năng giữa khóa (gk_*) và cuối khóa (ck_*). Overall vẫn ở midterm_grade / final_grade.
// - Các cột chốt khi Trợ lý phê duyệt tổng kết: tổng buổi nghỉ, tổng thiếu bài, nhãn đảm bảo, kết quả, người duyệt.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_results', function (Blueprint $table) {
            foreach (['gk', 'ck'] as $prefix) {
                foreach (['listening', 'reading', 'writing', 'speaking'] as $skill) {
                    $table->decimal("{$prefix}_{$skill}", 3, 1)->nullable();
                }
            }
            $table->unsignedInteger('total_absent')->nullable();      // Tổng số buổi nghỉ (chốt khi duyệt)
            $table->unsignedInteger('total_missing')->nullable();     // Tổng số lần thiếu bài (chốt khi duyệt)
            $table->string('guarantee_status', 50)->nullable();       // Được đảm bảo / Không được đảm bảo
            $table->string('outcome', 20)->nullable();                // Đạt / Không đạt
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('learning_results', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approver_id');
            $table->dropColumn(['total_absent', 'total_missing', 'guarantee_status', 'outcome']);
            foreach (['gk', 'ck'] as $prefix) {
                foreach (['listening', 'reading', 'writing', 'speaking'] as $skill) {
                    $table->dropColumn("{$prefix}_{$skill}");
                }
            }
        });
    }
};
