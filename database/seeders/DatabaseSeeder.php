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
     * Data demo. Semua akun memakai password: password (WAJIB diganti sebelum dipakai sungguhan).
     */
    public function run(): void
    {
        User::factory()->create(['name' => 'Admin', 'email' => 'admin@cbt.test', 'role' => 'admin']);
        $guru = User::factory()->create(['name' => 'Bu Rina', 'email' => 'guru@cbt.test', 'role' => 'guru']);

        // Kelas 8A: siswa01–siswa15, kelas 8B: siswa16–siswa30
        $nomor = 1;
        foreach (['8A', '8B'] as $nama) {
            $kelas = Classroom::create(['name' => $nama]);

            for ($i = 0; $i < 15; $i++, $nomor++) {
                User::factory()->create([
                    'email' => sprintf('siswa%02d@cbt.test', $nomor),
                    'role' => 'siswa',
                    'classroom_id' => $kelas->id,
                ]);
            }
        }

        $mapel = Subject::create(['name' => 'Informatika']);

        $soal = collect($this->soalInformatika())->map(function (array $s) use ($mapel, $guru) {
            $question = Question::create([
                'subject_id' => $mapel->id,
                'user_id' => $guru->id,
                'body' => $s[0],
            ]);

            foreach ($s[1] as $i => $teks) {
                $label = chr(65 + $i); // A, B, C, D
                $question->options()->create([
                    'label' => $label,
                    'body' => $teks,
                    'is_correct' => $label === $s[2],
                ]);
            }

            return $question;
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

    /**
     * @return list<array{0: string, 1: list<string>, 2: string}>
     */
    private function soalInformatika(): array
    {
        return [
            ['Perangkat keras yang berfungsi sebagai otak komputer adalah …', ['CPU', 'RAM', 'Harddisk', 'Monitor'], 'A'],
            ['Satuan data terkecil dalam komputer disebut …', ['Byte', 'Bit', 'Kilobyte', 'Megabyte'], 'B'],
            ['Contoh perangkat input adalah …', ['Printer', 'Speaker', 'Keyboard', 'Monitor'], 'C'],
            ['Kepanjangan dari URL adalah …', ['Uniform Resource Locator', 'Universal Real Link', 'Unified Resource Line', 'User Resource Locator'], 'A'],
            ['1 byte sama dengan … bit.', ['4', '8', '16', '32'], 'B'],
            ['Perangkat lunak untuk membuka halaman web disebut …', ['Compiler', 'Browser', 'Antivirus', 'Driver'], 'B'],
            ['Bilangan biner dari angka desimal 5 adalah …', ['100', '110', '101', '111'], 'C'],
            ['Langkah-langkah logis untuk menyelesaikan masalah disebut …', ['Algoritma', 'Variabel', 'Hardware', 'Database'], 'A'],
            ['Memori yang isinya hilang saat komputer dimatikan adalah …', ['ROM', 'SSD', 'Harddisk', 'RAM'], 'D'],
            ['Ekstensi file yang biasa dipakai untuk lembar kerja (spreadsheet) adalah …', ['.docx', '.xlsx', '.mp3', '.png'], 'B'],
        ];
    }
}
