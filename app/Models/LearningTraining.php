<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LearningTraining extends Model
{
    use HasFactory;

    protected $fillable = [
        'created_by', 'type', 'title', 'description', 'participants_text', 'training_material', 'planned_year', 'planned_month', 'import_year', 'start_date', 'start_time', 'end_date', 'end_time',
        'location', 'trainer', 'quota', 'visibility_type', 'visibility_department', 'visibility_departments', 'is_draft',
        'cancelled_at', 'cancel_reason',
    ];

    protected $casts = [
        'planned_year' => 'integer',
        'planned_month' => 'integer',
        'import_year' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'visibility_departments' => 'array',
        'quota' => 'integer',
        'is_draft' => 'boolean',
        'cancelled_at' => 'datetime',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function requests()
    {
        return $this->hasMany(LearningRequest::class, 'training_id');
    }

    public function targetUsers()
    {
        return $this->belongsToMany(User::class, 'learning_training_user');
    }

    public function materials()
    {
        return $this->hasMany(LearningMaterial::class, 'learning_training_id');
    }

    public function feedbacks()
    {
        return $this->hasMany(LearningFeedback::class, 'learning_training_id');
    }

    public function evaluations()
    {
        return $this->hasMany(LearningEvaluation::class, 'learning_training_id');
    }

    public function postTestQuestions()
    {
        return $this->hasMany(LearningPostTestQuestion::class, 'learning_training_id')->orderBy('position')->orderBy('id');
    }

    public function postTestAttempts()
    {
        return $this->hasMany(LearningPostTestAttempt::class, 'learning_training_id');
    }

    /** Tanggal pasti sudah diumumkan HRD? Kalau false berarti baru tahun + bulan. */
    public function hasFixedDate(): bool
    {
        return $this->start_date !== null && $this->planned_month === null;
    }

    /** Label tanggal: "12 Agu 2026" kalau sudah pasti, "Agustus 2026" kalau menyusul. */
    public function dateLabel(): string
    {
        if (! $this->start_date) {
            return 'Belum ditentukan';
        }

        return $this->start_date->translatedFormat($this->hasFixedDate() ? 'd M Y' : 'F Y');
    }

    /** Training sudah selesai (tanggal akhir/awal sudah lewat) - post test dibuka. */
    public function hasEnded(): bool
    {
        if (! $this->hasFixedDate()) {
            return false;
        }

        $end = $this->end_date ?? $this->start_date;

        return $end ? $end->copy()->endOfDay()->isPast() : false;
    }

    /** Jumlah peserta yang sudah memakai slot kuota (approved/hadir). */
    public function approvedParticipantCount(): int
    {
        return $this->requests()
            ->where('is_registration', true)
            ->whereIn('status', LearningRequest::STATUSES_OCCUPYING_QUOTA)
            ->count();
    }

    /** Sisa kuota; null kalau training tidak membatasi kuota. */
    public function remainingQuota(): ?int
    {
        if (! $this->quota) {
            return null;
        }

        return max(0, $this->quota - $this->approvedParticipantCount());
    }

    /** Pendaftaran ditutup kalau training dibatalkan, kuota penuh, tanggal belum ditetapkan, atau sudah dimulai. */
    public function isRegistrationOpen(): bool
    {
        if ($this->is_draft || $this->cancelled_at) {
            return false;
        }

        // Tanggal pasti harus sudah diumumkan HRD sebelum peserta boleh mendaftar.
        if (! $this->hasFixedDate()) {
            return false;
        }

        if ($this->start_date->lt(now()->startOfDay())) {
            return false;
        }

        return $this->remainingQuota() !== 0;
    }

    public function scopeVisibleTo($query, User $user)
    {
        return $query->where(function ($query) use ($user) {
            $query->where('visibility_type', 'all')
                ->orWhere(fn ($query) => $query
                    ->where('visibility_type', 'department')
                    ->whereJsonContains('visibility_departments', $user->departemen))
                ->orWhere(fn ($query) => $query
                    ->where('visibility_type', 'person')
                    ->whereHas('targetUsers', fn ($query) => $query->where('users.id', $user->id)));
        });
    }

    public function isVisibleTo(User $user): bool
    {
        return match ($this->visibility_type) {
            'person' => $this->targetUsers()->whereKey($user->id)->exists(),
            'department' => is_array($this->visibility_departments)
                && in_array($user->departemen, $this->visibility_departments, true),
            default => true,
        };
    }
}
