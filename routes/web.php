<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ChargeController;
use App\Http\Controllers\ChargeReminderController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\GroupSessionController;
use App\Http\Controllers\GuardianController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\OverdueController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SessionMessageController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentEnrollmentController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::resource('groups', GroupController::class);
    Route::resource('students', StudentController::class)->except(['show', 'destroy']);
    Route::post('students/{student}/enrollments', [StudentEnrollmentController::class, 'store'])->name('students.enrollments.store');
    Route::patch('students/{student}/enrollments/{enrollment}', [StudentEnrollmentController::class, 'update'])
        ->scopeBindings()
        ->name('students.enrollments.update');
    Route::delete('students/{student}/enrollments/{enrollment}', [StudentEnrollmentController::class, 'destroy'])
        ->scopeBindings()
        ->name('students.enrollments.destroy');
    Route::get('guardians', [GuardianController::class, 'index'])->name('guardians.index');
    Route::get('guardians/search', [GuardianController::class, 'search'])->name('guardians.search');
    Route::delete('guardians/{guardian}', [GuardianController::class, 'destroy'])->name('guardians.destroy');
    Route::patch('students/{student}/status', [StudentController::class, 'toggleStatus'])->name('students.status');
    Route::get('sessions', [SessionController::class, 'index'])->name('sessions.index');
    Route::get('sessions/{classSession}', [SessionController::class, 'show'])->name('sessions.show');
    Route::put('sessions/{classSession}/attendance/{student}', [AttendanceController::class, 'update'])->name('sessions.attendance.update');
    Route::post('sessions/{classSession}/attendance/present', [AttendanceController::class, 'markAllPresent'])->name('sessions.attendance.present');
    Route::get('sessions/{classSession}/messages', [SessionMessageController::class, 'index'])->name('sessions.messages.index');
    Route::post('sessions/{classSession}/messages', [SessionMessageController::class, 'prepare'])->name('sessions.messages.prepare');
    Route::get('messages', [MessageController::class, 'index'])->name('messages.index');
    Route::post('messages', [MessageController::class, 'prepare'])->name('messages.prepare');
    Route::patch('messages/{message}', [MessageController::class, 'update'])->name('messages.update');
    Route::delete('messages/{message}/body', [MessageController::class, 'resetBody'])->name('messages.body.destroy');
    Route::patch('messages/{message}/body', [MessageController::class, 'updateBody'])->name('messages.body.update');
    Route::get('charges', [ChargeController::class, 'index'])->name('charges.index');
    Route::post('charges/{charge}/payments', [PaymentController::class, 'store'])->name('charges.payments.store');
    Route::post('charges/{charge}/reminders', [ChargeReminderController::class, 'store'])->name('charges.reminders.store');
    Route::get('overdue', [OverdueController::class, 'index'])->name('overdue.index');
    Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('groups/{group}/sessions', [GroupSessionController::class, 'store'])->name('groups.sessions.store');
    Route::patch('groups/{group}/sessions/{classSession}/cancel', [GroupSessionController::class, 'cancel'])
        ->scopeBindings()
        ->name('groups.sessions.cancel');
    Route::patch('groups/{group}/sessions/{classSession}/postpone', [GroupSessionController::class, 'postpone'])
        ->scopeBindings()
        ->name('groups.sessions.postpone');
});

require __DIR__.'/settings.php';
