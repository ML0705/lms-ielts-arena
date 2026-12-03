<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// [KHUNG - Người 3 dựng; dùng cho M2 (2.1.16)] Bảng Người dùng_Lớp học (class_user).
// Chỉ HỌC VIÊN có trạng thái, ngày bảo lưu và điểm test lại. Giáo viên, trợ lý, admin: các cột này NULL.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_user', function (Blueprint $table) {
            // Đang học / Bảo lưu / Hủy / Tiếp tục học / Hoàn thành / Không hoàn thành
            $table->string('status', 30)->nullable()->after('user_id');
            // Khác NULL nghĩa là đã dùng lượt bảo lưu duy nhất của lớp này
            $table->date('reserved_at')->nullable()->after('status');   // Ngày bảo lưu
            $table->date('resumed_at')->nullable()->after('reserved_at'); // Ngày tiếp tục học
            // Điểm test lại (0-9, bước 0.5); Overall do hệ thống tự tính
            $table->decimal('re_l', 3, 1)->nullable();
            $table->decimal('re_r', 3, 1)->nullable();
            $table->decimal('re_w', 3, 1)->nullable();
            $table->decimal('re_s', 3, 1)->nullable();
            $table->decimal('re_overall', 3, 1)->nullable();
            $table->index('status');
        });

        // Dữ liệu cũ: học viên (role_id = 4) đang ở lớp thì coi như "Đang học"
        $studentIds = DB::table('users')->where('role_id', 4)->pluck('id');
        DB::table('class_user')->whereIn('user_id', $studentIds)->update(['status' => 'Đang học']);
    }

    public function down(): void
    {
        Schema::table('class_user', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'reserved_at', 'resumed_at', 're_l', 're_r', 're_w', 're_s', 're_overall']);
        });
    }
};
