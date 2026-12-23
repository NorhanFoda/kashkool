<?php

use App\Http\Controllers\GroupController;
use App\Http\Controllers\GroupSessionController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::resource('groups', GroupController::class)->except('show');
    Route::post('groups/{group}/sessions', [GroupSessionController::class, 'store'])->name('groups.sessions.store');
    Route::patch('groups/{group}/sessions/{classSession}/cancel', [GroupSessionController::class, 'cancel'])
        ->scopeBindings()
        ->name('groups.sessions.cancel');
    Route::patch('groups/{group}/sessions/{classSession}/postpone', [GroupSessionController::class, 'postpone'])
        ->scopeBindings()
        ->name('groups.sessions.postpone');
});

require __DIR__.'/settings.php';
