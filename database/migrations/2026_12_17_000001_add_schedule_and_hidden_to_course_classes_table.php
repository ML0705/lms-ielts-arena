<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// [M1 - Người 1] Quy trình 2.1.4: bổ sung lịch học chi tiết (thứ học, khung giờ) và trạng thái ẩn cho lớp học.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_classes', function (Blueprint $table) {
            // Các thứ học trong tuần, lưu dạng "1,3,5" (1 = Thứ 2 ... 7 = Chủ nhật)
            $table->string('study_days', 20)->nullable()->after('sessions_per_week');
            // Khung giờ học, mỗi buổi đúng 2 tiếng (VD: 20:00 - 22:00)
            $table->time('start_time')->nullable()->after('study_days');
            $table->time('end_time')->nullable()->after('start_time');
            $table->boolean('is_hidden')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('course_classes', function (Blueprint $table) {
            $table->dropColumn(['study_days', 'start_time', 'end_time', 'is_hidden']);
        });
    }
};
