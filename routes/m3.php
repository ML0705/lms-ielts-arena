<?php

use App\Http\Controllers\FileController;
use App\Http\Controllers\Student\ExtensionController as StudentExtensionController;
use App\Http\Controllers\Teacher\ExamExportController;
use App\Http\Controllers\Teacher\ExtensionController as TeacherExtensionController;
use Illuminate\Support\Facades\Route;

// ===== Giáo viên (M3) =====
Route::middleware(['auth', 'role:teacher'])->prefix('teacher')->name('teacher.')->group(function () {
    // M3 - Tải đề (ngân hàng đề dùng chung)
    Route::get('exams/{assignment}/download/{part}', [ExamExportController::class, 'download'])->name('exams.download');
    // M3 - 2.1.18
    Route::middleware('class.assigned')->prefix('classes/{class}')->name('classes.')->group(function () {
        Route::get('extensions', [TeacherExtensionController::class, 'index'])->name('extensions.index');
        Route::post('extensions/{extension}/approve', [TeacherExtensionController::class, 'approve'])->name('extensions.approve');
        Route::post('extensions/{extension}/reject', [TeacherExtensionController::class, 'reject'])->name('extensions.reject');
    });
});

// ===== Học viên (M3 - 2.1.18) =====
Route::middleware(['auth', 'role:student'])->prefix('student/classes/{class}')->name('student.classes.')->group(function () {
    // Phải Đang học / Tiếp tục học và tài khoản không bị khóa
    Route::middleware('class.access')->group(function () {
        Route::get('assignments/{distribution}/extension', [StudentExtensionController::class, 'create'])->name('extensions.create');
        Route::post('assignments/{distribution}/extension', [StudentExtensionController::class, 'store'])->name('extensions.store');
    });
});

// ===== Tải file có kiểm tra quyền (M3) =====
Route::middleware('auth')->group(function () {
    Route::get('files/materials/{material}', [FileController::class, 'material'])->name('files.material');
    Route::get('files/extensions/{extension}', [FileController::class, 'extensionEvidence'])->name('files.extension-evidence');
});
