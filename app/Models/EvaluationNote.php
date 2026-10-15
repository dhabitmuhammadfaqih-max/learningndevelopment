<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan penilai untuk satu aspek pada satu Evaluation: teks dan/atau
 * satu file bukti (disk 'private'). Lihat OfficialController::saveEvaluationNotes().
 */
class EvaluationNote extends Model
{
    protected $fillable = ['evaluation_id', 'aspek', 'catatan', 'file_path', 'file_name'];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }
}
