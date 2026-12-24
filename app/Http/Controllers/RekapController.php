<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapController extends Controller
{
    /**
     * Rekap nilai satu ujian, per kelas.
     */
    public function show(Request $request, Exam $exam): Response
    {
        $kelas = Classroom::orderBy('name')->get(['id', 'name']);
        $pilih = $request->integer('kelas') ?: $kelas->first()?->id;

        return Inertia::render('exams/rekap', [
            'exam' => $exam->only(['id', 'title']),
            'kelas' => $kelas,
            'pilih' => $pilih,
            'baris' => $this->baris($exam, $pilih),
        ]);
    }

    /**
     * Unduh rekap sebagai CSV yang langsung bisa dibuka di Excel.
     */
    public function export(Request $request, Exam $exam): StreamedResponse
    {
        $baris = $this->baris($exam, $request->integer('kelas') ?: null);

        return response()->streamDownload(function () use ($baris) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\u{FEFF}"); // BOM: supaya Excel membaca huruf dengan benar
            $tulis = fn (array $kolom) => fputcsv($file, $kolom, ';', '"', '');

            $tulis(['Nama', 'Status', 'Nilai', 'Pelanggaran']);
            foreach ($baris as $b) {
                $tulis([$b['nama'], $b['status'], $b['nilai'], $b['pelanggaran']]);
            }

            fclose($file);
        }, Str::slug($exam->title).'-rekap.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Lepas kunci perangkat, misalnya HP siswa mati di tengah ujian.
     */
    public function reset(ExamSession $session): RedirectResponse
    {
        $session->update(['device_token' => null]);
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Perangkat direset. Siswa bisa masuk lagi dengan token.',
        ]);

        return back();
    }

    /**
     * Satu baris per siswa di kelas itu, termasuk yang belum ikut.
     */
    private function baris(Exam $exam, ?int $kelas): Collection
    {
        $sesi = $exam->sessions()->withCount('logs')->get()->keyBy('user_id');

        return User::where('role', 'siswa')
            ->when($kelas, fn ($q) => $q->where('classroom_id', $kelas))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(function (User $siswa) use ($sesi) {
                $s = $sesi->get($siswa->id);

                return [
                    'session_id' => $s?->id,
                    'nama' => $siswa->name,
                    'status' => match (true) {
                        $s === null => 'Belum ikut',
                        $s->submitted_at !== null => 'Selesai',
                        default => 'Mengerjakan',
                    },
                    'nilai' => $s?->score,
                    'pelanggaran' => $s?->logs_count ?? 0,
                    'terkunci' => $s?->device_token !== null && $s?->submitted_at === null,
                ];
            });
    }
}
