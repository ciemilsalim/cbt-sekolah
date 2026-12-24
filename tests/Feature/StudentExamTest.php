<?php

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function ujianBerjalan(int $durasi = 60): Exam
{
    $guru = User::factory()->create(['role' => 'guru']);
    $subject = Subject::factory()->create();

    $exam = Exam::create([
        'subject_id' => $subject->id,
        'user_id' => $guru->id,
        'title' => 'PH Informatika 8A',
        'token' => 'CBT8AB',
        'starts_at' => now()->subMinutes(5),
        'ends_at' => now()->addHours(2),
        'duration_minutes' => $durasi,
    ]);

    $soal = Question::factory()->count(3)->create(['subject_id' => $subject->id, 'user_id' => $guru->id]);
    foreach ($soal as $q) {
        $q->options()->createMany([
            ['label' => 'A', 'body' => 'Benar', 'is_correct' => true],
            ['label' => 'B', 'body' => 'Salah', 'is_correct' => false],
        ]);
    }
    $exam->questions()->sync($soal->values()->mapWithKeys(fn ($q, $i) => [$q->id => ['position' => $i + 1]]));

    return $exam;
}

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
