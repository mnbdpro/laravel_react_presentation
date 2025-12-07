<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\Formation;
use App\Models\Progress;
use App\Models\Quiz;
use App\Models\QuizAttempt;

class TrackingService
{
    /**
     * Get or create progress for user/formation
     */
    public function getOrCreateProgress(int $userId, int $formationId): Progress
    {
        return Progress::firstOrCreate(
            ['user_id' => $userId, 'formation_id' => $formationId],
            ['status' => 'not_started']
        );
    }

    /**
     * Mark formation as started
     */
    public function markFormationAsStarted(int $userId, int $formationId): void
    {
        $progress = $this->getOrCreateProgress($userId, $formationId);
        $progress->markAsStarted();

        activity('formations')
            ->causedBy($userId)
            ->withProperties([
                'action' => 'formation.started',
                'formation_id' => $formationId,
            ])
            ->log('formation.started');
    }

    /**
     * Mark chapter as viewed
     */
    public function markChapterAsViewed(int $userId, int $formationId, int $chapterId): void
    {
        $progress = $this->getOrCreateProgress($userId, $formationId);

        $chaptersCompleted = $progress->chapters_completed ?? [];
        if (! in_array($chapterId, $chaptersCompleted)) {
            $chaptersCompleted[] = $chapterId;
            $progress->update(['chapters_completed' => $chaptersCompleted]);
        }

        $this->updateCompletionPercentage($progress);
        $progress->update(['last_activity_at' => now()]);

        activity('formations')
            ->causedBy($userId)
            ->withProperties([
                'action' => 'chapter.viewed',
                'formation_id' => $formationId,
                'chapter_id' => $chapterId,
            ])
            ->log('chapter.viewed');
    }

    /**
     * Mark quiz as completed
     */
    public function markQuizAsCompleted(int $userId, int $formationId, int $quizId, float $score): void
    {
        $progress = $this->getOrCreateProgress($userId, $formationId);

        $quizzesCompleted = $progress->quizzes_completed ?? [];
        if (! in_array($quizId, $quizzesCompleted)) {
            $quizzesCompleted[] = $quizId;
            $progress->update(['quizzes_completed' => $quizzesCompleted]);
        }

        // Update average quiz score
        $this->updateAverageQuizScore($progress);

        $this->updateCompletionPercentage($progress);
        $progress->update(['last_activity_at' => now()]);

        activity('formations')
            ->causedBy($userId)
            ->withProperties([
                'action' => 'quiz.completed',
                'formation_id' => $formationId,
                'quiz_id' => $quizId,
                'score' => $score,
            ])
            ->log('quiz.completed');
    }

    /**
     * Mark document as viewed
     */
    public function markDocumentAsViewed(int $userId, int $formationId, int $documentId): void
    {
        $progress = $this->getOrCreateProgress($userId, $formationId);

        $documentsViewed = $progress->documents_viewed ?? [];
        if (! in_array($documentId, $documentsViewed)) {
            $documentsViewed[] = $documentId;
            $progress->update(['documents_viewed' => $documentsViewed]);
        }

        $this->updateCompletionPercentage($progress);
        $progress->update(['last_activity_at' => now()]);
    }

    /**
     * Add time spent to formation
     */
    public function addTimeSpent(int $userId, int $formationId, int $seconds): void
    {
        $progress = $this->getOrCreateProgress($userId, $formationId);
        $progress->addTimeSpent($seconds);
    }

    /**
     * Check if formation is completed
     */
    public function checkFormationCompletion(int $userId, int $formationId): bool
    {
        $progress = $this->getOrCreateProgress($userId, $formationId);

        if ($progress->completion_percentage >= 100) {
            $progress->markAsCompleted();

            return true;
        }

        return false;
    }

    /**
     * Update completion percentage
     */
    protected function updateCompletionPercentage(Progress $progress): void
    {
        $formation = $progress->formation;

        $totalItems = 0;
        $completedItems = 0;

        // Count chapters
        $chaptersCount = $formation->chapters()->count();
        $totalItems += $chaptersCount;
        $completedItems += count($progress->chapters_completed ?? []);

        // Count quizzes
        $quizzesCount = $formation->quizzes()->count();
        $totalItems += $quizzesCount;
        $completedItems += count($progress->quizzes_completed ?? []);

        // Count documents (optional, not required for completion)
        // $documentsCount = $formation->documents()->count();
        // $totalItems += $documentsCount;
        // $completedItems += count($progress->documents_viewed ?? []);

        if ($totalItems > 0) {
            $percentage = ($completedItems / $totalItems) * 100;
            $progress->update(['completion_percentage' => min(100, $percentage)]);
        }
    }

    /**
     * Update average quiz score
     */
    protected function updateAverageQuizScore(Progress $progress): void
    {
        $formation = $progress->formation;
        $userId = $progress->user_id;

        $averageScore = QuizAttempt::where('user_id', $userId)
            ->whereIn('quiz_id', $formation->quizzes->pluck('id'))
            ->where('passed', true)
            ->avg('score');

        if ($averageScore) {
            $progress->update(['average_quiz_score' => $averageScore]);
        }
    }

    /**
     * Get user progress for all formations
     */
    public function getUserProgress(int $userId): array
    {
        return Progress::with('formation')
            ->forUser($userId)
            ->get()
            ->map(function ($progress) {
                return [
                    'formation' => $progress->formation,
                    'progress' => $progress,
                    'completion_percentage' => $progress->completion_percentage,
                    'status' => $progress->status,
                    'total_time_spent' => $progress->total_time_spent_formatted,
                    'last_activity' => $progress->last_activity_at,
                ];
            })
            ->toArray();
    }

    /**
     * Get formation analytics
     */
    public function getFormationAnalytics(int $formationId): array
    {
        $formation = Formation::findOrFail($formationId);

        return [
            'total_enrollments' => $formation->enrollments()->count(),
            'completed_count' => Progress::forFormation($formationId)->completed()->count(),
            'in_progress_count' => Progress::forFormation($formationId)->inProgress()->count(),
            'average_completion' => Progress::forFormation($formationId)->avg('completion_percentage') ?? 0,
            'average_time_spent' => Progress::forFormation($formationId)->avg('total_time_spent_seconds') ?? 0,
            'average_quiz_score' => Progress::forFormation($formationId)->avg('average_quiz_score') ?? 0,
        ];
    }
}
