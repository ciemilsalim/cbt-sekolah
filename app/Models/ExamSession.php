<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['exam_id', 'user_id', 'device_token', 'started_at', 'submitted_at', 'score'])]
#[Hidden(['device_token'])]
class ExamSession extends Model
{
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score' => 'decimal:2',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ExamLog::class);
    }

    /**
     * Batas waktu siswa ini, dihitung dari jam server:
     * waktu mulai + durasi, tetapi tidak boleh melewati jadwal selesai ujian.
     */
    public function deadline(): CarbonInterface
    {
        $batas = $this->started_at->copy()->addMinutes($this->exam->duration_minutes);

        return $batas->min($this->exam->ends_at);
    }

    public function isExpired(): bool
    {
        return $this->submitted_at !== null || now()->greaterThanOrEqualTo($this->deadline());
    }

    /**
     * Nilai 0-100: jumlah jawaban benar dibagi jumlah soal ujian.
     */
    public function hitungNilai(): float
    {
        $jumlahSoal = $this->exam->questions()->count();

        if ($jumlahSoal === 0) {
            return 0;
        }

        $benar = $this->answers()
            ->whereHas('option', fn ($q) => $q->where('is_correct', true))
            ->count();

        return round($benar / $jumlahSoal * 100, 2);
    }

    /**
     * Tutup sesi dan simpan nilainya (dipakai tombol Selesai dan ujian:tutup).
     */
    public function selesaikan(CarbonInterface $waktu): void
    {
        $this->update([
            'submitted_at' => $this->submitted_at ?? $waktu,
            'score' => $this->hitungNilai(),
        ]);
    }
}
