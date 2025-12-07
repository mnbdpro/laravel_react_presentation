<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class AccountDeletionRequest extends Model implements Auditable
{
    use LogsActivity;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'reason',
        'status',
        'admin_notes',
        'requested_at',
        'processed_at',
        'deletion_summary',
        'user_id',
        'processed_by',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'processed_at' => 'datetime',
        'deletion_summary' => 'array',
    ];

    // Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeProcessed($query)
    {
        return $query->where('status', 'processed');
    }

    // Methods
    public function approve(): void
    {
        $this->update(['status' => 'approved']);
    }

    public function reject(?string $notes = null): void
    {
        $this->update([
            'status' => 'rejected',
            'admin_notes' => $notes,
            'processed_at' => now(),
        ]);
    }

    public function process(int $processorId, array $deletionSummary = []): void
    {
        $this->update([
            'status' => 'processed',
            'processed_by' => $processorId,
            'processed_at' => now(),
            'deletion_summary' => $deletionSummary,
        ]);
    }

    public function canBeProcessed(): bool
    {
        return in_array($this->status, ['pending', 'approved']);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'status',
                'user_id',
                'processed_by',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
