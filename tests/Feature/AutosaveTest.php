<?php

use App\Models\ExamSession;
use App\Models\User;

test('autosave membalas JSON dan menyimpan jawaban', function () {
    $exam = ujianBerjalan();
    $siswa = User::factory()->create();
    $this->actingAs($siswa)->post(route('ujian.join'), ['token' => 'CBT8AB']);
    $session = ExamSession::firstOrFail();
    $soal = $exam->questions->first();

    $this->actingAs($siswa)
        ->putJson(route('ujian.answer', $session), [
            'question_id' => $soal->id,
            'option_id' => $soal->options->last()->id,
            'is_doubtful' => true,
        ])
        ->assertOk()
        ->assertJsonStructure(['saved_at', 'remaining']);

    expect($session->answers()->first())
        ->option_id->toBe($soal->options->last()->id)
        ->is_doubtful->toBeTrue();
});

test('ujian:tutup hanya menutup sesi yang waktunya habis', function () {
    ujianBerjalan(durasi: 60);
    [$ani, $budi] = User::factory()->count(2)->create();

    $this->actingAs($ani)->post(route('ujian.join'), ['token' => 'CBT8AB']);
    $this->travel(40)->minutes();
    $this->actingAs($budi)->post(route('ujian.join'), ['token' => 'CBT8AB']);
    $this->travel(21)->minutes(); // Ani lewat 61 menit, Budi baru 21 menit

    $this->artisan('ujian:tutup')
        ->expectsOutput('1 sesi ditutup.')
        ->assertSuccessful();

    expect(ExamSession::where('user_id', $ani->id)->first()->submitted_at)->not->toBeNull()
        ->and(ExamSession::where('user_id', $budi->id)->first()->submitted_at)->toBeNull();
});
