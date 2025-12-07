<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Document extends Model implements Auditable
{
    use LogsActivity;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'title',
        'description',
        'file_path',
        'file_type',
        'file_size',
        'mime_type',
        'original_filename',
        'order',
        'uploaded_at',
        'formation_id',
        'chapter_id',
        'uploaded_by',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'order' => 'integer',
        'uploaded_at' => 'datetime',
    ];

    // Relations
    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class);
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    // Scopes
    public function scopeOrdered($query)
    {
        return $query->orderBy('order');
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('file_type', $type);
    }

    public function scopeForFormation($query, int $formationId)
    {
        return $query->where('formation_id', $formationId);
    }

    // Accessors
    public function getFileUrlAttribute(): string
    {
        // For Minio/S3, we'll generate signed URLs in the service layer
        // Return the path for now, URL generation will be handled by DocumentService
        return $this->file_path;
    }

    public function getFormattedFileSizeAttribute(): string
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, 2).' '.$units[$i];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'title',
                'description',
                'file_path',
                'file_type',
                'file_size',
                'formation_id',
                'chapter_id',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
