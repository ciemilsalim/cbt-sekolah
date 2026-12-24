<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExamRequest;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ExamController extends Controller
{
    /**
     * Daftar ujian beserta tokennya.
     */
    public function index(): Response
    {
        return Inertia::render('exams/index', [
            'exams' => Exam::with('subject:id,name')
                ->withCount('questions')
                ->latest('starts_at')
                ->get(),
        ]);
    }

    /**
     * Form buat ujian.
     */
    public function create(): Response
    {
        return Inertia::render('exams/create', [
            'subjects' => Subject::orderBy('name')->get(['id', 'name']),
            'questions' => Question::latest()->get(['id', 'subject_id', 'body']),
        ]);
    }

    /**
     * Simpan ujian, buat token, dan urutkan soal.
     */
    public function store(StoreExamRequest $request): RedirectResponse
    {
        $exam = DB::transaction(function () use ($request) {
            $exam = Exam::create([
                ...$request->safe()->only(['title', 'subject_id', 'starts_at', 'ends_at', 'duration_minutes']),
                'user_id' => $request->user()->id,
                'token' => Exam::generateToken(),
                'shuffle_questions' => $request->boolean('shuffle_questions'),
                'shuffle_options' => $request->boolean('shuffle_options'),
            ]);

            // Urutan soal mengikuti urutan centang: 1, 2, 3, ...
            $exam->questions()->sync(
                collect($request->validated('question_ids'))
                    ->values()
                    ->mapWithKeys(fn ($id, $i) => [$id => ['position' => $i + 1]])
            );

            return $exam;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "Ujian dibuat. Token: {$exam->token}"]);

        return to_route('exams.index');
    }
}
