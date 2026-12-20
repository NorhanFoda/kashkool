<?php

use App\Http\Controllers\GroupController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::resource('groups', GroupController::class)->except('show');
});

require __DIR__.'/settings.php';
