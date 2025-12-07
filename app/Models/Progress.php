<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Progress extends Model implements Auditable
{
    use LogsActivity;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'completion_percentage',
        'chapters_completed',
        'quizzes_completed',
        'documents_viewed',
        'total_time_spent_seconds',
        'last_activity_at',
        'status',
        'started_at',
        'completed_at',
        'average_quiz_score',
        'certificates_earned',
        'user_id',
        'formation_id',
    ];

    protected $casts = [
        'completion_percentage' => 'decimal:2',
        'chapters_completed' => 'array',
        'quizzes_completed' => 'array',
        'documents_viewed' => 'array',
        'total_time_spent_seconds' => 'integer',
        'last_activity_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'average_quiz_score' => 'decimal:2',
        'certificates_earned' => 'integer',
    ];

    // Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    // Scopes
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForFormation($query, int $formationId)
    {
        return $query->where('formation_id', $formationId);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    // Accessors
    public function getTotalTimeSpentFormattedAttribute(): string
    {
        $seconds = $this->total_time_spent_seconds;

        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $remainingSeconds = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%dh %dm %ds', $hours, $minutes, $remainingSeconds);
        } elseif ($minutes > 0) {
            return sprintf('%dm %ds', $minutes, $remainingSeconds);
        } else {
            return sprintf('%ds', $remainingSeconds);
        }
    }

    public function getIsCompletedAttribute(): bool
    {
        return $this->status === 'completed';
    }

    public function getIsInProgressAttribute(): bool
    {
        return $this->status === 'in_progress';
    }

    // Methods
    public function markAsStarted(): void
    {
        if ($this->status === 'not_started') {
            $this->update([
                'status' => 'in_progress',
                'started_at' => now(),
                'last_activity_at' => now(),
            ]);
        }
    }

    public function markAsCompleted(): void
    {
        $this->update([
            'status' => 'completed',
            'completion_percentage' => 100.00,
            'completed_at' => now(),
            'last_activity_at' => now(),
        ]);
    }

    public function addTimeSpent(int $seconds): void
    {
        $this->increment('total_time_spent_seconds', $seconds);
        $this->update(['last_activity_at' => now()]);
    }

    public function updateCompletionPercentage(): void
    {
        // This will be calculated based on chapters and quizzes completed
        // Implementation in ProgressService
        $this->update(['last_activity_at' => now()]);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'completion_percentage',
                'status',
                'total_time_spent_seconds',
                'average_quiz_score',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
