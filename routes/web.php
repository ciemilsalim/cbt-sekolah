<?php

use App\Http\Controllers\ExamController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\QuestionImportController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\StudentExamController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    // Halaman ujian siswa
    Route::get('ujian', [StudentExamController::class, 'create'])->name('ujian.token');
    Route::post('ujian', [StudentExamController::class, 'join'])->name('ujian.join');
    Route::get('ujian/{session}', [StudentExamController::class, 'show'])->name('ujian.show');
    Route::put('ujian/{session}/jawab', [StudentExamController::class, 'answer'])->name('ujian.answer');
    Route::post('ujian/{session}/log', [StudentExamController::class, 'log'])->name('ujian.log');
    Route::post('ujian/{session}/selesai', [StudentExamController::class, 'submit'])->name('ujian.submit');
});

Route::middleware(['auth', 'verified', 'can:kelola-soal'])->group(function () {
    Route::get('questions/import', [QuestionImportController::class, 'create'])->name('questions.import');
    Route::post('questions/import', [QuestionImportController::class, 'store'])->name('questions.import.store');
    Route::resource('questions', QuestionController::class)->except('show');

    Route::resource('exams', ExamController::class)->only(['index', 'create', 'store']);

    // Rekap nilai untuk guru
    Route::get('exams/{exam}/rekap', [RekapController::class, 'show'])->name('exams.rekap');
    Route::get('exams/{exam}/ekspor', [RekapController::class, 'export'])->name('exams.ekspor');
    Route::post('rekap/{session}/reset', [RekapController::class, 'reset'])->name('rekap.reset');
});

require __DIR__.'/settings.php';
