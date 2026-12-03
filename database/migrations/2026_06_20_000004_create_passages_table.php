<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// [KHUNG - Người 3 dựng; M3 (2.1.10) sở hữu] Đoạn văn: 1 bài đọc / audio / đề chung có NHIỀU câu hỏi.
// Bài tập 1-N Đoạn văn, Đoạn văn 1-N Câu hỏi. Kỹ năng và phần thi lấy theo đoạn văn.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('passages', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('order_number');                 // STT trong đề
            $table->string('section', 100);                          // Passage 1-3 / Part 1-4 / Task 1-2 / Chung
            $table->string('title', 300)->nullable();
            $table->longText('content')->nullable();                 // bài đọc, transcript, đề chung
            $table->string('file_path', 500)->nullable();            // audio Listening, hình Writing Task 1
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills');
            $table->timestamps();
            $table->unique(['assignment_id', 'order_number']);
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->foreignId('passage_id')->nullable()->after('id')->constrained('passages')->cascadeOnDelete();
        });

        // Dữ liệu cũ: mỗi (bài tập, kỹ năng) tạo 1 đoạn văn "Chung" rồi gắn câu hỏi vào
        $groups = DB::table('questions')->select('assignment_id', 'skill_id')->distinct()->get();
        foreach ($groups as $i => $g) {
            $pid = DB::table('passages')->insertGetId([
                'order_number' => $i + 1, 'section' => 'Chung',
                'assignment_id' => $g->assignment_id, 'skill_id' => $g->skill_id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('questions')->where('assignment_id', $g->assignment_id)
                ->where('skill_id', $g->skill_id)->update(['passage_id' => $pid]);
        }
        // Khi code đã chuyển hẳn sang passage_id, nhóm có thể bỏ questions.assignment_id, questions.skill_id
        // (giữ lại trong khung để không làm hỏng code đang chạy).

        Schema::table('question_options', function (Blueprint $table) {
            $table->unique(['question_id', 'option_letter']);   // không trùng A/B/C/D trong 1 câu
        });
        // "Đúng 1 đáp án đúng" và "đủ 4 phương án" kiểm tra ở QuestionImportService (MySQL không có filtered index).
    }

    public function down(): void
    {
        Schema::table('question_options', function (Blueprint $table) {
            $table->dropUnique(['question_id', 'option_letter']);
        });
        Schema::table('questions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('passage_id');
        });
        Schema::dropIfExists('passages');
    }
};
