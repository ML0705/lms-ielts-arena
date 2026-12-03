<?php

use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\CaptchaController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// ===== Admin (M1) =====
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::post('admin/classes/{class}/members', [MemberController::class, 'addSingle'])->name('admin.classes.members.add');
    Route::delete('admin/classes/{class}/members/{user}', [MemberController::class, 'remove'])->name('admin.classes.members.remove');
});

// Thay 2 closure
Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');
Route::get('/captcha-image', [CaptchaController::class, 'image']);
