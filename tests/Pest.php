<?php

use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
| Helper bersama: ujian yang sedang berlangsung (dipindah dari StudentExamTest
| supaya bisa dipakai juga oleh AutosaveTest).
*/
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

/*
| Siswa masuk dengan token dari "perangkatnya", lalu cookie perangkat itu
| dipakai untuk request berikutnya di tes yang sama.
*/
function ikutUjian(User $siswa, string $token = 'CBT8AB'): ExamSession
{
    test()->actingAs($siswa)->post(route('ujian.join'), ['token' => $token]);
    $session = ExamSession::where('user_id', $siswa->id)->latest('id')->firstOrFail();
    // withCredentials: supaya cookie juga ikut di request JSON (putJson/postJson)
    test()->withCredentials()->withCookie('cbt_perangkat_'.$session->id, $session->device_token);

    return $session;
}
