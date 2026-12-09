<?php

use App\Http\Controllers\Student\AssignmentController as StudentAssignmentController;
use App\Http\Controllers\Student\FeedbackController as StudentFeedbackController;
use App\Http\Controllers\Student\SubmissionController as StudentSubmissionController;
use App\Http\Controllers\Student\SummaryController as StudentSummaryController;
use App\Http\Controllers\TA\SummaryController as TASummaryController;
use App\Http\Controllers\Teacher\ClassroomSummaryController as TeacherSummaryController;
use App\Http\Controllers\Teacher\SubmissionController as TeacherSubmissionController;
use Illuminate\Support\Facades\Route;

// ===== Trợ lý lớp học (M4 - 2.1.15) =====
Route::middleware(['auth', 'role:ta', 'class.assigned'])->prefix('ta/classes/{class}')->name('ta.classes.')->group(function () {
    // M4 - 2.1.15 (thay TAClassController::summary, approveSummary)
    Route::get('summary', [TASummaryController::class, 'show'])->name('summary');
    Route::post('summary/approve', [TASummaryController::class, 'approve'])->name('summary.approve');
    Route::get('summary/dashboard', [TASummaryController::class, 'dashboard'])->name('summary.dashboard');
});

// ===== Giáo viên (M4 - 2.1.13, 2.1.14 & 2.1.15) =====
Route::middleware(['auth', 'role:teacher', 'class.assigned'])->prefix('teacher/classes/{class}')->group(function () {
    // M4 - 2.1.13 & 2.1.14
    Route::get('assignments/{distribution}/submissions', [TeacherSubmissionController::class, 'index'])->name('teacher.submissions.index');
    Route::get('submissions/{submission}/grade', [TeacherSubmissionController::class, 'grade'])->name('teacher.submissions.grade');
    Route::post('submissions/{submission}/post-grade', [TeacherSubmissionController::class, 'postGrade'])->name('teacher.submissions.post_grade');
    Route::get('submissions/{submission}/speaking-audio/{answerSpeaking}', [TeacherSubmissionController::class, 'speakingAudio'])->name('teacher.submissions.speaking_audio');
    Route::get('submissions/{submission}/feedback', [TeacherSubmissionController::class, 'feedbackChat'])->name('teacher.submissions.feedback');
    Route::post('submissions/{submission}/feedback/send', [TeacherSubmissionController::class, 'sendFeedback'])->name('teacher.submissions.feedback.send');

    // M4 - 2.1.15
    Route::get('summary', [TeacherSummaryController::class, 'index'])->name('teacher.classroom.summary');
    Route::get('summary/dashboard', [TeacherSummaryController::class, 'dashboard'])->name('teacher.classroom.summary.dashboard');
});

// ===== Học viên (M4 - 2.1.12, 2.1.14 & 2.1.15) =====
Route::middleware(['auth', 'role:student'])->prefix('student/classes/{class}')->name('student.classes.')->group(function () {
    // Chỉ XEM: cả lớp đã kết thúc (Hoàn thành, Không hoàn thành); học viên bị khóa chỉ xem được loại lớp này
    Route::middleware('class.access:view')->group(function () {
        Route::get('/', [StudentAssignmentController::class, 'index'])->name('show');
        Route::get('assignments/{distribution}', [StudentAssignmentController::class, 'detail'])->name('assignments.detail');
        Route::get('assignments/{distribution}/submissions/{submission}', [StudentSubmissionController::class, 'show'])->name('assignments.submissions.show');
        Route::get('assignments/{distribution}/submissions/{submission}/speaking-audio/{answerSpeaking}', [StudentSubmissionController::class, 'speakingAudio'])->name('assignments.submissions.speaking_audio');
        Route::get('assignments/{distribution}/submissions/{submission}/feedback', [StudentFeedbackController::class, 'show'])->name('assignments.submissions.feedback');
        Route::get('summary', [StudentSummaryController::class, 'show'])->name('summary');
        Route::get('summary/dashboard', [StudentSummaryController::class, 'dashboard'])->name('summary.dashboard');
    });
    // Phải Đang học / Tiếp tục học và tài khoản không bị khóa
    Route::middleware('class.access')->group(function () {
        Route::get('assignments/{distribution}/take', [StudentAssignmentController::class, 'take'])->name('assignments.take');
        Route::post('assignments/{distribution}/submit', [StudentSubmissionController::class, 'submit'])->name('assignments.submit');
        Route::post('assignments/{distribution}/submissions/{submission}/feedback/send', [StudentFeedbackController::class, 'send'])->name('assignments.submissions.feedback.send');
    });
});
