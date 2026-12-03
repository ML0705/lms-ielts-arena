<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// [KHUNG - Người 3 dựng; M1 (2.1.3) sở hữu] Khóa học: mục tiêu đầu ra từng kỹ năng (chọn ít nhất 1 kỹ năng).
// Mục tiêu Overall (output_overall) KHÔNG nhập tay: hệ thống tự tính từ các kỹ năng có mục tiêu
// (CourseTargetService::syncOverall). Dùng cho test lại (2.1.16) và xét đầu ra (2.1.15).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            foreach (['listening', 'reading', 'writing', 'speaking'] as $skill) {
                $table->decimal("target_{$skill}", 3, 1)->nullable();
            }
        });

        // output_overall đang là TEXT (migration cũ) -> đổi sang DECIMAL(3,1).
        // Dữ liệu cũ không phải số sẽ thành NULL; Admin cần sửa lại khóa học.
        DB::table('courses')->whereRaw("output_overall NOT REGEXP '^[0-9]+(\\.[0-9]+)?$'")->update(['output_overall' => null]);
        Schema::table('courses', function (Blueprint $table) {
            $table->decimal('output_overall', 3, 1)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['target_listening', 'target_reading', 'target_writing', 'target_speaking']);
            $table->text('output_overall')->nullable()->change();
        });
    }
};
