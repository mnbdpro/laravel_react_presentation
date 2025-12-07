<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class DataExportRequest extends Model implements Auditable
{
    use LogsActivity;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'status',
        'file_path',
        'reason',
        'export_options',
        'requested_at',
        'completed_at',
        'error_message',
        'user_id',
        'processed_by',
    ];

    protected $casts = [
        'export_options' => 'array',
        'requested_at' => 'datetime',
        'completed_at' => 'datetime',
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

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    // Methods
    public function markAsProcessing(): void
    {
        $this->update(['status' => 'processing']);
    }

    public function markAsCompleted(string $filePath): void
    {
        $this->update([
            'status' => 'completed',
            'file_path' => $filePath,
            'completed_at' => now(),
        ]);
    }

    public function markAsFailed(string $errorMessage): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage,
            'completed_at' => now(),
        ]);
    }

    public function getDownloadUrlAttribute(): ?string
    {
        if (! $this->file_path || $this->status !== 'completed') {
            return null;
        }

        // For Minio/S3, signed URLs are generated in RGPDService
        return $this->file_path;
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
