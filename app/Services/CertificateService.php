<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Formation;
use App\Models\Progress;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class CertificateService
{
    /**
     * Generate certificate for user completion
     */
    public function generateCertificate(int $userId, int $formationId): Certificate
    {
        $user = User::findOrFail($userId);
        $formation = Formation::findOrFail($formationId);
        $progress = Progress::where('user_id', $userId)
            ->where('formation_id', $formationId)
            ->where('status', 'completed')
            ->firstOrFail();

        // Check if certificate already exists
        $existingCertificate = Certificate::where('user_id', $userId)
            ->where('formation_id', $formationId)
            ->first();

        if ($existingCertificate) {
            return $existingCertificate;
        }

        // Generate PDF
        $pdfPath = $this->generateCertificatePDF($user, $formation, $progress);

        // Create certificate record
        $certificate = Certificate::create([
            'user_id' => $userId,
            'formation_id' => $formationId,
            'issued_at' => now(),
            'pdf_path' => $pdfPath,
            'metadata' => [
                'formation_title' => $formation->title,
                'formation_duration' => $formation->duration_hours,
                'user_name' => $user->name,
                'completion_date' => $progress->completed_at?->format('d/m/Y'),
                'score' => $progress->average_quiz_score,
                'instructor_name' => $formation->instructor?->name,
                'certificate_number' => '', // Will be set after creation
                'verification_code' => '', // Will be set after creation
            ],
        ]);

        // Generate certificate number and verification code
        $certificate->update([
            'certificate_number' => $certificate->generateCertificateNumber(),
            'verification_code' => $certificate->generateVerificationCode(),
        ]);

        // Update metadata with final values
        $certificate->update([
            'metadata' => array_merge($certificate->metadata, [
                'certificate_number' => $certificate->certificate_number,
                'verification_code' => $certificate->verification_code,
            ]),
        ]);

        // Log activity
        activity('certificates')
            ->performedOn($certificate)
            ->causedBy($userId)
            ->withProperties([
                'action' => 'certificate.generated',
                'certificate_id' => $certificate->id,
                'formation_id' => $formationId,
            ])
            ->log('certificate.generated');

        return $certificate;
    }

    /**
     * Generate certificate PDF
     */
    protected function generateCertificatePDF(User $user, Formation $formation, Progress $progress): string
    {
        $data = [
            'user' => $user,
            'formation' => $formation,
            'progress' => $progress,
            'certificate_number' => 'CERT-'.date('Y').'-XXXXXX', // Placeholder
            'issued_date' => now()->format('d/m/Y'),
            'verification_url' => url('/certificates/verify/XXXXXX'), // Placeholder
        ];

        $pdf = Pdf::loadView('certificates.template', $data);

        $path = 'certificates/formation_'.$formation->id.'/user_'.$user->id.'_'.time().'.pdf';

        // Save to Minio
        Storage::disk('s3')->put($path, $pdf->output());

        return $path;
    }

    /**
     * Verify certificate by code
     */
    public function verifyCertificate(string $verificationCode): ?Certificate
    {
        return Certificate::where('verification_code', $verificationCode)->first();
    }

    /**
     * Get user certificates
     */
    public function getUserCertificates(int $userId): \Illuminate\Database\Eloquent\Collection
    {
        return Certificate::with('formation')
            ->where('user_id', $userId)
            ->orderBy('issued_at', 'desc')
            ->get();
    }

    /**
     * Get signed URL for certificate download
     */
    public function getCertificateDownloadUrl(Certificate $certificate): string
    {
        // Create S3 client for presigned URLs
        $s3Client = new \Aws\S3\S3Client([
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
            'Key' => $certificate->pdf_path,
        ]);

        $request = $s3Client->createPresignedRequest($command, '+1 hour');

        return (string) $request->getUri();
    }

    /**
     * Regenerate certificate PDF (for updates)
     */
    public function regenerateCertificatePDF(Certificate $certificate): void
    {
        $user = $certificate->user;
        $formation = $certificate->formation;
        $progress = Progress::where('user_id', $certificate->user_id)
            ->where('formation_id', $certificate->formation_id)
            ->first();

        if (! $progress) {
            throw new \Exception('Progress not found for certificate regeneration');
        }

        // Delete old PDF
        Storage::disk('s3')->delete($certificate->pdf_path);

        // Generate new PDF
        $pdfPath = $this->generateCertificatePDF($user, $formation, $progress);

        $certificate->update(['pdf_path' => $pdfPath]);
    }
}
