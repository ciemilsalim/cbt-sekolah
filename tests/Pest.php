<?php

use App\Models\Exam;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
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
