<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class QuizAttempt extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, LogsActivity, \OwenIt\Auditing\Auditable;

    const STATUS_IN_PROGRESS = 'in_progress';

    const STATUS_COMPLETED = 'completed';

    const STATUS_ABANDONED = 'abandoned';

    protected $fillable = [
        'user_id',
        'quiz_id',
        'score',
        'passed',
        'started_at',
        'completed_at',
        'time_spent_seconds',
        'status',
        'attempt_number',
    ];

    protected $casts = [
        'score' => 'float',
        'passed' => 'boolean',
        'time_spent_seconds' => 'integer',
        'attempt_number' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::saving(function ($attempt) {
            if ($attempt->quiz) {
                $attempt->passed = $attempt->score >= $attempt->quiz->passing_score;
            }
        });
    }

    // Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(UserAnswer::class, 'attempt_id');
    }

    public function userAnswers(): HasMany
    {
        return $this->hasMany(UserAnswer::class, 'attempt_id');
    }

    // Scopes
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeAbandoned(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ABANDONED);
    }

    public function scopeInProgress(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }

    // Accessors
    public function getScorePercentageAttribute(): float
    {
        $totalPoints = $this->quiz->questions->sum('points');

        return $totalPoints > 0 ? ($this->score / $totalPoints) * 100 : 0;
    }

    public function getIsPassedAttribute(): bool
    {
        return $this->passed;
    }

    public function getStatusAttribute(): string
    {
        return $this->attributes['status'] ?? self::STATUS_IN_PROGRESS;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['score', 'passed', 'status', 'time_spent_seconds'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
