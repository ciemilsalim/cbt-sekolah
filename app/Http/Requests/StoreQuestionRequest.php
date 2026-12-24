<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQuestionRequest extends FormRequest
{
    public const LABELS = ['A', 'B', 'C', 'D', 'E'];

    /**
     * Hanya guru dan admin yang boleh mengelola soal.
     */
    public function authorize(): bool
    {
        return $this->user()->can('kelola-soal');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'subject_id' => ['required', 'exists:subjects,id'],
            'body' => ['required', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'max:2048'],
            'options.A' => ['required', 'string', 'max:1000'],
            'options.B' => ['required', 'string', 'max:1000'],
            'options.C' => ['required', 'string', 'max:1000'],
            'options.D' => ['required', 'string', 'max:1000'],
            'options.E' => ['nullable', 'string', 'max:1000', 'required_if:correct,E'],
            'correct' => ['required', Rule::in(self::LABELS)],
        ];
    }

    /**
     * Pesan error dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.required' => 'Pertanyaan wajib diisi.',
            'options.*.required' => 'Opsi ini wajib diisi.',
            'options.E.required_if' => 'Opsi E kosong, jadi tidak bisa jadi kunci.',
            'correct.required' => 'Pilih satu kunci jawaban.',
            'image.image' => 'File harus berupa gambar.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
        ];
    }
}
