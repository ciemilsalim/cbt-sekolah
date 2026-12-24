<?php

use App\Models\Classroom;
use App\Models\ExamSession;
use App\Models\User;

/*
| Siswa menjawab: soal pertama sampai ke-$benar dijawab A (benar), sisanya B (salah).
*/
function jawab(ExamSession $session, int $benar): void
{
    foreach ($session->exam->questions as $i => $soal) {
        test()->putJson(route('ujian.answer', $session), [
            'question_id' => $soal->id,
            'option_id' => $soal->options->firstWhere('label', $i < $benar ? 'A' : 'B')->id,
        ])->assertOk();
    }
}

test('nilai dihitung saat siswa menekan Selesai', function () {
    ujianBerjalan();
    $siswa = User::factory()->create();
    $session = ikutUjian($siswa);

    jawab($session, benar: 2); // 2 dari 3 soal benar
    $this->post(route('ujian.submit', $session))->assertRedirect(route('dashboard'));

    expect($session->fresh()->score)->toBe('66.67');
});

test('ujian:tutup juga memberi nilai', function () {
    ujianBerjalan(durasi: 60);
    $session = ikutUjian(User::factory()->create());

    jawab($session, benar: 1);
    $this->travel(61)->minutes();
    $this->artisan('ujian:tutup')->assertSuccessful();

    expect($session->fresh())
        ->submitted_at->not->toBeNull()
        ->score->toBe('33.33');
});

test('rekap per kelas hanya untuk guru dan bisa diekspor', function () {
    $exam = ujianBerjalan();
    $guru = User::find($exam->user_id);
    $kelas = Classroom::create(['name' => '8A']);
    $ani = User::factory()->create(['name' => 'Ani', 'classroom_id' => $kelas->id]);
    User::factory()->create(['name' => 'Budi', 'classroom_id' => $kelas->id]);

    $session = ikutUjian($ani);
    jawab($session, benar: 3);
    $this->post(route('ujian.submit', $session));

    $this->actingAs($ani)->get(route('exams.rekap', $exam))->assertForbidden();

    $this->actingAs($guru)
        ->get(route('exams.rekap', [$exam, 'kelas' => $kelas->id]))
        ->assertInertia(fn ($page) => $page
            ->component('exams/rekap')
            ->has('baris', 2)
            ->where('baris.0.nama', 'Ani')
            ->where('baris.0.nilai', '100.00')
            ->where('baris.1.status', 'Belum ikut'));

    $csv = $this->get(route('exams.ekspor', [$exam, 'kelas' => $kelas->id]))
        ->assertDownload('ph-informatika-8a-rekap.csv')
        ->streamedContent();

    expect($csv)->toContain('Nama;Status;Nilai;Pelanggaran')
        ->toContain('Ani;Selesai;100.00;0');
});

test('guru bisa melepas kunci perangkat siswa', function () {
    $exam = ujianBerjalan();
    $session = ikutUjian(User::factory()->create());

    $this->actingAs(User::find($exam->user_id))
        ->post(route('rekap.reset', $session))
        ->assertRedirect();

    expect($session->fresh()->device_token)->toBeNull();
});
