<?php

use App\Models\Exam;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function csvFile(string $isi): UploadedFile
{
    return UploadedFile::fake()->createWithContent('soal.csv', $isi);
}

test('import csv titik koma menyimpan semua soal', function () {
    $guru = User::factory()->create(['role' => 'guru']);
    Subject::factory()->create(['name' => 'Informatika']);

    $csv = "mapel;pertanyaan;a;b;c;d;e;kunci\n"
        ."Informatika;Otak komputer adalah …;CPU;RAM;HDD;Monitor;;A\n"
        ."Informatika;Satuan data terkecil;byte;bit;KB;MB;;b\n";

    $this->actingAs($guru)
        ->post(route('questions.import.store'), ['file' => csvFile($csv)])
        ->assertRedirect(route('questions.index'));

    expect(Question::count())->toBe(2)
        ->and(Question::latest('id')->first()->options()->where('is_correct', true)->value('label'))->toBe('B');
});

test('satu baris salah membatalkan seluruh import', function () {
    $guru = User::factory()->create(['role' => 'guru']);
    Subject::factory()->create(['name' => 'Informatika']);

    $csv = "mapel,pertanyaan,a,b,c,d,e,kunci\n"
        ."Informatika,Soal satu,A1,B1,C1,D1,,A\n"
        ."Informatika,Soal dua,A2,B2,C2,D2,,F\n";

    $this->actingAs($guru)
        ->post(route('questions.import.store'), ['file' => csvFile($csv)])
        ->assertSessionHasErrors('rows.0');

    expect(Question::count())->toBe(0);
});

test('ujian baru mendapat token 6 karakter dan urutan soal', function () {
    $guru = User::factory()->create(['role' => 'guru']);
    $subject = Subject::factory()->create();
    $soal = Question::factory()->count(3)->create(['subject_id' => $subject->id, 'user_id' => $guru->id]);

    $this->actingAs($guru)->post(route('exams.store'), [
        'title' => 'PH Informatika 8A',
        'subject_id' => $subject->id,
        'starts_at' => '2026-12-14 07:30',
        'ends_at' => '2026-12-14 09:00',
        'duration_minutes' => 60,
        'question_ids' => $soal->pluck('id')->reverse()->values()->all(),
    ])->assertRedirect(route('exams.index'));

    $exam = Exam::first();

    expect($exam->token)->toMatch('/^[A-HJKMNP-Z2-9]{6}$/')
        ->and($exam->questions->first()->id)->toBe($soal->last()->id);
});
