<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// [M1 - Người 1] Quy trình 2.1.4: bổ sung mã lớp, số buổi/tuần và mô tả chung cho lớp học.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_classes', function (Blueprint $table) {
            $table->string('class_code', 50)->nullable()->unique()->after('id');
            $table->unsignedTinyInteger('sessions_per_week')->nullable()->after('end_date');
            $table->text('description')->nullable()->after('room');
        });
    }

    public function down(): void
    {
        Schema::table('course_classes', function (Blueprint $table) {
            $table->dropUnique(['class_code']);
            $table->dropColumn(['class_code', 'sessions_per_week', 'description']);
        });
    }
};
