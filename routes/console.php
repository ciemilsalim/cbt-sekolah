<?php

use App\Models\ExamSession;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tutup otomatis sesi yang waktunya habis (siswa menutup browser, laptop mati, dll.)
Artisan::command('ujian:tutup', function () {
    $ditutup = 0;

    ExamSession::whereNull('submitted_at')
        ->with('exam')
        ->each(function (ExamSession $session) use (&$ditutup) {
            if ($session->isExpired()) {
                $session->update(['submitted_at' => $session->deadline()]);
                $ditutup++;
            }
        });

    $this->info("{$ditutup} sesi ditutup.");
})->purpose('Kirim otomatis sesi ujian yang waktunya sudah habis');

Schedule::command('ujian:tutup')->everyMinute();
