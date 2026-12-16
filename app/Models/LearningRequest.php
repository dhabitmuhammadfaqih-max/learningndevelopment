<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningRequest extends Model
{
    public const TYPE_INTERNAL = 'internal';
    public const TYPE_EXTERNAL = 'external';
    public const STATUS_SUBMITTED = 'diajukan';
    public const STATUS_PENDING = 'menunggu';
    public const STATUS_APPROVED = 'disetujui';
    public const STATUS_REJECTED = 'ditolak';
    public const STATUS_CANCELLED = 'dibatalkan';
    public const STATUS_PRESENT = 'hadir';
    public const STATUS_ABSENT = 'tidak_hadir';

    // Status yang masih memakai slot kuota.
    public const STATUSES_OCCUPYING_QUOTA = [self::STATUS_APPROVED, self::STATUS_PRESENT];

    protected $fillable = [
        'training_id', 'type', 'is_registration', 'candidate_name', 'proposer_id', 'proposer_nik',
        'training_title', 'proposal_note', 'proposed_start_date', 'proposed_start_time', 'proposed_end_date', 'proposed_end_time', 'unit_kerja',
        'estimated_price', 'status', 'decision_note', 'decided_by', 'decided_at', 'attended_at', 'attendance_note', 'attendance_marked_by', 'last_reminder_at',
    ];

    protected $casts = [
        'is_registration' => 'boolean',
        'proposed_start_date' => 'date',
        'proposed_end_date' => 'date',
        'proposed_start_time' => 'datetime:H:i',
        'proposed_end_time' => 'datetime:H:i',
        'estimated_price' => 'integer',
        'decided_at' => 'datetime',
        'attended_at' => 'datetime',
        'last_reminder_at' => 'datetime',
    ];

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_SUBMITTED => 'Diajukan',
            self::STATUS_PENDING => 'Menunggu HRD',
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_CANCELLED => 'Dibatalkan',
            self::STATUS_PRESENT => 'Hadir',
            self::STATUS_ABSENT => 'Tidak Hadir',
            default => ucfirst((string) $this->status),
        };
    }

    public function training()
    {
        return $this->belongsTo(LearningTraining::class, 'training_id');
    }

    public function proposer()
    {
        return $this->belongsTo(User::class, 'proposer_id');
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function trainingEvaluation()
    {
        return $this->hasOne(LearningEvaluation::class, 'learning_request_id');
    }
}
