<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAnswer extends Model
{
    use HasFactory;

    protected static function booted()
    {
        static::observe(\App\Observers\UserAnswerObserver::class);
    }

    protected $fillable = [
        'attempt_id',
        'question_id',
        'answer_id',
        'answer_text',
        'is_correct',
        'points_awarded',
        'feedback',
    ];

    protected $casts = [
        'answer_id' => 'integer',
        'is_correct' => 'boolean',
        'points_awarded' => 'float',
    ];

    // Relations
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(QuizAttempt::class, 'attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function answer(): BelongsTo
    {
        return $this->belongsTo(Answer::class)->withDefault();
    }
}
