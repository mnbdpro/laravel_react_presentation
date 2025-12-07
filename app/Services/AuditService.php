<?php

namespace App\Services;

use App\Models\Formation;
use App\Models\QuizAttempt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AuditService
{
    /**
     * Generate Qualiopi attendance report for a formation
     */
    public function generateAttendanceReport(int $formationId): array
    {
        $formation = Formation::with(['enrollments.user', 'progresses'])->findOrFail($formationId);

        $enrollments = $formation->enrollments()->with('user')->get();

        $report = [
            'formation' => [
                'id' => $formation->id,
                'title' => $formation->title,
                'instructor' => $formation->instructor?->name,
                'duration_hours' => $formation->duration_hours,
                'created_at' => $formation->created_at,
            ],
            'generated_at' => now(),
            'total_enrolled' => $enrollments->count(),
            'attendance_data' => [],
        ];

        foreach ($enrollments as $enrollment) {
            $progress = $enrollment->user->progresses()->where('formation_id', $formationId)->first();

            $report['attendance_data'][] = [
                'user_id' => $enrollment->user->id,
                'user_name' => $enrollment->user->name,
                'user_email' => $enrollment->user->email,
                'enrolled_at' => $enrollment->enrolled_at,
                'status' => $enrollment->status,
                'completion_percentage' => $progress?->completion_percentage ?? 0,
                'time_spent_seconds' => $progress?->total_time_spent_seconds ?? 0,
                'started_at' => $progress?->started_at,
                'completed_at' => $progress?->completed_at,
                'last_activity_at' => $progress?->last_activity_at,
            ];
        }

        return $report;
    }

    /**
     * Generate completion statistics report
     */
    public function generateCompletionReport(array $filters = []): array
    {
        $query = Formation::with('progresses');

        if (isset($filters['formation_id'])) {
            $query->where('id', $filters['formation_id']);
        }

        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        $formations = $query->get();

        $report = [
            'generated_at' => now(),
            'filters' => $filters,
            'formations' => [],
            'summary' => [
                'total_formations' => $formations->count(),
                'total_enrollments' => 0,
                'total_completions' => 0,
                'average_completion_rate' => 0,
            ],
        ];

        $totalEnrollments = 0;
        $totalCompletions = 0;

        foreach ($formations as $formation) {
            $enrollments = $formation->progresses->count();
            $completions = $formation->progresses->where('status', 'completed')->count();
            $completionRate = $enrollments > 0 ? ($completions / $enrollments) * 100 : 0;

            $report['formations'][] = [
                'id' => $formation->id,
                'title' => $formation->title,
                'enrollments' => $enrollments,
                'completions' => $completions,
                'completion_rate' => round($completionRate, 2),
                'average_time_spent' => $formation->progresses->avg('total_time_spent_seconds') ?? 0,
                'created_at' => $formation->created_at,
            ];

            $totalEnrollments += $enrollments;
            $totalCompletions += $completions;
        }

        $report['summary']['total_enrollments'] = $totalEnrollments;
        $report['summary']['total_completions'] = $totalCompletions;
        $report['summary']['average_completion_rate'] = $totalEnrollments > 0
            ? round(($totalCompletions / $totalEnrollments) * 100, 2)
            : 0;

        return $report;
    }

    /**
     * Generate quiz results report
     */
    public function generateQuizResultsReport(array $filters = []): array
    {
        $query = QuizAttempt::with(['quiz.formation', 'user']);

        if (isset($filters['formation_id'])) {
            $query->whereHas('quiz', function ($q) use ($filters) {
                $q->where('formation_id', $filters['formation_id']);
            });
        }

        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        $attempts = $query->orderBy('created_at', 'desc')->get();

        $report = [
            'generated_at' => now(),
            'filters' => $filters,
            'total_attempts' => $attempts->count(),
            'passed_attempts' => $attempts->where('passed', true)->count(),
            'failed_attempts' => $attempts->where('passed', false)->count(),
            'average_score' => $attempts->avg('score') ?? 0,
            'pass_rate' => $attempts->count() > 0
                ? round(($attempts->where('passed', true)->count() / $attempts->count()) * 100, 2)
                : 0,
            'attempts' => [],
        ];

        foreach ($attempts as $attempt) {
            $report['attempts'][] = [
                'id' => $attempt->id,
                'user_name' => $attempt->user->name,
                'user_email' => $attempt->user->email,
                'formation_title' => $attempt->quiz->formation->title,
                'quiz_title' => $attempt->quiz->title,
                'score' => $attempt->score,
                'passed' => $attempt->passed,
                'time_spent_seconds' => $attempt->time_spent_seconds,
                'started_at' => $attempt->started_at,
                'completed_at' => $attempt->completed_at,
            ];
        }

        return $report;
    }

    /**
     * Generate activity logs report for Qualiopi
     */
    public function generateActivityReport(array $filters = []): array
    {
        $query = DB::table('activity_logs')
            ->leftJoin('users', function ($join) {
                $join->on('activity_logs.causer_id', '=', 'users.id')
                    ->where('activity_logs.causer_type', '=', 'App\Models\User');
            })
            ->select([
                'activity_logs.*',
                'users.name as user_name',
                'users.email as user_email',
            ]);

        if (isset($filters['user_id'])) {
            $query->where('activity_logs.causer_id', $filters['user_id'])
                ->where('activity_logs.causer_type', 'App\Models\User');
        }

        if (isset($filters['action'])) {
            $query->where('activity_logs.description', 'like', '%'.$filters['action'].'%');
        }

        if (isset($filters['date_from'])) {
            $query->where('activity_logs.created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('activity_logs.created_at', '<=', $filters['date_to']);
        }

        $logs = $query->orderBy('activity_logs.created_at', 'desc')
            ->limit($filters['limit'] ?? 1000)
            ->get();

        $report = [
            'generated_at' => now(),
            'filters' => $filters,
            'total_logs' => $logs->count(),
            'logs' => [],
        ];

        foreach ($logs as $log) {
            $properties = json_decode($log->properties, true) ?? [];

            $report['logs'][] = [
                'id' => $log->id,
                'user_name' => $log->user_name,
                'user_email' => $log->user_email,
                'action' => $log->description,
                'ip_address' => $properties['ip_address'] ?? null,
                'user_agent' => $properties['user_agent'] ?? null,
                'properties' => $properties,
                'created_at' => $log->created_at,
            ];
        }

        return $report;
    }

    /**
     * Export report to PDF
     */
    public function exportReportToPDF(string $type, array $data): string
    {
        $pdf = Pdf::loadView('reports.'.$type, [
            'data' => $data,
            'generated_at' => now(),
        ]);

        $path = 'reports/'.$type.'_'.now()->format('Y-m-d_H-i-s').'.pdf';

        Storage::disk('s3')->put($path, $pdf->output());

        return $path;
    }

    /**
     * Export report to Excel (CSV for now)
     */
    public function exportReportToExcel(string $type, array $data): string
    {
        $path = 'reports/'.$type.'_'.now()->format('Y-m-d_H-i-s').'.csv';

        $csvContent = $this->convertReportToCSV($data);

        Storage::disk('s3')->put($path, $csvContent);

        return $path;
    }

    /**
     * Convert report data to CSV
     */
    protected function convertReportToCSV(array $data): string
    {
        $csv = '';

        // Convert nested arrays to CSV
        if (isset($data['formations']) && is_array($data['formations'])) {
            $csv .= "ID,Titre,Inscriptions,Complétions,Taux complétion,Temps moyen\n";
            foreach ($data['formations'] as $formation) {
                $csv .= implode(',', [
                    $formation['id'],
                    '"'.str_replace('"', '""', $formation['title']).'"',
                    $formation['enrollments'],
                    $formation['completions'],
                    $formation['completion_rate'].'%',
                    round($formation['average_time_spent'] / 3600, 2).'h',
                ])."\n";
            }
        }

        if (isset($data['attempts']) && is_array($data['attempts'])) {
            $csv .= "ID,Utilisateur,Formation,Quiz,Score,Réussi,Temps,Début,Fin\n";
            foreach ($data['attempts'] as $attempt) {
                $csv .= implode(',', [
                    $attempt['id'],
                    '"'.str_replace('"', '""', $attempt['user_name']).'"',
                    '"'.str_replace('"', '""', $attempt['formation_title']).'"',
                    '"'.str_replace('"', '""', $attempt['quiz_title']).'"',
                    $attempt['score'].'%',
                    $attempt['passed'] ? 'Oui' : 'Non',
                    round($attempt['time_spent_seconds'] / 60, 1).'min',
                    $attempt['started_at'],
                    $attempt['completed_at'],
                ])."\n";
            }
        }

        return $csv;
    }
}
