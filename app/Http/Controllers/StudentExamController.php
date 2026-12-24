<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Exam;
use App\Models\ExamLog;
use App\Models\ExamSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StudentExamController extends Controller
{
    /**
     * Halaman masukkan token.
     */
    public function create(): Response
    {
        return Inertia::render('ujian/token');
    }

    /**
     * Cek token, lalu buat (atau lanjutkan) sesi ujian siswa.
     */
    public function join(Request $request): RedirectResponse
    {
        $request->validate(['token' => ['required', 'string', 'size:6']]);

        $exam = Exam::where('token', $request->string('token')->upper()->value())->first();

        if (! $exam || now()->lt($exam->starts_at) || now()->gte($exam->ends_at)) {
            throw ValidationException::withMessages([
                'token' => 'Token tidak valid atau ujian sedang tidak berlangsung.',
            ]);
        }

        // Satu siswa satu sesi: kalau sudah ada, lanjutkan sesi yang sama.
        $session = ExamSession::firstOrCreate(
            ['exam_id' => $exam->id, 'user_id' => $request->user()->id],
            ['started_at' => now()], // jam server, bukan jam laptop siswa
        );

        // Satu akun, satu perangkat: perangkat pertama dapat "kunci" di cookie.
        $cookie = 'cbt_perangkat_'.$session->id;

        if ($session->device_token === null) {
            $session->update(['device_token' => Str::random(40)]);
            Cookie::queue($cookie, $session->device_token, 60 * 24);
        } elseif ($request->cookie($cookie) !== $session->device_token) {
            throw ValidationException::withMessages([
                'token' => 'Ujian ini sudah dibuka di perangkat lain. Hubungi pengawas.',
            ]);
        }

        return to_route('ujian.show', $session);
    }

    /**
     * Halaman mengerjakan soal.
     */
    public function show(Request $request, ExamSession $session): Response|RedirectResponse
    {
        $this->cekSiswa($request, $session);

        if ($session->isExpired()) {
            Inertia::flash('toast', ['type' => 'info', 'message' => 'Waktu ujian sudah selesai.']);

            return to_route('dashboard');
        }

        $exam = $session->exam;
        $acak = fn ($item) => crc32($session->id.'-'.$item->id); // urutan tetap per siswa

        $questions = $exam->questions()
            ->with('options:id,question_id,label,body') // tanpa is_correct
            ->get(['questions.id', 'body'])
            ->when($exam->shuffle_questions, fn ($q) => $q->sortBy($acak)->values())
            ->map(fn ($q) => [
                'id' => $q->id,
                'body' => $q->body,
                'options' => $exam->shuffle_options
                    ? $q->options->sortBy($acak)->values()
                    : $q->options,
            ]);

        return Inertia::render('ujian/show', [
            'session' => ['id' => $session->id, 'exam' => $exam->title],
            'questions' => $questions,
            'answers' => $session->answers()
                ->get(['question_id', 'option_id', 'is_doubtful'])
                ->keyBy('question_id'),
            'remaining' => (int) now()->diffInSeconds($session->deadline(), true),
            'pelanggaran' => $session->logs()->count(),
        ]);
    }

    /**
     * Simpan pilihan jawaban dan tanda ragu-ragu.
     */
    public function answer(Request $request, ExamSession $session): JsonResponse
    {
        $this->cekSiswa($request, $session);
        abort_if($session->isExpired(), 403, 'Waktu ujian sudah habis.');

        $data = $request->validate([
            'question_id' => [
                'required',
                Rule::in($session->exam->questions()->pluck('questions.id')),
            ],
            'option_id' => [
                'nullable',
                Rule::exists('options', 'id')->where('question_id', $request->integer('question_id')),
            ],
            'is_doubtful' => ['boolean'],
        ]);

        $answer = Answer::updateOrCreate(
            ['exam_session_id' => $session->id, 'question_id' => $data['question_id']],
            [
                'option_id' => $data['option_id'] ?? null,
                'is_doubtful' => $request->boolean('is_doubtful'),
            ],
        );

        // Balasan JSON untuk useHttp: kapan tersimpan + sisa waktu versi server
        return response()->json([
            'saved_at' => $answer->updated_at->toIso8601String(),
            'remaining' => (int) now()->diffInSeconds($session->deadline(), true),
        ]);
    }

    /**
     * Catat siswa pindah tab atau keluar dari layar penuh.
     */
    public function log(Request $request, ExamSession $session): JsonResponse
    {
        $this->cekSiswa($request, $session);
        abort_if($session->isExpired(), 403, 'Waktu ujian sudah habis.');

        $data = $request->validate(['event' => ['required', Rule::in(ExamLog::EVENTS)]]);
        $session->logs()->create($data);

        return response()->json(['jumlah' => $session->logs()->count()]);
    }

    /**
     * Siswa menekan tombol Selesai.
     */
    public function submit(Request $request, ExamSession $session): RedirectResponse
    {
        $this->cekSiswa($request, $session);

        $session->update(['submitted_at' => $session->submitted_at ?? now()]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jawaban sudah dikirim.']);

        return to_route('dashboard');
    }

    /**
     * Sesi harus milik siswa ini DAN dibuka dari perangkat yang sama.
     */
    private function cekSiswa(Request $request, ExamSession $session): void
    {
        abort_unless($session->user_id === $request->user()->id, 403);
        abort_unless(
            $request->cookie('cbt_perangkat_'.$session->id) === $session->device_token,
            403,
            'Sesi ujian ini terbuka di perangkat lain.',
        );
    }
}
