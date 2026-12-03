<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// [KHUNG - Người 3 dựng; M3 (2.1.11) sở hữu] Ngân hàng đề dùng chung nên đề KHÔNG mang loại.
// Loại bài tập (Bài tập về nhà / Bài tập trên lớp) chọn lúc giao bài -> chuyển sang assignment_distributions.
// Thi giữa kỳ / cuối khóa làm ngoài hệ thống (giáo viên "Tải đề" để in), nên bỏ 2 loại kiểm tra.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignment_distributions', function (Blueprint $table) {
            $table->foreignId('assignment_type_id')->nullable()->after('assignment_id')->constrained('assignment_types');
        });

        // Chép loại cũ của đề sang các lượt giao bài
        DB::statement('UPDATE assignment_distributions d JOIN assignments a ON a.id = d.assignment_id
                       SET d.assignment_type_id = a.assignment_type_id');

        // Loại bài tập chỉ còn 2 giá trị; lượt giao cũ thuộc loại kiểm tra chuyển về "Bài tập về nhà"
        $homework = DB::table('assignment_types')->where('id', 1)->value('id') ?? 1;
        DB::table('assignment_distributions')->whereNotIn('assignment_type_id', [1, 2])->update(['assignment_type_id' => $homework]);
        DB::table('assignment_types')->where('id', 1)->update(['name' => 'Bài tập về nhà']);
        DB::table('assignment_types')->where('id', 2)->update(['name' => 'Bài tập trên lớp']);

        Schema::table('assignments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assignment_type_id');
        });
        DB::table('assignment_types')->whereNotIn('id', [1, 2])->delete();

        // Hạn nộp chung bắt buộc (hạn riêng được so với hạn chung)
        Schema::table('assignment_distributions', function (Blueprint $table) {
            $table->dateTime('open_time')->nullable(false)->change();
            $table->dateTime('close_time')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->foreignId('assignment_type_id')->nullable()->constrained('assignment_types');
        });
        Schema::table('assignment_distributions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assignment_type_id');
        });
    }
};
