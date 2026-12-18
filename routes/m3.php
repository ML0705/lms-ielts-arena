<?php

use App\Http\Controllers\FileController;
use App\Http\Controllers\Student\ExtensionController as StudentExtensionController;
use App\Http\Controllers\Student\MaterialController as StudentMaterialController;
use App\Http\Controllers\Teacher\AssignmentController as TeacherAssignmentController;
use App\Http\Controllers\Teacher\ExamController;
use App\Http\Controllers\Teacher\ExamExportController;
use App\Http\Controllers\Teacher\ExtensionController as TeacherExtensionController;
use App\Http\Controllers\Teacher\MaterialController as TeacherMaterialController;
use Illuminate\Support\Facades\Route;

// ===== Giáo viên (M3) =====
Route::middleware(['auth', 'role:teacher'])->prefix('teacher')->name('teacher.')->group(function () {
    // M3 - 2.1.10 (Ngân hàng đề: tải mẫu Excel, kiểm tra file HĐ8-HĐ9, xem trước & kiểm tra/cập nhật preview)
    Route::get('exam-bank/sample', [ExamController::class, 'downloadSample'])->name('exams.sample');
    Route::post('exam-bank/check-file', [ExamController::class, 'checkFile'])->name('exams.check_file');
    Route::post('exam-bank/preview', [ExamController::class, 'preview'])->name('exams.preview');
    Route::get('exam-bank/preview', [ExamController::class, 'showPreview'])->name('exams.preview.show');
    Route::post('exam-bank/preview/update', [ExamController::class, 'updatePreview'])->name('exams.preview.update');

    // M3 - Tải đề (ngân hàng đề dùng chung)
    Route::get('exams/{assignment}/download/{part}', [ExamExportController::class, 'download'])->name('exams.download');

    // M3 - 2.1.11 (Giao bài từ Ngân hàng đề)
    Route::get('exams/{exam}/assign', [TeacherAssignmentController::class, 'assignView'])->name('assignments.assign');
    Route::post('exams/{exam}/assign/validate', [TeacherAssignmentController::class, 'validateAssign'])->name('assignments.assign.validate');
    Route::post('exams/{exam}/assign', [TeacherAssignmentController::class, 'assignStore'])->name('assignments.assign.store');
    Route::get('assignments-history', [TeacherAssignmentController::class, 'globalIndex'])->name('assignments.global_index');
    Route::delete('assignments/{assignment}', [TeacherAssignmentController::class, 'destroy'])->name('assignments.destroy');

    Route::middleware('class.assigned')->group(function () {
        Route::get('classes/{class}/assignments', [TeacherAssignmentController::class, 'index'])->name('assignments.index');
    });

    // M3 - 2.1.9 (Quản lý tài liệu - Giáo viên)
    Route::middleware('class.assigned')->group(function () {
        Route::get('classes/{class}/materials', [TeacherMaterialController::class, 'index'])->name('materials.index');
    });
    Route::post('materials/store', [TeacherMaterialController::class, 'store'])->name('materials.store');
    Route::delete('materials/{material}', [TeacherMaterialController::class, 'destroy'])->name('materials.destroy');
    Route::get('materials/{material}/download', [FileController::class, 'material'])->name('materials.download');

    // M3 - 2.1.18
    Route::middleware('class.assigned')->prefix('classes/{class}')->name('classes.')->group(function () {
        Route::get('extensions', [TeacherExtensionController::class, 'index'])->name('extensions.index');
        Route::post('extensions/{extension}/approve', [TeacherExtensionController::class, 'approve'])->name('extensions.approve');
        Route::post('extensions/{extension}/reject', [TeacherExtensionController::class, 'reject'])->name('extensions.reject');
    });
});

// ===== Học viên (M3 - 2.1.9 & 2.1.18) =====
Route::middleware(['auth', 'role:student'])->prefix('student/classes/{class}')->name('student.classes.')->group(function () {
    // Chỉ XEM: cả lớp đã kết thúc (Hoàn thành, Không hoàn thành); học viên bị khóa chỉ xem được loại lớp này
    Route::middleware('class.access:view')->group(function () {
        Route::get('materials', [StudentMaterialController::class, 'index'])->name('materials');
    });

    // Phải Đang học / Tiếp tục học và tài khoản không bị khóa
    Route::middleware('class.access')->group(function () {
        Route::get('assignments/{distribution}/extension', [StudentExtensionController::class, 'create'])->name('extensions.create');
        Route::post('assignments/{distribution}/extension', [StudentExtensionController::class, 'store'])->name('extensions.store');
        Route::delete('assignments/{distribution}/extension/{extension}', [StudentExtensionController::class, 'destroy'])->name('extensions.destroy');
    });
});

Route::middleware(['auth', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('materials/{material}/download', [FileController::class, 'material'])->name('classes.materials.download');
});

// ===== Tải file có kiểm tra quyền (M3) =====
Route::middleware('auth')->group(function () {
    Route::get('files/materials/{material}', [FileController::class, 'material'])->name('files.material');
    Route::get('files/extensions/{extension}', [FileController::class, 'extensionEvidence'])->name('files.extension-evidence');
    Route::get('files/passages/{passage}/audio', [FileController::class, 'passageAudio'])->name('files.passage-audio');
});
