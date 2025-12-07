<?php

namespace App\Services;

use App\Models\Document;
use Aws\S3\S3Client;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentService
{
    public function __construct()
    {
        // Ensure S3 disk is configured
        config(['filesystems.disks.s3' => [
            'driver' => 's3',
            'key' => config('services.minio.key'),
            'secret' => config('services.minio.secret'),
            'region' => config('services.minio.region', 'us-east-1'),
            'bucket' => config('services.minio.bucket'),
            'endpoint' => config('services.minio.endpoint'),
            'use_path_style_endpoint' => true,
            'throw' => true,
            'visibility' => 'private',
        ]]);
    }

    /**
     * Upload a document to Minio S3
     */
    public function uploadDocument(
        UploadedFile $file,
        int $formationId,
        int $userId,
        ?int $chapterId = null,
        array $metadata = []
    ): Document {
        // Validate file
        $this->validateFile($file);

        // Generate unique filename
        $originalName = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();
        $filename = Str::uuid().'.'.$extension;

        // Determine file type and bucket path
        $fileType = $this->determineFileType($file);
        $bucketPath = $this->getBucketPath($fileType, $formationId, $filename);

        // Upload to Minio
        $path = $file->storeAs(
            dirname($bucketPath),
            basename($bucketPath),
            's3'
        );

        if (! $path) {
            throw new \Exception('Failed to upload file to storage');
        }

        // Create document record
        return Document::create([
            'title' => $metadata['title'] ?? pathinfo($originalName, PATHINFO_FILENAME),
            'description' => $metadata['description'] ?? null,
            'file_path' => $bucketPath,
            'file_type' => $fileType,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'original_filename' => $originalName,
            'order' => $metadata['order'] ?? 0,
            'uploaded_at' => now(),
            'formation_id' => $formationId,
            'chapter_id' => $chapterId,
            'uploaded_by' => $userId,
        ]);
    }

    /**
     * Generate signed URL for document access
     */
    public function getSignedUrl(Document $document, int $expirationMinutes = 60): string
    {
        // Create S3 client for presigned URLs
        $s3Client = new S3Client([
            'version' => 'latest',
            'region' => config('services.minio.region', 'us-east-1'),
            'endpoint' => config('services.minio.endpoint'),
            'use_path_style_endpoint' => true,
            'credentials' => [
                'key' => config('services.minio.key'),
                'secret' => config('services.minio.secret'),
            ],
        ]);

        $command = $s3Client->getCommand('GetObject', [
            'Bucket' => config('services.minio.bucket'),
            'Key' => $document->file_path,
        ]);

        $request = $s3Client->createPresignedRequest($command, "+{$expirationMinutes} minutes");

        return (string) $request->getUri();
    }

    /**
     * Delete document from storage and database
     */
    public function deleteDocument(Document $document): bool
    {
        // Delete from storage
        $deleted = Storage::disk('s3')->delete($document->file_path);

        // Delete from database
        $document->delete();

        return $deleted;
    }

    /**
     * Track document view
     */
    public function trackDocumentView(Document $document, int $userId): void
    {
        // Log activity
        activity('documents')
            ->performedOn($document)
            ->causedBy($userId)
            ->withProperties([
                'action' => 'document.viewed',
                'document_id' => $document->id,
                'formation_id' => $document->formation_id,
            ])
            ->log('document.viewed');

        // Update progress if applicable
        $this->updateProgressForDocumentView($document, $userId);
    }

    /**
     * Track video play/pause/completion
     */
    public function trackVideoActivity(
        Document $document,
        int $userId,
        string $action,
        array $metadata = []
    ): void {
        $actionMap = [
            'play' => 'video.played',
            'pause' => 'video.paused',
            'complete' => 'video.completed',
        ];

        if (! isset($actionMap[$action])) {
            return;
        }

        activity('documents')
            ->performedOn($document)
            ->causedBy($userId)
            ->withProperties([
                'action' => $actionMap[$action],
                'document_id' => $document->id,
                'formation_id' => $document->formation_id,
                'position' => $metadata['position'] ?? null,
                'duration' => $metadata['duration'] ?? null,
            ])
            ->log($actionMap[$action]);

        // Update progress for video completion
        if ($action === 'complete') {
            $this->updateProgressForDocumentView($document, $userId);
        }
    }

    /**
     * Validate uploaded file
     */
    protected function validateFile(UploadedFile $file): void
    {
        $allowedMimes = [
            'pdf' => ['application/pdf'],
            'video' => ['video/mp4', 'video/avi', 'video/mov', 'video/wmv'],
            'document' => ['application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'presentation' => ['application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation'],
        ];

        $maxSize = 100 * 1024 * 1024; // 100MB

        if ($file->getSize() > $maxSize) {
            throw new \Exception('File size exceeds maximum allowed size of 100MB');
        }

        $mimeType = $file->getMimeType();
        $isAllowed = false;

        foreach ($allowedMimes as $mimes) {
            if (in_array($mimeType, $mimes)) {
                $isAllowed = true;
                break;
            }
        }

        if (! $isAllowed) {
            throw new \Exception('File type not allowed. Allowed types: PDF, videos (MP4, AVI, MOV, WMV), documents (DOC, DOCX), presentations (PPT, PPTX)');
        }
    }

    /**
     * Determine file type from MIME type
     */
    protected function determineFileType(UploadedFile $file): string
    {
        $mimeType = $file->getMimeType();

        if (str_contains($mimeType, 'pdf')) {
            return 'pdf';
        }

        if (str_contains($mimeType, 'video')) {
            return 'video';
        }

        if (str_contains($mimeType, 'word') || str_contains($mimeType, 'document')) {
            return 'document';
        }

        if (str_contains($mimeType, 'presentation') || str_contains($mimeType, 'powerpoint')) {
            return 'presentation';
        }

        return 'other';
    }

    /**
     * Get bucket path based on file type
     */
    protected function getBucketPath(string $fileType, int $formationId, string $filename): string
    {
        $bucketMap = [
            'pdf' => 'documents',
            'video' => 'videos',
            'document' => 'documents',
            'presentation' => 'documents',
            'other' => 'documents',
        ];

        $bucket = $bucketMap[$fileType] ?? 'documents';

        return "{$bucket}/formations/{$formationId}/{$filename}";
    }

    /**
     * Update progress when document is viewed
     */
    protected function updateProgressForDocumentView(Document $document, int $userId): void
    {
        $progressService = app(TrackingService::class);
        $progressService->markDocumentAsViewed($userId, $document->formation_id, $document->id);
    }
}
