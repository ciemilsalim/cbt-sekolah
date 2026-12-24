<?php

use App\Models\ExamSession;
use App\Models\User;

test('satu akun tidak bisa dibuka di perangkat lain', function () {
    ujianBerjalan();
    $siswa = User::factory()->create();

    $response = $this->actingAs($siswa)->post(route('ujian.join'), ['token' => 'CBT8AB']);
    $session = ExamSession::firstOrFail();
    $response->assertCookie('cbt_perangkat_'.$session->id);

    // perangkat kedua: tanpa cookie perangkat pertama
    $this->actingAs($siswa)->get(route('ujian.show', $session))->assertForbidden();
    $this->actingAs($siswa)
        ->post(route('ujian.join'), ['token' => 'CBT8AB'])
        ->assertSessionHasErrors('token');
});

test('pindah tab dan keluar layar penuh tercatat', function () {
    ujianBerjalan();
    $siswa = User::factory()->create();
    $session = ikutUjian($siswa);

    $this->postJson(route('ujian.log', $session), ['event' => 'pindah_tab'])
        ->assertOk()->assertJson(['jumlah' => 1]);
    $this->postJson(route('ujian.log', $session), ['event' => 'keluar_layar_penuh'])
        ->assertOk()->assertJson(['jumlah' => 2]);
    $this->postJson(route('ujian.log', $session), ['event' => 'hapus_log'])
        ->assertUnprocessable();

    expect($session->logs()->pluck('event')->all())->toBe(['pindah_tab', 'keluar_layar_penuh']);
});
