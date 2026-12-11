<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningPostTestQuestion extends Model
{
    protected $fillable = [
        'learning_training_id', 'question', 'option_a', 'option_b', 'option_c', 'option_d',
        'correct_option', 'position',
    ];

    protected $casts = [
        'position' => 'integer',
    ];

    public function training()
    {
        return $this->belongsTo(LearningTraining::class, 'learning_training_id');
    }

    /** Peta opsi => teks, dipakai form peserta & halaman HRD. */
    public function options(): array
    {
        return [
            'a' => $this->option_a,
            'b' => $this->option_b,
            'c' => $this->option_c,
            'd' => $this->option_d,
        ];
    }
}
