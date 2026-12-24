<?php

use App\Models\Question;
use App\Models\Subject;
use App\Models\User;

function dataSoal(array $ubah = []): array
{
    return array_merge([
        'subject_id' => Subject::factory()->create()->id,
        'body' => 'Ibu kota Indonesia adalah ...',
        'options' => ['A' => 'Jakarta', 'B' => 'Bandung', 'C' => 'Surabaya', 'D' => 'Medan'],
        'correct' => 'A',
    ], $ubah);
}

test('guru bisa menambah soal dengan satu kunci', function () {
    $guru = User::factory()->create(['role' => 'guru']);

    $this->actingAs($guru)
        ->post(route('questions.store'), dataSoal())
        ->assertRedirect(route('questions.index'));

    $question = Question::first();

    expect($question->options)->toHaveCount(4)
        ->and($question->options()->where('is_correct', true)->value('label'))->toBe('A');
});

test('soal tanpa kunci jawaban ditolak', function () {
    $guru = User::factory()->create(['role' => 'guru']);

    $this->actingAs($guru)
        ->post(route('questions.store'), dataSoal(['correct' => null]))
        ->assertSessionHasErrors('correct');

    expect(Question::count())->toBe(0);
});

test('siswa tidak bisa membuka bank soal', function () {
    $siswa = User::factory()->create(['role' => 'siswa']);

    $this->actingAs($siswa)
        ->get(route('questions.index'))
        ->assertForbidden();
});
