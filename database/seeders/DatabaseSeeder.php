<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create(['name' => 'Admin', 'email' => 'admin@cbt.test', 'role' => 'admin']);
        $guru = User::factory()->create(['name' => 'Bu Rina', 'email' => 'guru@cbt.test', 'role' => 'guru']);

        foreach (['8A', '8B'] as $nama) {
            $kelas = Classroom::create(['name' => $nama]);
            User::factory(15)->create(['role' => 'siswa', 'classroom_id' => $kelas->id]);
        }

        $mapel = Subject::create(['name' => 'Informatika']);

        // 20 soal, masing-masing 4 opsi (A–D) dengan satu kunci jawaban
        $soal = Question::factory(20)->create(['subject_id' => $mapel->id, 'user_id' => $guru->id])
            ->each(function (Question $q) {
                $kunci = fake()->randomElement(['A', 'B', 'C', 'D']);
                foreach (['A', 'B', 'C', 'D'] as $label) {
                    $q->options()->create([
                        'label' => $label,
                        'body' => fake()->words(3, true),
                        'is_correct' => $label === $kunci,
                    ]);
                }
            });

        $ujian = Exam::create([
            'subject_id' => $mapel->id,
            'user_id' => $guru->id,
            'title' => 'Ulangan Harian Informatika',
            'token' => 'CBT8AB',
            'starts_at' => now(),
            'ends_at' => now()->addDays(7),
            'duration_minutes' => 60,
        ]);

        $ujian->questions()->attach(
            $soal->values()->mapWithKeys(fn (Question $q, int $i) => [$q->id => ['position' => $i + 1]])
        );
    }
}
