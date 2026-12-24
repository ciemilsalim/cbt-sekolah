<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuestionRequest;
use App\Http\Requests\UpdateQuestionRequest;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class QuestionController extends Controller
{
    /**
     * Daftar soal (10 per halaman).
     */
    public function index(): Response
    {
        return Inertia::render('questions/index', [
            'questions' => Question::with('subject:id,name')
                ->withCount('options')
                ->latest()
                ->paginate(10),
        ]);
    }

    /**
     * Form tambah soal.
     */
    public function create(): Response
    {
        return Inertia::render('questions/create', [
            'subjects' => Subject::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Simpan soal baru beserta opsinya.
     */
    public function store(StoreQuestionRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $question = Question::create([
                'subject_id' => $request->validated('subject_id'),
                'user_id' => $request->user()->id,
                'body' => $request->validated('body'),
                'image_path' => $request->file('image')?->store('soal', 'public'),
            ]);

            $this->saveOptions($question, $request);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Soal tersimpan.']);

        return to_route('questions.index');
    }

    /**
     * Form ubah soal. Hanya di halaman guru kunci jawaban ditampilkan.
     */
    public function edit(Question $question): Response
    {
        $question->load('options');
        $question->options->each->makeVisible('is_correct');

        return Inertia::render('questions/edit', [
            'question' => $question,
            'subjects' => Subject::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Perbarui soal dan opsinya.
     */
    public function update(UpdateQuestionRequest $request, Question $question): RedirectResponse
    {
        DB::transaction(function () use ($request, $question) {
            $data = $request->safe()->only(['subject_id', 'body']);

            if ($request->hasFile('image')) {
                if ($question->image_path) {
                    Storage::disk('public')->delete($question->image_path);
                }

                $data['image_path'] = $request->file('image')->store('soal', 'public');
            }

            $question->update($data);

            $this->saveOptions($question, $request);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Perubahan disimpan.']);

        return to_route('questions.index');
    }

    /**
     * Hapus soal (opsi ikut terhapus lewat cascadeOnDelete).
     */
    public function destroy(Question $question): RedirectResponse
    {
        if ($question->image_path) {
            Storage::disk('public')->delete($question->image_path);
        }

        $question->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Soal dihapus.']);

        return to_route('questions.index');
    }

    /**
     * Simpan opsi A–E. Opsi kosong (mis. E) dihapus; tepat satu yang menjadi kunci.
     */
    private function saveOptions(Question $question, StoreQuestionRequest $request): void
    {
        foreach (StoreQuestionRequest::LABELS as $label) {
            $body = $request->validated("options.$label");

            if (blank($body)) {
                $question->options()->where('label', $label)->delete();

                continue;
            }

            $question->options()->updateOrCreate(
                ['label' => $label],
                ['body' => $body, 'is_correct' => $request->validated('correct') === $label],
            );
        }
    }
}
