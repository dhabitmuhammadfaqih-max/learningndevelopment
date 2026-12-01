<?php

namespace App\Models;

use App\Support\ActivePeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Permintaan mengubah tanggapan penilaian (rekomendasi, catatan, teguran)
 * milik Penilai atau Atasan Penilai. Perubahan TIDAK langsung disimpan:
 * isinya ditampung di new_values dan baru diterapkan ke baris aslinya
 * setelah HRD menyetujui (lihat approve()).
 *
 * Empat jenis (type):
 * - penilai_pegawai  -> Evaluation               (Penilai langsung, pegawai)
 * - atasan_pegawai   -> SupervisorFeedback       (Atasan Penilai, pegawai)
 * - penilai_pejabat  -> OfficialEvaluation       (atasan yang menilai pejabat)
 * - atasan_pejabat   -> OfficialSupervisorFeedback (Atasan Penilai pejabat)
 */
class EvaluationEditRequest extends Model
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    /**
     * model        : kelas baris yang diubah
     * owner        : kolom pemilik tanggapan (yang boleh mengajukan)
     * subject      : kolom pegawai/pejabat yang dinilai
     * recs         : kelas pemilik konstanta RECOMMENDATIONS
     * teguran      : apakah baris ini punya kolom teguran
     * subject_kind : 'pegawai' | 'pejabat'
     */
    public const TYPES = [
        'penilai_pegawai' => [
            'label' => 'Penilaian Penilai',
            'model' => Evaluation::class,
            'owner' => 'official_id',
            'subject' => 'employee_id',
            'recs' => Evaluation::class,
            'teguran' => true,
            'subject_kind' => 'pegawai',
        ],
        'atasan_pegawai' => [
            'label' => 'Tanggapan Atasan Penilai',
            'model' => SupervisorFeedback::class,
            'owner' => 'supervisor_id',
            'subject' => 'employee_id',
            'recs' => Evaluation::class,
            'teguran' => false,
            'subject_kind' => 'pegawai',
        ],
        'penilai_pejabat' => [
            'label' => 'Penilaian Penilai',
            'model' => OfficialEvaluation::class,
            'owner' => 'supervisor_id',
            'subject' => 'official_id',
            'recs' => OfficialEvaluation::class,
            'teguran' => true,
            'subject_kind' => 'pejabat',
        ],
        'atasan_pejabat' => [
            'label' => 'Tanggapan Atasan Penilai',
            'model' => OfficialSupervisorFeedback::class,
            'owner' => 'supervisor_id',
            'subject' => 'official_id',
            'recs' => OfficialEvaluation::class,
            'teguran' => false,
            'subject_kind' => 'pejabat',
        ],
    ];

    public const FIELD_LABELS = [
        'feedback'             => 'Catatan / Tanggapan',
        'teguran'              => 'Teguran',
        'recommendation'       => 'Rekomendasi',
        'kenaikan_gaji_amount' => 'Kenaikan Gaji',
        'promosi_keterangan'   => 'Keterangan Promosi',
        'demosi_keterangan'    => 'Keterangan Demosi',
        'mutasi_keterangan'    => 'Keterangan Mutasi',
    ];

    protected $fillable = [
        'type', 'target_id', 'requested_by', 'subject_id', 'tahun', 'alasan',
        'old_values', 'new_values', 'status', 'decided_by', 'decided_at', 'decision_note',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'decided_at' => 'datetime',
    ];

    public static function config(string $type): ?array
    {
        return self::TYPES[$type] ?? null;
    }

    /** Kolom yang boleh diubah lewat permintaan ini, per type. */
    public static function fieldsFor(string $type): array
    {
        $fields = ['feedback', 'recommendation', 'kenaikan_gaji_amount',
            'promosi_keterangan', 'demosi_keterangan', 'mutasi_keterangan'];

        if (self::TYPES[$type]['teguran'] ?? false) {
            array_splice($fields, 1, 0, ['teguran']);
        }

        return $fields;
    }

    /**
     * Baris tanggapan tahun berjalan milik $userId untuk $subjectId, atau
     * null kalau akun ini bukan pemiliknya (dipakai sebagai otorisasi).
     */
    public static function resolveTarget(string $type, int $subjectId, int $userId): ?Model
    {
        $cfg = self::config($type);
        if (! $cfg) {
            return null;
        }

        $class = $cfg['model'];

        return $class::where($cfg['subject'], $subjectId)
            ->where($cfg['owner'], $userId)
            ->where('tahun', ActivePeriod::year())
            ->latest('id')
            ->first();
    }

    public static function pendingFor(string $type, int $targetId): ?self
    {
        return self::where('type', $type)
            ->where('target_id', $targetId)
            ->where('status', self::STATUS_PENDING)
            ->latest('id')
            ->first();
    }

    /** Nilai kolom-kolom yang boleh diubah dari baris $target, sudah dinormalkan. */
    public static function snapshot(Model $target, string $type): array
    {
        $out = [];
        foreach (self::fieldsFor($type) as $field) {
            $out[$field] = self::normalize($field, $target->{$field});
        }

        return $out;
    }

    public static function normalize(string $field, mixed $value): mixed
    {
        if ($field === 'kenaikan_gaji_amount') {
            return ($value === null || $value === '') ? null : (int) $value;
        }

        if ($field === 'recommendation') {
            $value = trim((string) $value);

            return $value === '' ? 'tidak_ada' : $value;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /** Daftar field yang nilainya berbeda antara $old dan $new. */
    public static function changedFields(array $old, array $new): array
    {
        $changed = [];
        foreach ($new as $field => $value) {
            if (($old[$field] ?? null) !== $value) {
                $changed[] = $field;
            }
        }

        return $changed;
    }

    /** Teks yang enak dibaca untuk satu nilai (dipakai tampilan HRD). */
    public function display(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        if ($field === 'kenaikan_gaji_amount') {
            return 'Rp ' . number_format((int) $value, 0, ',', '.');
        }

        if ($field === 'recommendation') {
            $recs = (self::TYPES[$this->type]['recs'])::RECOMMENDATIONS;
            $labels = [];
            foreach (explode(',', (string) $value) as $code) {
                $code = trim($code);
                if ($code === '' || $code === 'tidak_ada') {
                    continue;
                }
                $labels[] = $recs[$code] ?? $code;
            }

            return $labels ? implode(', ', $labels) : 'Tidak ada rekomendasi';
        }

        return (string) $value;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type]['label'] ?? $this->type;
    }

    public function subjectKind(): string
    {
        return self::TYPES[$this->type]['subject_kind'] ?? 'pegawai';
    }

    public function target(): ?Model
    {
        $cfg = self::config($this->type);

        return $cfg ? $cfg['model']::find($this->target_id) : null;
    }

    /** Apakah HRD sudah menandatangani penilaian utama orang ini untuk tahun tsb. */
    public function hrdSudahTandaTangan(): bool
    {
        if ($this->subjectKind() === 'pegawai') {
            return Evaluation::where('employee_id', $this->subject_id)
                ->where('tahun', $this->tahun)
                ->whereNotNull('hrd_signature')
                ->exists();
        }

        return OfficialEvaluation::where('official_id', $this->subject_id)
            ->where('tahun', $this->tahun)
            ->whereNotNull('hrd_signature')
            ->exists();
    }

    /**
     * HRD menyetujui: terapkan new_values ke baris aslinya, lalu tandai
     * disetujui. Atomik - kalau salah satu gagal, dua-duanya batal.
     */
    public function approve(User $hrd, ?string $note = null): void
    {
        DB::transaction(function () use ($hrd, $note) {
            $fresh = self::whereKey($this->getKey())->lockForUpdate()->first();

            if (! $fresh || $fresh->status !== self::STATUS_PENDING) {
                throw new RuntimeException('Permintaan ini sudah diproses.');
            }

            $target = $fresh->target();
            if (! $target) {
                throw new RuntimeException('Data penilaian yang mau diubah sudah tidak ada.');
            }

            $allowed = self::fieldsFor($fresh->type);
            $changes = array_intersect_key($fresh->new_values, array_flip($allowed));

            $target->forceFill($changes)->save();

            $fresh->update([
                'status'        => self::STATUS_APPROVED,
                'decided_by'    => $hrd->id,
                'decided_at'    => now(),
                'decision_note' => $note,
            ]);
        });

        $this->refresh();
    }

    public function reject(User $hrd, ?string $note = null): void
    {
        $updated = self::whereKey($this->getKey())
            ->where('status', self::STATUS_PENDING)
            ->update([
                'status'        => self::STATUS_REJECTED,
                'decided_by'    => $hrd->id,
                'decided_at'    => now(),
                'decision_note' => $note,
                'updated_at'    => now(),
            ]);

        if (! $updated) {
            throw new RuntimeException('Permintaan ini sudah diproses.');
        }

        $this->refresh();
    }

    public function subject()
    {
        return $this->belongsTo(User::class, 'subject_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }
}
