<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuestionRequest;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use SplFileObject;

class QuestionImportController extends Controller
{
    /**
     * Kolom wajib di baris pertama file CSV.
     */
    public const HEADER = ['mapel', 'pertanyaan', 'a', 'b', 'c', 'd', 'e', 'kunci'];

    /**
     * Halaman upload file CSV.
     */
    public function create(): Response
    {
        return Inertia::render('questions/import', [
            'header' => self::HEADER,
        ]);
    }

    /**
     * Baca CSV, periksa semua baris, lalu simpan sekaligus.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:1024'],
        ], [
            'file.required' => 'Pilih file CSV dulu.',
            'file.mimes' => 'File harus berformat CSV.',
        ]);

        $file = new SplFileObject($request->file('file')->getRealPath());

        // Excel berbahasa Indonesia menyimpan CSV dengan titik koma (;).
        $firstLine = (string) $file->fgets();
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        $header = array_map(fn ($h) => strtolower(trim($h, " \t\n\r\0\x0B\u{FEFF}")), str_getcsv($firstLine, $delimiter));

        if ($header !== self::HEADER) {
            throw ValidationException::withMessages([
                'file' => 'Baris 1 harus berisi kolom: '.implode(', ', self::HEADER).'.',
            ]);
        }

        $subjects = Subject::pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [strtolower($name) => $id]);
        $rows = [];
        $errors = [];
        $line = 1;

        while (! $file->eof()) {
            $cells = $file->fgetcsv($delimiter);
            $line++;

            if ($cells === false || $cells === [null]) {
                continue; // baris kosong
            }

            $cells = array_slice(array_pad(array_map(fn ($c) => trim((string) $c), $cells), 8, ''), 0, 8);
            $row = array_combine(self::HEADER, $cells);
            $row['kunci'] = strtoupper($row['kunci']);

            $validator = Validator::make($row, [
                'mapel' => ['required', function ($attribute, $value, $fail) use ($subjects) {
                    if (! $subjects->has(strtolower($value))) {
                        $fail("mapel \"{$value}\" belum terdaftar");
                    }
                }],
                'pertanyaan' => ['required', 'max:5000'],
                'a' => ['required'], 'b' => ['required'], 'c' => ['required'], 'd' => ['required'],
                'kunci' => ['required', Rule::in(StoreQuestionRequest::LABELS)],
            ], [
                'kunci.in' => 'kunci ":input" tidak valid (A–E)',
                'required' => 'kolom :attribute kosong',
            ]);

            if ($row['kunci'] === 'E' && $row['e'] === '') {
                $validator->after(fn ($v) => $v->errors()->add('e', 'kunci E tetapi opsi E kosong'));
            }

            if ($validator->fails()) {
                $errors[] = "Baris {$line}: ".$validator->errors()->first();

                continue;
            }

            $rows[] = $row;
        }

        // Satu baris salah → tidak ada yang disimpan.
        if ($errors !== []) {
            throw ValidationException::withMessages(
                collect($errors)->mapWithKeys(fn ($m, $i) => ["rows.$i" => $m])->all()
            );
        }

        DB::transaction(function () use ($rows, $subjects, $request) {
            foreach ($rows as $row) {
                $question = Question::create([
                    'subject_id' => $subjects[strtolower($row['mapel'])],
                    'user_id' => $request->user()->id,
                    'body' => $row['pertanyaan'],
                ]);

                foreach (StoreQuestionRequest::LABELS as $label) {
                    $body = $row[strtolower($label)];

                    if ($body !== '') {
                        $question->options()->create([
                            'label' => $label,
                            'body' => $body,
                            'is_correct' => $row['kunci'] === $label,
                        ]);
                    }
                }
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => count($rows).' soal berhasil diimpor.']);

        return to_route('questions.index');
    }
}
