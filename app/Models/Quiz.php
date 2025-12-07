<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Quiz extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, LogsActivity, \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'formation_id',
        'title',
        'description',
        'passing_score',
        'time_limit_minutes',
        'attempts_allowed',
        'shuffle_questions',
        'shuffle_answers',
        'show_results_immediately',
        'published_at',
    ];

    protected $casts = [
        'passing_score' => 'integer',
        'time_limit_minutes' => 'integer',
        'attempts_allowed' => 'integer',
        'shuffle_questions' => 'boolean',
        'shuffle_answers' => 'boolean',
        'show_results_immediately' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'description', 'passing_score', 'time_limit', 'attempts_allowed', 'shuffle_questions', 'shuffle_answers', 'show_results_immediately', 'published_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    // Relations
    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('order');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    // Scopes
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at');
    }

    public function scopeByFormation(Builder $query, int $formationId): Builder
    {
        return $query->where('formation_id', $formationId);
    }

    // Accessors
    public function getQuestionsCountAttribute(): int
    {
        return $this->questions()->count();
    }

    public function getAttemptsCountAttribute(): int
    {
        return $this->attempts()->count();
    }

    public function getAverageScoreAttribute(): float
    {
        $attempts = $this->attempts()->whereNotNull('completed_at')->get();
        if ($attempts->isEmpty()) {
            return 0.0;
        }

        return $attempts->avg('score');
    }
}
