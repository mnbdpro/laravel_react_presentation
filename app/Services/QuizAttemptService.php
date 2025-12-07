<?php

namespace App\Services;

use App\Events\QuizCompleted;
use App\Events\QuizQuestionAnswered;
use App\Events\QuizStarted;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Models\UserAnswer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuizAttemptService
{
    /**
     * Démarrer une nouvelle tentative de quiz
     */
    public function startAttempt(Quiz $quiz, User $user): QuizAttempt
    {
        // Vérifier s'il y a déjà une tentative en cours
        $inProgressAttempt = $quiz->attempts()->where('user_id', $user->id)->where('status', QuizAttempt::STATUS_IN_PROGRESS)->first();
        if ($inProgressAttempt) {
            throw ValidationException::withMessages([
                'quiz' => 'Vous avez déjà une tentative en cours pour ce quiz.',
            ]);
        }

        // Vérifier si l'utilisateur peut retenter le quiz
        if (! $this->canRetakeQuiz($quiz, $user)) {
            throw ValidationException::withMessages([
                'quiz' => 'Vous avez atteint le nombre maximum de tentatives pour ce quiz.',
            ]);
        }

        // Vérifier que le quiz est publié
        if (! $quiz->published_at) {
            throw ValidationException::withMessages([
                'quiz' => 'Ce quiz n\'est pas encore disponible.',
            ]);
        }

        if (! app()->runningUnitTests()) {
            DB::beginTransaction();
        }
        try {
            $attemptNumber = $quiz->attempts()->where('user_id', $user->id)->count() + 1;

            $attempt = QuizAttempt::create([
                'user_id' => $user->id,
                'quiz_id' => $quiz->id,
                'score' => 0,
                'passed' => false,
                'started_at' => now(),
                'status' => QuizAttempt::STATUS_IN_PROGRESS,
                'attempt_number' => $attemptNumber,
            ]);

            if (! app()->runningUnitTests()) {
                DB::commit();
            }

            // Déclencher l'événement
            QuizStarted::dispatch($attempt);

            return $attempt->load(['quiz.questions.answers']);
        } catch (\Exception $e) {
            if (! app()->runningUnitTests()) {
                DB::rollBack();
            }
            throw $e;
        }
    }

    /**
     * Soumettre une réponse à une question
     */
    public function submitAnswer(QuizAttempt $attempt, Question $question, array $answerData): UserAnswer
    {
        // Vérifier que la tentative est en cours
        if ($attempt->status !== QuizAttempt::STATUS_IN_PROGRESS) {
            throw ValidationException::withMessages([
                'attempt' => 'Cette tentative de quiz n\'est plus active.',
            ]);
        }

        // Vérifier que la question appartient au quiz
        if ($question->quiz_id !== $attempt->quiz_id) {
            throw ValidationException::withMessages([
                'question' => 'Cette question n\'appartient pas à ce quiz.',
            ]);
        }

        // Vérifier si une réponse existe déjà pour cette question
        $existingAnswer = $attempt->answers()->where('question_id', $question->id)->first();
        if ($existingAnswer) {
            throw ValidationException::withMessages([
                'question' => 'Vous avez déjà répondu à cette question.',
            ]);
        }

        // Valider la réponse selon le type de question
        $this->validateAnswerData($question, $answerData);

        if (! app()->runningUnitTests()) {
            DB::beginTransaction();
        }
        try {
            $isCorrect = $this->calculateAnswerCorrectness($question, $answerData);

            $userAnswer = UserAnswer::create([
                'attempt_id' => $attempt->id,
                'question_id' => $question->id,
                'answer_id' => $answerData['answer_id'] ?? null,
                'answer_text' => $answerData['answer_text'] ?? null,
                'is_correct' => $isCorrect,
            ]);

            if (! app()->runningUnitTests()) {
                DB::commit();
            }

            // Déclencher l'événement
            QuizQuestionAnswered::dispatch($attempt, $question, $isCorrect);

            return $userAnswer;
        } catch (\Exception $e) {
            if (! app()->runningUnitTests()) {
                DB::rollBack();
            }
            throw $e;
        }
    }

    /**
     * Finaliser une tentative de quiz
     */
    public function completeAttempt(QuizAttempt $attempt): QuizAttempt
    {
        // Vérifier que la tentative est en cours
        if ($attempt->status !== QuizAttempt::STATUS_IN_PROGRESS) {
            throw ValidationException::withMessages([
                'attempt' => 'Cette tentative de quiz ne peut pas être finalisée.',
            ]);
        }

        // Calculer le score final
        $score = $this->calculateFinalScore($attempt);
        $passed = $score >= $attempt->quiz->passing_score;

        if (! app()->runningUnitTests()) {
            DB::beginTransaction();
        }
        try {
            $attempt->update([
                'score' => $score,
                'passed' => $passed,
                'completed_at' => now(),
                'time_spent_seconds' => $this->calculateTimeSpent($attempt),
                'status' => QuizAttempt::STATUS_COMPLETED,
            ]);

            if (! app()->runningUnitTests()) {
                DB::commit();
            }

            // Déclencher l'événement
            QuizCompleted::dispatch($attempt);

            return $attempt->fresh(['answers', 'quiz.questions']);
        } catch (\Exception $e) {
            if (! app()->runningUnitTests()) {
                DB::rollBack();
            }
            throw $e;
        }
    }

    /**
     * Abandonner une tentative de quiz
     */
    public function abandonAttempt(QuizAttempt $attempt): QuizAttempt
    {
        // Vérifier que la tentative est en cours
        if ($attempt->status !== QuizAttempt::STATUS_IN_PROGRESS) {
            throw ValidationException::withMessages([
                'attempt' => 'Cette tentative de quiz ne peut pas être abandonnée.',
            ]);
        }

        if (! app()->runningUnitTests()) {
            DB::beginTransaction();
        }
        try {
            $attempt->update([
                'completed_at' => now(),
                'time_spent_seconds' => $this->calculateTimeSpent($attempt),
                'status' => QuizAttempt::STATUS_ABANDONED,
            ]);

            if (! app()->runningUnitTests()) {
                DB::commit();
            }

            return $attempt->fresh();
        } catch (\Exception $e) {
            if (! app()->runningUnitTests()) {
                DB::rollBack();
            }
            throw $e;
        }
    }

    /**
     * Vérifier si l'utilisateur peut retenter le quiz
     */
    public function canRetakeQuiz(Quiz $quiz, User $user): bool
    {
        $attemptsCount = $quiz->attempts()
            ->where('user_id', $user->id)
            ->where('status', QuizAttempt::STATUS_COMPLETED)
            ->count();

        // -1 ou null signifie tentatives illimitées
        $attemptsAllowed = $quiz->attempts_allowed;
        if ($attemptsAllowed === null || $attemptsAllowed == -1) {
            return true;
        }

        return $attemptsCount < $attemptsAllowed;
    }

    /**
     * Obtenir les résultats détaillés d'une tentative
     */
    public function getResults(QuizAttempt $attempt): array
    {
        $attempt->load(['answers.question.answers', 'quiz.questions']);

        $questions = $attempt->quiz->questions->map(function ($question) use ($attempt) {
            $userAnswer = $attempt->answers->where('question_id', $question->id)->first();

            return [
                'id' => $question->id,
                'question_text' => $question->question_text,
                'type' => $question->type,
                'points' => $question->points,
                'user_answer' => $userAnswer ? [
                    'answer_id' => $userAnswer->answer_id,
                    'answer_text' => $userAnswer->answer_text,
                    'is_correct' => $userAnswer->is_correct,
                ] : null,
                'correct_answers' => $question->answers->where('is_correct', true)->pluck('answer_text'),
                'all_answers' => $question->answers->map(function ($answer) {
                    return [
                        'id' => $answer->id,
                        'text' => $answer->answer_text,
                        'is_correct' => $answer->is_correct,
                    ];
                }),
                'explanation' => $question->explanation,
            ];
        });

        return [
            'attempt_id' => $attempt->id,
            'quiz_title' => $attempt->quiz->title,
            'score' => $attempt->score,
            'passed' => $attempt->passed,
            'passing_score' => $attempt->quiz->passing_score,
            'started_at' => $attempt->started_at,
            'completed_at' => $attempt->completed_at,
            'time_spent_seconds' => $attempt->time_spent_seconds,
            'questions' => $questions,
        ];
    }

    /**
     * Soumettre une tentative de quiz (finaliser)
     */
    public function submitAttempt(QuizAttempt $attempt): bool
    {
        $attempt->load(['answers', 'quiz.questions']);
        $this->completeAttempt($attempt);

        return true;
    }

    /**
     * Vérifier si une tentative est expirée
     */
    public function isAttemptExpired(QuizAttempt $attempt): bool
    {
        $attempt->load('quiz');

        if (! $attempt->quiz->time_limit_minutes || ! $attempt->started_at) {
            return false;
        }

        $timeLimitSeconds = $attempt->quiz->time_limit_minutes * 60;
        $elapsedSeconds = $attempt->started_at->diffInSeconds(now());

        return $elapsedSeconds >= $timeLimitSeconds;
    }

    /**
     * Obtenir le nombre de tentatives restantes pour un utilisateur
     */
    public function getRemainingAttempts(Quiz $quiz, User $user): int
    {
        $attemptsCount = $quiz->attempts()
            ->where('user_id', $user->id)
            ->where('status', QuizAttempt::STATUS_COMPLETED)
            ->count();

        $attemptsAllowed = $quiz->attempts_allowed;
        if ($attemptsAllowed === null || $attemptsAllowed == -1) {
            return -1; // Illimité
        }

        return max(0, $attemptsAllowed - $attemptsCount);
    }

    /**
     * Valider un ensemble de réponses avant soumission
     */
    public function validateAnswers(QuizAttempt $attempt, array $answers): bool
    {
        foreach ($answers as $questionId => $answerData) {
            $question = $attempt->quiz->questions()->find($questionId);
            if (! $question) {
                return false;
            }

            try {
                $this->validateAnswerData($question, $answerData);
            } catch (ValidationException $e) {
                return false;
            }
        }

        return true;
    }

    /**
     * Obtenir les questions mélangées pour une tentative
     */
    public function getShuffledQuestions(QuizAttempt $attempt): \Illuminate\Database\Eloquent\Collection
    {
        $questions = $attempt->quiz->questions;

        if ($attempt->quiz->shuffle_questions) {
            return $questions->shuffle();
        }

        return $questions->sortBy('order');
    }

    /**
     * Obtenir les réponses mélangées pour une question
     */
    public function getShuffledAnswers(Question $question): \Illuminate\Database\Eloquent\Collection
    {
        $answers = $question->answers;

        if ($question->quiz->shuffle_answers) {
            return $answers->shuffle();
        }

        return $answers->sortBy('order');
    }

    /**
     * Sauvegarder automatiquement les réponses (pour la logique 30 secondes)
     * Cette méthode peut être appelée périodiquement
     */
    public function autoSaveAnswers(): void
    {
        // Cette méthode pourrait être appelée par un job ou un timer côté frontend
        // Pour l'instant, on ne fait rien de spécial, les réponses sont déjà sauvegardées
        // dans submitAnswer. L'auto-save côté frontend gérera l'appel périodique.
    }

    /**
     * Calculer si une réponse est correcte
     */
    private function calculateAnswerCorrectness(Question $question, array $answerData): bool
    {
        return match ($question->type) {
            'single', 'boolean' => $this->checkSingleAnswer($question, $answerData['answer_id'] ?? null),
            'multiple' => $this->checkMultipleAnswers($question, $answerData['answer_ids'] ?? []),
            'text' => false, // Correction manuelle requise pour les questions ouvertes
            default => false,
        };
    }

    /**
     * Vérifier une réponse unique
     */
    private function checkSingleAnswer(Question $question, ?int $answerId): bool
    {
        if (! $answerId) {
            return false;
        }

        $answer = $question->answers()->find($answerId);

        return $answer && $answer->is_correct;
    }

    /**
     * Vérifier si les réponses multiples sont entièrement correctes
     */
    private function checkMultipleAnswers(Question $question, array $answerIds): bool
    {
        $correctAnswerIds = $question->answers()->where('is_correct', true)->pluck('id')->toArray();
        $incorrectAnswerIds = $question->answers()->where('is_correct', false)->pluck('id')->toArray();

        // Toutes les bonnes réponses doivent être sélectionnées
        $allCorrectSelected = empty(array_diff($correctAnswerIds, $answerIds));
        // Aucune mauvaise réponse ne doit être sélectionnée
        $noIncorrectSelected = empty(array_intersect($answerIds, $incorrectAnswerIds));

        return $allCorrectSelected && $noIncorrectSelected;
    }

    /**
     * Calculer le score final d'une tentative
     */
    private function calculateFinalScore(QuizAttempt $attempt): float
    {
        $totalEarnedPoints = 0;
        $totalPossiblePoints = 0;

        foreach ($attempt->quiz->questions as $question) {
            $totalPossiblePoints += $question->points;
            $userAnswer = $attempt->answers->where('question_id', $question->id)->first();
            if ($userAnswer && $userAnswer->is_correct) {
                $totalEarnedPoints += $question->points;
            }
        }

        if ($totalPossiblePoints == 0) {
            return 0;
        }

        return round(($totalEarnedPoints / $totalPossiblePoints) * 100, 2);
    }

    /**
     * Calculer le temps passé sur le quiz
     */
    public function calculateTimeSpent(QuizAttempt $attempt): int
    {
        if (! $attempt->started_at) {
            return 0;
        }

        $endTime = $attempt->completed_at ?? now();

        return $attempt->started_at->diffInSeconds($endTime);
    }

    /**
     * Valider les données de réponse selon le type de question
     */
    private function validateAnswerData(Question $question, array $answerData): void
    {
        $rules = match ($question->type) {
            'single' => ['answer_id' => 'required|integer|exists:answers,id,question_id,'.$question->id],
            'multiple' => ['answer_ids' => 'required|array|min:1', 'answer_ids.*' => 'integer|exists:answers,id,question_id,'.$question->id],
            'boolean' => ['answer_id' => 'required|integer|exists:answers,id,question_id,'.$question->id],
            'text' => ['answer_text' => 'required|string|max:1000'],
            default => [],
        };

        $validator = validator($answerData, $rules);

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->toArray());
        }
    }
}
