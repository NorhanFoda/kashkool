<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminDeletionController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\OrganizationController;
use App\Http\Controllers\Admin\OrganizationSuspensionController;
use App\Http\Controllers\Admin\OrganizationTrialController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\PlanDiscountController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ChargeController;
use App\Http\Controllers\ChargeReminderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamGradeController;
use App\Http\Controllers\ExamPaperController;
use App\Http\Controllers\ExamQuestionController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\GroupSessionController;
use App\Http\Controllers\GuardianController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\OverdueController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportMessageController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SessionMessageController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentEnrollmentController;
use App\Http\Controllers\SubscriptionLockedController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

// No marketing page yet: visitors go to the login page, and a logged-in user is sent on to the dashboard from there.
Route::get('/', fn () => to_route('login'))->name('home');

// The platform administration: only the super admin (the owner of the product) enters.
Route::middleware(['auth', 'super_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('index');
    Route::resource('plans', PlanController::class)->except('show');
    Route::resource('discounts', PlanDiscountController::class)->except(['show', 'destroy']);
    Route::patch('discounts/{discount}/status', [PlanDiscountController::class, 'toggleStatus'])->name('discounts.status');
    Route::resource('organizations', OrganizationController::class)->only(['index', 'show']);
    Route::post('organizations/{organization}/subscriptions', [SubscriptionController::class, 'store'])->name('organizations.subscriptions.store');
    Route::put('organizations/{organization}/trial', [OrganizationTrialController::class, 'update'])->name('organizations.trial.update');
    Route::post('organizations/{organization}/suspension', [OrganizationSuspensionController::class, 'store'])->name('organizations.suspension.store');
    Route::delete('organizations/{organization}/suspension', [OrganizationSuspensionController::class, 'destroy'])->name('organizations.suspension.destroy');
    Route::get('subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::post('subscriptions/{subscription}/renew', [SubscriptionController::class, 'renew'])->name('subscriptions.renew');
    Route::patch('subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
    Route::patch('subscriptions/{subscription}/restore', [SubscriptionController::class, 'restore'])->name('subscriptions.restore');

    // Trial-only centers about to be deleted: the list, the exemption and the warning days.
    Route::get('deletions', [AdminDeletionController::class, 'index'])->name('deletions.index');
    Route::patch('deletions/warning-days', [AdminDeletionController::class, 'warningDays'])->name('deletions.warning-days');
    Route::post('deletions/{organization}/exemption', [AdminDeletionController::class, 'exempt'])->name('deletions.exempt');
    Route::delete('deletions/{organization}/exemption', [AdminDeletionController::class, 'unexempt'])->name('deletions.unexempt');

    // The super admin's in-app notifications.
    Route::get('notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
    Route::patch('notifications/read', [AdminNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('notifications/{notification}', [AdminNotificationController::class, 'show'])->name('notifications.show');
    Route::patch('notifications/{notification}/read', [AdminNotificationController::class, 'markRead'])->name('notifications.read');
});

// The lock screen: the only center screen that stays open when the account is locked.
Route::middleware(['auth', 'tenant'])->get('subscription/locked', SubscriptionLockedController::class)->name('subscription.locked');

Route::middleware(['auth', 'tenant', 'subscribed'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Groups, and the sessions added to or changed inside one group.
    Route::resource('groups', GroupController::class);
    Route::patch('groups/{group}/status', [GroupController::class, 'toggleStatus'])->name('groups.status');
    Route::prefix('groups/{group}/sessions')->name('groups.sessions.')->controller(GroupSessionController::class)->group(function () {
        Route::post('/', 'store')->name('store');
        Route::patch('{classSession}/cancel', 'cancel')->scopeBindings()->name('cancel');
        Route::patch('{classSession}/postpone', 'postpone')->scopeBindings()->name('postpone');
    });

    // Students and their enrollments in groups.
    Route::resource('students', StudentController::class)->except(['show', 'destroy']);
    Route::patch('students/{student}/status', [StudentController::class, 'toggleStatus'])->name('students.status');
    Route::prefix('students/{student}/enrollments')->name('students.enrollments.')->controller(StudentEnrollmentController::class)->group(function () {
        Route::post('/', 'store')->name('store');
        Route::patch('{enrollment}', 'update')->scopeBindings()->name('update');
        Route::delete('{enrollment}', 'destroy')->scopeBindings()->name('destroy');
    });

    // Exams and the grades entered for them.
    Route::resource('exams', ExamController::class);
    Route::prefix('exams/{exam}')->name('exams.')->group(function () {
        Route::put('grades', [ExamGradeController::class, 'update'])->name('grades.update');

        // The typed questions of the exam.
        Route::prefix('questions')->name('questions.')->controller(ExamQuestionController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('{question}', 'update')->scopeBindings()->name('update');
            Route::patch('{question}/move', 'move')->scopeBindings()->name('move');
            Route::delete('{question}', 'destroy')->scopeBindings()->name('destroy');
        });

        // The paper: the printable page and the attached PDF.
        Route::prefix('paper')->name('paper.')->controller(ExamPaperController::class)->group(function () {
            Route::get('/', 'show')->name('show');
            Route::get('print', 'print')->name('print');
            Route::post('/', 'store')->name('store');
            Route::delete('/', 'destroy')->name('destroy');
        });
    });

    // Guardians.
    Route::prefix('guardians')->name('guardians.')->controller(GuardianController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('search', 'search')->name('search');
        Route::patch('{guardian}/opt-out', 'optOut')->name('opt-out');
        Route::delete('{guardian}', 'destroy')->name('destroy');
    });

    // Sessions: the calendar, one session's attendance and its prepared messages.
    Route::prefix('sessions')->name('sessions.')->group(function () {
        Route::controller(SessionController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('{classSession}', 'show')->name('show');
        });
        Route::controller(AttendanceController::class)->group(function () {
            Route::put('{classSession}/attendance/{student}', 'update')->name('attendance.update');
            Route::post('{classSession}/attendance/present', 'markAllPresent')->name('attendance.present');
        });
        Route::controller(SessionMessageController::class)->group(function () {
            Route::get('{classSession}/messages', 'index')->name('messages.index');
            Route::post('{classSession}/messages', 'prepare')->name('messages.prepare');
        });
    });

    // Messages to guardians.
    Route::prefix('messages')->name('messages.')->controller(MessageController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'prepare')->name('prepare');
        Route::patch('{message}', 'update')->name('update');
        Route::patch('{message}/body', 'updateBody')->name('body.update');
        Route::delete('{message}/body', 'resetBody')->name('body.destroy');
    });

    // Monthly reports per student and the messages prepared from them.
    Route::prefix('reports')->name('reports.')->middleware('owner')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::post('messages', [ReportMessageController::class, 'store'])->name('messages.store');
        Route::post('students/{student}/messages', [ReportMessageController::class, 'storeForStudent'])->name('students.messages.store');
    });

    // The team: the owner adds and removes assistants.
    Route::prefix('team')->name('team.')->middleware('owner')->controller(TeamController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::delete('{user}', 'destroy')->whereNumber('user')->name('destroy');
    });

    // Fees: charges, payments, receipts, overdue list and payment reminders.
    Route::prefix('charges')->name('charges.')->group(function () {
        Route::get('/', [ChargeController::class, 'index'])->name('index');
        Route::post('{charge}/payments', [PaymentController::class, 'store'])->name('payments.store');
        Route::post('{charge}/reminders', [ChargeReminderController::class, 'store'])->name('reminders.store');
    });
    Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    Route::get('overdue', [OverdueController::class, 'index'])->name('overdue.index');
});

require __DIR__.'/settings.php';
