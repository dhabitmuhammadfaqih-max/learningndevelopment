<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningPostTestAttempt extends Model
{
    protected $fillable = [
        'learning_training_id', 'user_id', 'score', 'correct_count', 'question_count',
        'answers', 'submitted_at',
    ];

    protected $casts = [
        'score' => 'integer',
        'correct_count' => 'integer',
        'question_count' => 'integer',
        'answers' => 'array',
        'submitted_at' => 'datetime',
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
