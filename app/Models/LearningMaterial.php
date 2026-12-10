<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningMaterial extends Model
{
    protected $fillable = [
        'learning_training_id', 'title', 'type', 'file_path', 'file_name', 'url', 'created_by',
    ];

    public function training()
    {
        return $this->belongsTo(LearningTraining::class, 'learning_training_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isLink(): bool
    {
        return $this->type === 'link';
    }
}
