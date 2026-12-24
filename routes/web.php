<?php

use App\Http\Controllers\QuestionController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth', 'verified', 'can:kelola-soal'])->group(function () {
    Route::resource('questions', QuestionController::class)->except('show');
});

require __DIR__.'/settings.php';
