<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'subject_id', 'user_id', 'title', 'token', 'starts_at', 'ends_at',
    'duration_minutes', 'shuffle_questions', 'shuffle_options',
])]
class Exam extends Model
{
    /**
     * Huruf & angka yang tidak mirip (tanpa 0/O, 1/I/L).
     */
    public const TOKEN_CHARS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * Buat token 6 karakter yang belum dipakai ujian lain.
     */
    public static function generateToken(): string
    {
        do {
            $token = '';

            for ($i = 0; $i < 6; $i++) {
                $token .= self::TOKEN_CHARS[random_int(0, strlen(self::TOKEN_CHARS) - 1)];
            }
        } while (static::where('token', $token)->exists());

        return $token;
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class)->withPivot('position')->orderByPivot('position');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ExamSession::class);
    }
}
