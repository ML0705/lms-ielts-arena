<?php

use App\Http\Controllers\TA\ExamScoreController;
use App\Http\Controllers\TA\ReservationController;
use Illuminate\Support\Facades\Route;

// ===== Trợ lý lớp học (prefix ta, name ta.) =====
Route::middleware(['auth', 'role:ta', 'class.assigned'])->prefix('ta/classes/{class}')->name('ta.classes.')->group(function () {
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
