<?php

use App\Models\Exam;
use App\Models\User;

test('data demo bisa di-seed dan ujian contoh siap dipakai', function () {
    $this->seed();

    expect(User::where('role', 'siswa')->count())->toBe(30)
        ->and(User::where('email', 'siswa01@cbt.test')->value('role'))->toBe('siswa')
        ->and(Exam::where('token', 'CBT8AB')->first()->questions()->count())->toBe(10);
});
