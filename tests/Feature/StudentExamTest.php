<?php

use App\Models\ExamSession;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('token salah ditolak', function () {
    ujianBerjalan();
    $siswa = User::factory()->create();

    $this->actingAs($siswa)
        ->post(route('ujian.join'), ['token' => 'XXXXXX'])
        ->assertSessionHasErrors('token');

    expect(ExamSession::count())->toBe(0);
});

test('token benar membuat sesi dan kunci jawaban tidak terkirim', function () {
    $this->freezeSecond();
    ujianBerjalan();
    $siswa = User::factory()->create();

    $this->actingAs($siswa)->post(route('ujian.join'), ['token' => 'cbt8ab']);
    $session = ExamSession::firstOrFail();

    $this->actingAs($siswa)->get(route('ujian.show', $session))
        ->assertInertia(fn (Assert $page) => $page
            ->component('ujian/show')
            ->has('questions', 3)
            ->missing('questions.0.options.0.is_correct')
            ->where('remaining', 3600));
});

test('jawaban ditolak setelah waktu habis', function () {
    $exam = ujianBerjalan(durasi: 60);
    $siswa = User::factory()->create();
    $this->actingAs($siswa)->post(route('ujian.join'), ['token' => 'CBT8AB']);
    $session = ExamSession::firstOrFail();
    $soal = $exam->questions->first();

    $this->travel(61)->minutes();

    $this->actingAs($siswa)
        ->put(route('ujian.answer', $session), ['question_id' => $soal->id, 'option_id' => $soal->options->first()->id])
        ->assertForbidden();

    expect($session->answers()->count())->toBe(0);
});
