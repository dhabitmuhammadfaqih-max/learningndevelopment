<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan Atasan untuk satu aspek pada satu OfficialEvaluation: teks
 * dan/atau satu file bukti (disk 'private').
 */
class OfficialEvaluationNote extends Model
{
    protected $fillable = ['official_evaluation_id', 'aspek', 'catatan', 'file_path', 'file_name'];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(OfficialEvaluation::class, 'official_evaluation_id');
    }
}
