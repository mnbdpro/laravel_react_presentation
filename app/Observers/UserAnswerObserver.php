<?php

namespace App\Observers;

use App\Models\UserAnswer;

class UserAnswerObserver
{
    /**
     * Handle the UserAnswer "created" event.
     */
    public function created(UserAnswer $userAnswer): void
    {
        $this->updateAttemptScore($userAnswer);
    }

    /**
     * Handle the UserAnswer "updated" event.
     */
    public function updated(UserAnswer $userAnswer): void
    {
        $this->updateAttemptScore($userAnswer);
    }

    /**
     * Update the attempt score when an answer is created or updated.
     */
    private function updateAttemptScore(UserAnswer $userAnswer): void
    {
        $attempt = $userAnswer->attempt->load('answers', 'quiz.questions');
        if ($attempt->status === \App\Models\QuizAttempt::STATUS_COMPLETED) {
            return; // Don't update if already completed
        }

        $totalEarnedPoints = 0;
        $totalPossiblePoints = 0;

        foreach ($attempt->quiz->questions as $question) {
            $totalPossiblePoints += $question->points;
            $answers = $attempt->answers->where('question_id', $question->id);
            $questionScore = 0;
            foreach ($answers as $answer) {
                $questionScore += $answer->is_correct;
            }
            $totalEarnedPoints += min($questionScore, 1.0) * $question->points; // Clamp to 1.0
        }

        if ($totalPossiblePoints > 0) {
            $score = round(($totalEarnedPoints / $totalPossiblePoints) * 100, 2);
        } else {
            $score = 0.0;
        }
        $passed = $score >= $attempt->quiz->passing_score;

        $attempt->update([
            'score' => $score,
            'passed' => $passed,
        ]);
    }

    /**
     * Handle the UserAnswer "deleted" event.
     */
    public function deleted(UserAnswer $userAnswer): void
    {
        //
    }

    /**
     * Handle the UserAnswer "restored" event.
     */
    public function restored(UserAnswer $userAnswer): void
    {
        //
    }

    /**
     * Handle the UserAnswer "force deleted" event.
     */
    public function forceDeleted(UserAnswer $userAnswer): void
    {
        //
    }
}
