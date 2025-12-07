<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Certificate extends Model implements Auditable
{
    use LogsActivity;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'certificate_number',
        'issued_at',
        'pdf_path',
        'verification_code',
        'metadata',
        'user_id',
        'formation_id',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'metadata' => 'array',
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

    // Accessors
    public function getPdfUrlAttribute(): string
    {
        // For Minio/S3, signed URLs are generated in CertificateService
        // Return path for now
        return $this->pdf_path;
    }

    public function getVerificationUrlAttribute(): string
    {
        return route('certificates.verify', $this->verification_code);
    }

    // Methods
    public function generateCertificateNumber(): string
    {
        return 'CERT-'.date('Y').'-'.str_pad($this->id, 6, '0', STR_PAD_LEFT);
    }

    public function generateVerificationCode(): string
    {
        return 'VER-'.strtoupper(substr(md5($this->id.$this->certificate_number.now()), 0, 12));
    }

    public function getMetadataAttribute($value)
    {
        $metadata = json_decode($value, true) ?? [];

        // Default metadata structure
        return array_merge([
            'formation_title' => $this->formation?->title ?? '',
            'formation_duration' => $this->formation?->duration_hours ?? 0,
            'user_name' => $this->user?->name ?? '',
            'completion_date' => $this->issued_at?->format('d/m/Y'),
            'score' => null,
            'instructor_name' => $this->formation?->instructor?->name ?? '',
        ], $metadata);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'certificate_number',
                'issued_at',
                'user_id',
                'formation_id',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
