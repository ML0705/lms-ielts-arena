<?php

use App\Http\Controllers\Student\LeaveRequestController as StudentLeaveRequestController;
use App\Http\Controllers\TA\AttendanceController;
use App\Http\Controllers\TA\ExamScoreController;
use App\Http\Controllers\TA\LeaveRequestController as TALeaveRequestController;
use App\Http\Controllers\TA\ReservationController;
use Illuminate\Support\Facades\Route;

// ===== Trợ lý lớp học (prefix ta, name ta.) =====
Route::middleware(['auth', 'role:ta', 'class.assigned'])->prefix('ta/classes/{class}')->name('ta.classes.')->group(function () {
    // M2 - 2.1.8 (điểm danh gắn class.assigned)
    Route::get('attendance', [AttendanceController::class, 'classAttendance'])->name('attendance');
    Route::post('attendance', [AttendanceController::class, 'storeMatrix'])->name('attendance.store');
    // M2 - 2.1.7 (xem danh sách & minh chứng gắn class.assigned)
    Route::get('leave-requests', [TALeaveRequestController::class, 'index'])->name('leave_requests');
    Route::get('leave-requests/{leaveRequest}/attachment', [TALeaveRequestController::class, 'attachment'])->name('leave_requests.attachment');
    // M2 - 2.1.16
    Route::get('reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::post('reservations/{user}/reserve', [ReservationController::class, 'reserve'])->name('reservations.reserve');
    Route::post('reservations/{user}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
    Route::get('reservations/{user}/retest', [ReservationController::class, 'retestForm'])->name('reservations.retest');
    Route::post('reservations/{user}/retest', [ReservationController::class, 'retestStore'])->name('reservations.retest.store');
    // M2 - 2.1.17
    Route::get('exam-scores', [ExamScoreController::class, 'index'])->name('exam-scores.index');
    Route::post('exam-scores/{user}', [ExamScoreController::class, 'store'])->name('exam-scores.store');
});

// ===== Trợ lý lớp học - Hoàn tác đơn xin nghỉ (M2 - 2.1.7) =====
Route::middleware(['auth', 'role:ta'])->prefix('ta')->name('ta.')->group(function () {
    Route::patch('leave-requests/{id}/revert', [TALeaveRequestController::class, 'revert'])->name('leave_requests.revert');
});

// ===== Học viên - Đơn xin nghỉ (M2 - 2.1.6) =====
Route::middleware(['auth', 'role:student'])->prefix('student/leave-requests')->name('student.leave_requests.')->group(function () {
    Route::get('{leaveRequest}/attachment', [StudentLeaveRequestController::class, 'attachment'])->name('attachment');
});
