<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningFeedback extends Model
{
    protected $table = 'learning_feedbacks';

    protected $fillable = [
        'learning_training_id', 'user_id', 'rating_material', 'rating_trainer', 'comment',
    ];

    protected $casts = [
        'rating_material' => 'integer',
        'rating_trainer' => 'integer',
    ];

    public function training()
    {
        return $this->belongsTo(LearningTraining::class, 'learning_training_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
