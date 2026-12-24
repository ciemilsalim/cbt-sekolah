<?php

use App\Http\Controllers\ExamController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\QuestionImportController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth', 'verified', 'can:kelola-soal'])->group(function () {
    Route::get('questions/import', [QuestionImportController::class, 'create'])->name('questions.import');
    Route::post('questions/import', [QuestionImportController::class, 'store'])->name('questions.import.store');
    Route::resource('questions', QuestionController::class)->except('show');

    Route::resource('exams', ExamController::class)->only(['index', 'create', 'store']);
});

require __DIR__.'/settings.php';
