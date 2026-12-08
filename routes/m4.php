<?php

use App\Http\Controllers\Student\SummaryController as StudentSummaryController;
use App\Http\Controllers\TA\SummaryController as TASummaryController;
use App\Http\Controllers\Teacher\ClassroomSummaryController as TeacherSummaryController;
use Illuminate\Support\Facades\Route;

// ===== Trợ lý lớp học (M4 - 2.1.15) =====
Route::middleware(['auth', 'role:ta', 'class.assigned'])->prefix('ta/classes/{class}')->name('ta.classes.')->group(function () {
    // M4 - 2.1.15 (thay TAClassController::summary, approveSummary)
    Route::get('summary', [TASummaryController::class, 'show'])->name('summary');
    Route::post('summary/approve', [TASummaryController::class, 'approve'])->name('summary.approve');
    Route::get('summary/dashboard', [TASummaryController::class, 'dashboard'])->name('summary.dashboard');
});

// ===== Giáo viên (M4 - 2.1.15) =====
Route::middleware(['auth', 'role:teacher', 'class.assigned'])->prefix('teacher/classes/{class}')->name('teacher.classroom.')->group(function () {
    Route::get('summary', [TeacherSummaryController::class, 'index'])->name('summary');
    Route::get('summary/dashboard', [TeacherSummaryController::class, 'dashboard'])->name('summary.dashboard');
});

// ===== Học viên (M4) =====
Route::middleware(['auth', 'role:student'])->prefix('student/classes/{class}')->name('student.classes.')->group(function () {
    // Chỉ XEM: cả lớp đã kết thúc (Hoàn thành, Không hoàn thành); học viên bị khóa chỉ xem được loại lớp này
    Route::middleware('class.access:view')->group(function () {
        // show, chi tiết bài tập (name: assignments.show), xem bài đã nộp, tài liệu, tổng kết, xem phản hồi
        Route::get('summary', [StudentSummaryController::class, 'show'])->name('summary');
        Route::get('summary/dashboard', [StudentSummaryController::class, 'dashboard'])->name('summary.dashboard');
    });
    // Phải Đang học / Tiếp tục học và tài khoản không bị khóa
    Route::middleware('class.access')->group(function () {
        // làm bài, nộp bài, gửi phản hồi
    });
});
