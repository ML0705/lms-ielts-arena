<?php

use App\Http\Controllers\Admin\ClassController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Auth\CaptchaController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// ===== Admin (M1) =====
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::patch('admin/courses/{course}/hide', [CourseController::class, 'hide'])->name('admin.courses.hide');
    Route::patch('admin/courses/{course}/unhide', [CourseController::class, 'unhide'])->name('admin.courses.unhide');
    Route::patch('admin/classes/{class}/hide', [ClassController::class, 'hide'])->name('admin.classes.hide');
    Route::patch('admin/classes/{class}/unhide', [ClassController::class, 'unhide'])->name('admin.classes.unhide');

    // Quy trình 2.1.5: Quản lý thành viên lớp học
    Route::get('admin/classes/members/sample', [MemberController::class, 'downloadSample'])->name('admin.classes.members.sample');
    Route::get('admin/classes/{class}/members', [MemberController::class, 'index'])->name('admin.classes.members');
    Route::post('admin/classes/{class}/members/preview', [MemberController::class, 'preview'])->name('admin.classes.members.preview');
    Route::post('admin/classes/{class}/members/store-bulk', [MemberController::class, 'storeBulk'])->name('admin.classes.members.store_bulk');
    Route::post('admin/classes/{class}/members/add-single', [MemberController::class, 'addSingle'])->name('admin.classes.members.add_single');
    Route::post('admin/classes/{class}/members', [MemberController::class, 'addSingle'])->name('admin.classes.members.add');
    Route::delete('admin/classes/{classId}/members/{userId}', [MemberController::class, 'remove'])->name('admin.classes.members.remove');
    Route::get('admin/classes/{class}/search-users', [MemberController::class, 'searchUsers'])->name('admin.classes.search_users');
});

// Thay 2 closure
Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');
Route::get('/captcha-image', [CaptchaController::class, 'image'])->name('captcha.image');
