<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    use HasFactory;

    protected $fillable = [
        'quiz_id',
        'type',
        'question_text',
        'points',
        'order',
        'explanation',
        'difficulty',
    ];

    protected $casts = [
        'points' => 'integer',
        'order' => 'integer',
        'difficulty' => 'string',
    ];

    // Relations
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class)->orderBy('order');
    }

    public function userAnswers(): HasMany
    {
        return $this->hasMany(UserAnswer::class, 'question_id');
    }

    // Validation selon type
    public function getValidationRules(): array
    {
        return match ($this->type) {
            'single' => ['required', 'exists:answers,id,question_id,'.$this->id],
            'multiple' => ['required', 'array', 'min:1'],
            'boolean' => ['required', 'boolean'],
            'text' => ['required', 'string', 'max:1000'],
            default => ['required'],
        };
    }
}
