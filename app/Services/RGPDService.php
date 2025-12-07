<?php

namespace App\Services;

use App\Models\AccountDeletionRequest;
use App\Models\DataExportRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RGPDService
{
    /**
     * Request data export for user
     */
    public function requestDataExport(int $userId, array $options = []): DataExportRequest
    {
        return DataExportRequest::create([
            'user_id' => $userId,
            'requested_at' => now(),
            'export_options' => $options,
            'reason' => $options['reason'] ?? null,
        ]);
    }

    /**
     * Process data export
     */
    public function processDataExport(DataExportRequest $request): void
    {
        try {
            $request->markAsProcessing();

            $user = $request->user;
            $data = $this->gatherUserData($user, $request->export_options);

            // Generate JSON export
            $jsonData = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

            // Save to Minio
            $filename = 'exports/user_'.$user->id.'_data_'.now()->format('Y-m-d_H-i-s').'.json';
            Storage::disk('s3')->put($filename, $jsonData);

            $request->markAsCompleted($filename);

            // Log activity
            activity('rgpd')
                ->causedBy($request->processed_by ?? $user->id)
                ->withProperties([
                    'action' => 'rgpd.export.completed',
                    'user_id' => $user->id,
                    'request_id' => $request->id,
                ])
                ->log('rgpd.export.completed');

        } catch (\Exception $e) {
            $request->markAsFailed($e->getMessage());
        }
    }

    /**
     * Request account deletion
     */
    public function requestAccountDeletion(int $userId, string $reason): AccountDeletionRequest
    {
        return AccountDeletionRequest::create([
            'user_id' => $userId,
            'reason' => $reason,
            'requested_at' => now(),
        ]);
    }

    /**
     * Process account deletion
     */
    public function processAccountDeletion(AccountDeletionRequest $request, int $processorId): void
    {
        DB::beginTransaction();

        try {
            $user = $request->user;

            // Gather data before deletion for summary
            $deletionSummary = [
                'formations_enrolled' => $user->enrollments()->count(),
                'formations_completed' => $user->enrollments()->where('status', 'completed')->count(),
                'certificates_earned' => $user->certificates()->count(),
                'documents_uploaded' => $user->documents()->count(),
                'quiz_attempts' => $user->quizAttempts()->count(),
                'data_exports_requested' => $user->dataExportRequests()->count(),
                'deletion_requests_made' => 1,
            ];

            // Anonymize instead of delete for legal retention (formations data)
            $this->anonymizeUserData($user);

            // Actually delete the user account
            $user->delete();

            // Mark request as processed
            $request->process($processorId, $deletionSummary);

            DB::commit();

            // Log activity (without user reference since deleted)
            activity('rgpd')
                ->causedBy($processorId)
                ->withProperties([
                    'action' => 'rgpd.deletion.processed',
                    'user_id' => $request->user_id,
                    'request_id' => $request->id,
                    'deletion_summary' => $deletionSummary,
                ])
                ->log('rgpd.deletion.processed');

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get user data for export
     */
    public function getUserData(int $userId): array
    {
        $user = User::findOrFail($userId);

        return $this->gatherUserData($user);
    }

    /**
     * Gather all user data
     */
    protected function gatherUserData(User $user, array $options = []): array
    {
        $includeAll = empty($options) || in_array('all', $options);

        $data = [
            'user_profile' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->avatar,
                'bio' => $user->bio,
                'phone' => $user->phone,
                'job_title' => $user->job_title,
                'organization' => $user->organization,
                'email_verified_at' => $user->email_verified_at,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ],
            'export_generated_at' => now()->toISOString(),
            'data_retention_info' => 'Conformément au RGPD, certaines données sont conservées pour des obligations légales.',
        ];

        if ($includeAll || in_array('formations', $options)) {
            $data['formations'] = $user->enrollments()->with('formation')->get()->map(function ($enrollment) {
                return [
                    'formation_id' => $enrollment->formation_id,
                    'formation_title' => $enrollment->formation->title,
                    'status' => $enrollment->status,
                    'enrolled_at' => $enrollment->enrolled_at,
                    'completed_at' => $enrollment->completed_at,
                ];
            });
        }

        if ($includeAll || in_array('progress', $options)) {
            $data['progress'] = $user->progresses()->with('formation')->get()->map(function ($progress) {
                return [
                    'formation_id' => $progress->formation_id,
                    'formation_title' => $progress->formation->title,
                    'completion_percentage' => $progress->completion_percentage,
                    'status' => $progress->status,
                    'total_time_spent_seconds' => $progress->total_time_spent_seconds,
                    'started_at' => $progress->started_at,
                    'completed_at' => $progress->completed_at,
                    'average_quiz_score' => $progress->average_quiz_score,
                ];
            });
        }

        if ($includeAll || in_array('certificates', $options)) {
            $data['certificates'] = $user->certificates()->with('formation')->get()->map(function ($certificate) {
                return [
                    'certificate_number' => $certificate->certificate_number,
                    'formation_title' => $certificate->formation->title,
                    'issued_at' => $certificate->issued_at,
                    'verification_code' => $certificate->verification_code,
                ];
            });
        }

        if ($includeAll || in_array('quiz_attempts', $options)) {
            $data['quiz_attempts'] = $user->quizAttempts()->with(['quiz', 'userAnswers'])->get()->map(function ($attempt) {
                return [
                    'quiz_title' => $attempt->quiz->title,
                    'score' => $attempt->score,
                    'passed' => $attempt->passed,
                    'started_at' => $attempt->started_at,
                    'completed_at' => $attempt->completed_at,
                    'time_spent_seconds' => $attempt->time_spent_seconds,
                ];
            });
        }

        if ($includeAll || in_array('activity_logs', $options)) {
            $data['activity_logs'] = DB::table('activity_logs')
                ->where('causer_type', 'App\Models\User')
                ->where('causer_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($log) {
                    return [
                        'action' => $log->description,
                        'properties' => json_decode($log->properties, true),
                        'created_at' => $log->created_at,
                    ];
                });
        }

        if ($includeAll || in_array('consents', $options)) {
            $data['consents'] = $user->consents()->get()->map(function ($consent) {
                return [
                    'consent_type' => $consent->consent_type,
                    'granted' => $consent->granted,
                    'granted_at' => $consent->granted_at,
                    'revoked_at' => $consent->revoked_at,
                ];
            });
        }

        return $data;
    }

    /**
     * Anonymize user data for legal retention
     */
    protected function anonymizeUserData(User $user): void
    {
        // Anonymize personal data but keep for legal retention
        $user->update([
            'name' => 'Utilisateur supprimé',
            'email' => 'deleted_'.$user->id.'@anonymous.local',
            'avatar' => null,
            'bio' => null,
            'phone' => null,
            'job_title' => null,
            'organization' => null,
        ]);

        // Keep formations data for legal requirements (3 years retention)
        // User account is soft deleted, but data remains accessible for audits
    }

    /**
     * Update user consents
     */
    public function updateUserConsents(int $userId, array $consents): void
    {
        foreach ($consents as $consentType => $granted) {
            $user = User::findOrFail($userId);

            $consent = $user->consents()->where('consent_type', $consentType)->first();

            if ($consent) {
                if ($granted) {
                    $consent->update([
                        'granted' => true,
                        'granted_at' => now(),
                        'revoked_at' => null,
                    ]);
                } else {
                    $consent->update([
                        'revoked_at' => now(),
                    ]);
                }
            } elseif ($granted) {
                $user->consents()->create([
                    'consent_type' => $consentType,
                    'granted' => true,
                    'granted_at' => now(),
                ]);
            }
        }

        activity('rgpd')
            ->causedBy($userId)
            ->withProperties([
                'action' => 'consent.updated',
                'consents' => $consents,
            ])
            ->log('consent.updated');
    }
}
