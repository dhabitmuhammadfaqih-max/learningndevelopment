<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Form EVALUASI PELATIHAN (FRM.HRD.01.13) yang diisi peserta setelah
 * mengikuti training, lalu dilengkapi atasan penilainya (users.supervisor_id).
 *
 * Status tidak disimpan sebagai kolom sendiri supaya tidak bisa berbeda dari
 * kenyataan: form dianggap selesai kalau atasan sudah menyimpan bagiannya.
 */
class LearningEvaluation extends Model
{
    public const STATUS_PENDING = 'menunggu_atasan';
    public const STATUS_DONE = 'selesai';

    /** Pilihan "Dievaluasi oleh" - urutan dan teks sama dengan form cetak. */
    public const CHOICES = [
        'belum_sesuai_materi' => 'Belum dapat melaksanakan tugas sesuai materi',
        'dipantau_ketat' => 'Dapat melaksanakan tugas namun harus dipantau ketat',
        'tanpa_pantauan_ketat' => 'Dapat melaksanakan tugas tanpa di pantau ketat',
        'memberi_training' => 'Dapat memberikan training terkait dengan aktivitas',
        'training_dan_improvement' => 'Dapat memberikan training & kontribusi improvement',
    ];

    public const MAX_WORK_PLANS = 10;

    protected $fillable = [
        'learning_training_id', 'learning_request_id', 'participant_id', 'supervisor_id',
        'training_goal', 'work_plans', 'creative_idea',
        'review_date', 'evaluation_codes', 'supervisor_comment',
        'participant_submitted_at', 'supervisor_submitted_at', 'reopened_at', 'reopened_by',
    ];

    protected $casts = [
        'work_plans' => 'array',
        'evaluation_codes' => 'array',
        'review_date' => 'date',
        'participant_submitted_at' => 'datetime',
        'supervisor_submitted_at' => 'datetime',
        'reopened_at' => 'datetime',
    ];

    public function training()
    {
        return $this->belongsTo(LearningTraining::class, 'learning_training_id');
    }

    public function learningRequest()
    {
        return $this->belongsTo(LearningRequest::class, 'learning_request_id');
    }

    public function participant()
    {
        return $this->belongsTo(User::class, 'participant_id');
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function reopenedBy()
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }

    /**
     * Batas pengembalian form: 6 bulan setelah tanggal pelaksanaan training.
     * Selalu dihitung dari training (bukan disimpan) supaya ikut berubah kalau
     * HRD memperbaiki tanggalnya. 31 Agustus + 6 bulan = 28/29 Februari.
     */
    public static function dueDateFor(?LearningTraining $training): ?Carbon
    {
        if (! $training || ! $training->start_date) {
            return null;
        }

        return $training->start_date->copy()->addMonthsNoOverflow(6);
    }

    public function dueDate(): ?Carbon
    {
        return self::dueDateFor($this->training ?? $this->training()->first());
    }

    public function isDone(): bool
    {
        return $this->supervisor_submitted_at !== null;
    }

    public function isReopened(): bool
    {
        return $this->reopened_at !== null;
    }

    public function status(): string
    {
        return $this->isDone() ? self::STATUS_DONE : self::STATUS_PENDING;
    }

    public function statusLabel(): string
    {
        return match ($this->status()) {
            self::STATUS_DONE => 'Selesai',
            default => 'Menunggu atasan',
        };
    }

    /** Baris rencana kerja + realisasi, selalu 10 slot siap tampil. */
    public function workPlanRows(): array
    {
        $rows = collect($this->work_plans ?? [])
            ->map(fn ($row) => [
                'plan' => (string) ($row['plan'] ?? ''),
                'target_date' => (string) ($row['target_date'] ?? ''),
                'realization' => (string) ($row['realization'] ?? ''),
            ])
            ->values()
            ->all();

        return array_pad($rows, self::MAX_WORK_PLANS, ['plan' => '', 'realization' => '']);
    }

    /** Baris tersimpan apa adanya (tanpa padding 10 slot). */
    public function workPlansArray(): array
    {
        return collect($this->work_plans ?? [])
            ->map(fn ($row) => [
                'plan' => (string) ($row['plan'] ?? ''),
                'target_date' => (string) ($row['target_date'] ?? ''),
                'realization' => (string) ($row['realization'] ?? ''),
            ])
            ->values()
            ->all();
    }

    /** Label pilihan terpilih, urut sesuai form. */
    public function choiceLabels(): array
    {
        $codes = $this->evaluation_codes ?? [];

        return collect(self::CHOICES)
            ->filter(fn ($label, $code) => in_array($code, $codes, true))
            ->values()
            ->all();
    }
}
