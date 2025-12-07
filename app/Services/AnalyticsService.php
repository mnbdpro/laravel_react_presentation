<?php

namespace App\Services;

use App\Models\Formation;
use App\Models\Progress;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    /**
     * Get dashboard analytics for admin
     */
    public function getAdminDashboardAnalytics(): array
    {
        return Cache::remember('admin_dashboard_analytics', 300, function () { // Cache 5 minutes
            return [
                'users' => [
                    'total' => User::count(),
                    'active_last_30_days' => User::where('last_login_at', '>', now()->subDays(30))->count(),
                    'new_last_30_days' => User::where('created_at', '>', now()->subDays(30))->count(),
                ],
                'formations' => [
                    'total' => Formation::count(),
                    'published' => Formation::where('status', 'published')->count(),
                    'total_enrollments' => DB::table('enrollments')->count(),
                    'completed_formations' => Progress::where('status', 'completed')->count(),
                ],
                'quizzes' => [
                    'total_attempts' => QuizAttempt::count(),
                    'passed_attempts' => QuizAttempt::where('passed', true)->count(),
                    'average_score' => QuizAttempt::avg('score') ?? 0,
                ],
                'activity' => [
                    'total_time_spent' => Progress::sum('total_time_spent_seconds'),
                    'average_completion' => Progress::avg('completion_percentage') ?? 0,
                ],
            ];
        });
    }

    /**
     * Get formation-specific analytics
     */
    public function getFormationAnalytics(int $formationId): array
    {
        $formation = Formation::with('chapters', 'quizzes')->findOrFail($formationId);

        $progresses = Progress::forFormation($formationId)->get();

        return [
            'formation' => $formation,
            'enrollments' => [
                'total' => $progresses->count(),
                'completed' => $progresses->where('status', 'completed')->count(),
                'in_progress' => $progresses->where('status', 'in_progress')->count(),
                'not_started' => $progresses->where('status', 'not_started')->count(),
            ],
            'completion' => [
                'average_percentage' => $progresses->avg('completion_percentage') ?? 0,
                'distribution' => $this->getCompletionDistribution($progresses),
            ],
            'time_spent' => [
                'total_seconds' => $progresses->sum('total_time_spent_seconds'),
                'average_seconds' => $progresses->avg('total_time_spent_seconds') ?? 0,
            ],
            'quizzes' => $this->getFormationQuizAnalytics($formationId),
            'chapters' => $this->getFormationChapterAnalytics($formationId),
        ];
    }

    /**
     * Get instructor dashboard analytics
     */
    public function getInstructorDashboardAnalytics(int $instructorId): array
    {
        $formations = Formation::where('instructor_id', $instructorId)->with('progresses')->get();

        return [
            'formations_count' => $formations->count(),
            'total_students' => $formations->sum(fn ($f) => $f->progresses->count()),
            'completed_students' => $formations->sum(fn ($f) => $f->progresses->where('status', 'completed')->count()),
            'average_completion' => $formations->avg(fn ($f) => $f->progresses->avg('completion_percentage')) ?? 0,
            'formations' => $formations->map(function ($formation) {
                return [
                    'id' => $formation->id,
                    'title' => $formation->title,
                    'students_count' => $formation->progresses->count(),
                    'completed_count' => $formation->progresses->where('status', 'completed')->count(),
                    'average_completion' => $formation->progresses->avg('completion_percentage') ?? 0,
                    'average_score' => $formation->progresses->avg('average_quiz_score') ?? 0,
                ];
            }),
        ];
    }

    /**
     * Get learner dashboard analytics
     */
    public function getLearnerDashboardAnalytics(int $userId): array
    {
        $progresses = Progress::with('formation')->forUser($userId)->get();

        return [
            'enrolled_formations' => $progresses->count(),
            'completed_formations' => $progresses->where('status', 'completed')->count(),
            'in_progress_formations' => $progresses->where('status', 'in_progress')->count(),
            'total_time_spent' => $progresses->sum('total_time_spent_seconds'),
            'average_completion' => $progresses->avg('completion_percentage') ?? 0,
            'certificates_earned' => $progresses->sum('certificates_earned'),
            'recent_activity' => $progresses->sortByDesc('last_activity_at')->take(5),
        ];
    }

    /**
     * Get completion percentage distribution
     */
    protected function getCompletionDistribution($progresses): array
    {
        $distribution = [
            '0-25%' => 0,
            '26-50%' => 0,
            '51-75%' => 0,
            '76-99%' => 0,
            '100%' => 0,
        ];

        foreach ($progresses as $progress) {
            $percentage = $progress->completion_percentage;

            if ($percentage == 100) {
                $distribution['100%']++;
            } elseif ($percentage >= 76) {
                $distribution['76-99%']++;
            } elseif ($percentage >= 51) {
                $distribution['51-75%']++;
            } elseif ($percentage >= 26) {
                $distribution['26-50%']++;
            } else {
                $distribution['0-25%']++;
            }
        }

        return $distribution;
    }

    /**
     * Get quiz analytics for a formation
     */
    protected function getFormationQuizAnalytics(int $formationId): array
    {
        $formation = Formation::find($formationId);

        if (! $formation) {
            return [];
        }

        return $formation->quizzes->map(function ($quiz) {
            $attempts = $quiz->attempts;

            return [
                'quiz_id' => $quiz->id,
                'title' => $quiz->title,
                'attempts_count' => $attempts->count(),
                'passed_count' => $attempts->where('passed', true)->count(),
                'average_score' => $attempts->avg('score') ?? 0,
                'pass_rate' => $attempts->count() > 0 ? ($attempts->where('passed', true)->count() / $attempts->count()) * 100 : 0,
            ];
        })->toArray();
    }

    /**
     * Get chapter analytics for a formation
     */
    protected function getFormationChapterAnalytics(int $formationId): array
    {
        $formation = Formation::find($formationId);

        if (! $formation) {
            return [];
        }

        return $formation->chapters->map(function ($chapter) use ($formationId) {
            // Count how many students have viewed this chapter
            $viewedCount = Progress::forFormation($formationId)
                ->whereJsonContains('chapters_completed', (string) $chapter->id)
                ->count();

            $totalStudents = Progress::forFormation($formationId)->count();

            return [
                'chapter_id' => $chapter->id,
                'title' => $chapter->title,
                'viewed_count' => $viewedCount,
                'view_rate' => $totalStudents > 0 ? ($viewedCount / $totalStudents) * 100 : 0,
            ];
        })->toArray();
    }

    /**
     * Export analytics data
     */
    public function exportAnalytics(string $type, array $filters = []): array
    {
        switch ($type) {
            case 'formations':
                return $this->exportFormationsAnalytics($filters);
            case 'users':
                return $this->exportUsersAnalytics($filters);
            case 'quizzes':
                return $this->exportQuizzesAnalytics($filters);
            default:
                return [];
        }
    }

    protected function exportFormationsAnalytics(array $filters): array
    {
        $query = Formation::with('progresses');

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->get()->map(function ($formation) {
            return [
                'ID' => $formation->id,
                'Titre' => $formation->title,
                'Statut' => $formation->status,
                'Inscriptions' => $formation->progresses->count(),
                'Complétions' => $formation->progresses->where('status', 'completed')->count(),
                'Taux complétion' => $formation->progresses->count() > 0
                    ? round(($formation->progresses->where('status', 'completed')->count() / $formation->progresses->count()) * 100, 2).'%'
                    : '0%',
                'Temps moyen' => $formation->progresses->avg('total_time_spent_seconds') ?? 0,
            ];
        })->toArray();
    }

    protected function exportUsersAnalytics(array $filters): array
    {
        $query = User::with('progresses');

        if (isset($filters['role'])) {
            $query->role($filters['role']);
        }

        return $query->get()->map(function ($user) {
            return [
                'ID' => $user->id,
                'Nom' => $user->name,
                'Email' => $user->email,
                'Formations inscrites' => $user->progresses->count(),
                'Formations complétées' => $user->progresses->where('status', 'completed')->count(),
                'Temps total' => $user->progresses->sum('total_time_spent_seconds'),
                'Score moyen' => $user->progresses->avg('average_quiz_score') ?? 0,
            ];
        })->toArray();
    }

    protected function exportQuizzesAnalytics(array $filters): array
    {
        $query = QuizAttempt::with('quiz', 'user');

        if (isset($filters['formation_id'])) {
            $query->whereHas('quiz', function ($q) use ($filters) {
                $q->where('formation_id', $filters['formation_id']);
            });
        }

        return $query->get()->map(function ($attempt) {
            return [
                'ID tentative' => $attempt->id,
                'Quiz' => $attempt->quiz->title,
                'Utilisateur' => $attempt->user->name,
                'Score' => $attempt->score.'%',
                'Réussi' => $attempt->passed ? 'Oui' : 'Non',
                'Temps' => $attempt->time_spent_seconds.'s',
                'Date' => $attempt->created_at->format('Y-m-d H:i'),
            ];
        })->toArray();
    }
}
