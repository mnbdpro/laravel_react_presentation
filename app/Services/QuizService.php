<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Formation;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuizService
{
    /**
     * Créer un nouveau quiz pour une formation
     */
    public function createQuiz(Formation $formation, array $data): Quiz
    {
        $this->validateQuizData($data);

        DB::beginTransaction();
        try {
            $quiz = Quiz::create([
                'formation_id' => $formation->id,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'passing_score' => $data['passing_score'] ?? 70,
                'time_limit_minutes' => $data['time_limit_minutes'] ?? null,
                'attempts_allowed' => $data['attempts_allowed'] ?? 1,
                'shuffle_questions' => $data['shuffle_questions'] ?? false,
                'shuffle_answers' => $data['shuffle_answers'] ?? false,
                'show_results_immediately' => $data['show_results_immediately'] ?? true,
                'published_at' => $data['published'] ?? false ? now() : null,
            ]);

            if (isset($data['questions'])) {
                $this->createQuestions($quiz, $data['questions']);
            }

            DB::commit();

            return $quiz->load(['questions.answers']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Mettre à jour un quiz existant
     */
    public function updateQuiz(Quiz $quiz, array $data): Quiz
    {
        $this->validateQuizData($data, false);

        DB::beginTransaction();
        try {
            $quiz->update([
                'title' => $data['title'] ?? $quiz->title,
                'description' => $data['description'] ?? $quiz->description,
                'passing_score' => $data['passing_score'] ?? $quiz->passing_score,
                'time_limit_minutes' => $data['time_limit_minutes'] ?? $quiz->time_limit_minutes,
                'attempts_allowed' => $data['attempts_allowed'] ?? $quiz->attempts_allowed,
                'shuffle_questions' => $data['shuffle_questions'] ?? $quiz->shuffle_questions,
                'shuffle_answers' => $data['shuffle_answers'] ?? $quiz->shuffle_answers,
                'show_results_immediately' => $data['show_results_immediately'] ?? $quiz->show_results_immediately,
                'published_at' => isset($data['published']) ? ($data['published'] ? now() : null) : $quiz->published_at,
            ]);

            if (isset($data['questions'])) {
                $this->updateQuestions($quiz, $data['questions']);
            }

            DB::commit();

            return $quiz->fresh(['questions.answers']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Dupliquer un quiz existant
     */
    public function duplicateQuiz(Quiz $quiz): Quiz
    {
        DB::beginTransaction();
        try {
            $newQuiz = Quiz::create([
                'formation_id' => $quiz->formation_id,
                'title' => $quiz->title.' (Copie)',
                'description' => $quiz->description,
                'passing_score' => $quiz->passing_score,
                'time_limit_minutes' => $quiz->time_limit_minutes,
                'attempts_allowed' => $quiz->attempts_allowed,
                'shuffle_questions' => $quiz->shuffle_questions,
                'shuffle_answers' => $quiz->shuffle_answers,
                'show_results_immediately' => $quiz->show_results_immediately,
                'published_at' => null, // Non publié par défaut
            ]);

            // Dupliquer les questions et réponses
            foreach ($quiz->questions as $question) {
                $newQuestion = Question::create([
                    'quiz_id' => $newQuiz->id,
                    'type' => $question->type,
                    'question_text' => $question->question_text,
                    'points' => $question->points,
                    'order' => $question->order,
                    'explanation' => $question->explanation,
                ]);

                foreach ($question->answers as $answer) {
                    Answer::create([
                        'question_id' => $newQuestion->id,
                        'answer_text' => $answer->answer_text,
                        'is_correct' => $answer->is_correct,
                        'order' => $answer->order,
                    ]);
                }
            }

            DB::commit();

            return $newQuiz->load(['questions.answers']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Obtenir un quiz avec questions mélangées si demandé
     */
    public function getQuizWithShuffledQuestions(Quiz $quiz, bool $shuffle = false): Quiz
    {
        $quiz->load(['questions.answers']);

        if ($shuffle && $quiz->shuffle_questions) {
            $questions = $quiz->questions->shuffle();
        } else {
            $questions = $quiz->questions;
        }

        // Mélanger les réponses si demandé
        if ($shuffle && $quiz->shuffle_answers) {
            $questions = $questions->map(function ($question) {
                $question->answers = $question->answers->shuffle();

                return $question;
            });
        }

        $quiz->setRelation('questions', $questions);

        return $quiz;
    }

    /**
     * Calculer les statistiques d'un quiz
     */
    public function calculateStatistics(Quiz $quiz): array
    {
        $attempts = $quiz->attempts()->with('answers')->get();

        if ($attempts->isEmpty()) {
            return [
                'total_attempts' => 0,
                'completed_attempts' => 0,
                'passed_attempts' => 0,
                'failed_attempts' => 0,
                'average_score' => 0,
                'average_time_spent' => 0,
                'pass_rate' => 0,
                'question_stats' => [],
            ];
        }

        $completedAttempts = $attempts->where('status', 'completed');
        $passedAttempts = $completedAttempts->where('passed', true);
        $failedAttempts = $completedAttempts->where('passed', false);

        $questionStats = $this->calculateQuestionStatistics($quiz, $attempts);

        return [
            'total_attempts' => $attempts->count(),
            'completed_attempts' => $completedAttempts->count(),
            'passed_attempts' => $passedAttempts->count(),
            'failed_attempts' => $failedAttempts->count(),
            'average_score' => $completedAttempts->avg('score') ?? 0,
            'average_time_spent' => $completedAttempts->avg('time_spent_seconds') ?? 0,
            'pass_rate' => $completedAttempts->count() > 0 ? ($passedAttempts->count() / $completedAttempts->count()) * 100 : 0,
            'question_stats' => $questionStats,
        ];
    }

    /**
     * Validation des données du quiz
     */
    private function validateQuizData(array $data, bool $isCreation = true): void
    {
        $rules = [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'passing_score' => 'required|integer|min:0|max:100',
            'time_limit' => 'nullable|integer|min:1',
            'attempts_allowed' => 'required|integer|min:-1', // -1 = illimité
            'shuffle_questions' => 'boolean',
            'shuffle_answers' => 'boolean',
            'show_results_immediately' => 'boolean',
        ];

        if ($isCreation) {
            $rules['questions'] = 'nullable|array|min:1';
            $rules['questions.*.type'] = 'required|in:single,multiple,boolean,text';
            $rules['questions.*.question_text'] = 'required|string|max:1000';
            $rules['questions.*.points'] = 'required|integer|min:0';
            $rules['questions.*.order'] = 'required|integer|min:0';
            $rules['questions.*.explanation'] = 'nullable|string|max:1000';
            $rules['questions.*.answers'] = 'required_unless:questions.*.type,text|array|min:1';
            $rules['questions.*.answers.*.answer_text'] = 'required|string|max:500';
            $rules['questions.*.answers.*.is_correct'] = 'required|boolean';
            $rules['questions.*.answers.*.order'] = 'required|integer|min:0';
        }

        $validator = validator($data, $rules);

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->toArray());
        }

        // Validation métier supplémentaire
        if (isset($data['questions'])) {
            $this->validateQuestionsData($data['questions']);
        }
    }

    /**
     * Validation métier des questions
     */
    private function validateQuestionsData(array $questions): void
    {
        foreach ($questions as $question) {
            $type = $question['type'];

            // Vérifier qu'il y a au moins une réponse correcte pour les QCM
            if (in_array($type, ['single', 'multiple']) && isset($question['answers'])) {
                $correctAnswers = collect($question['answers'])->where('is_correct', true)->count();
                if ($correctAnswers === 0) {
                    throw ValidationException::withMessages([
                        'questions' => 'Chaque question QCM doit avoir au moins une réponse correcte.',
                    ]);
                }

                if ($type === 'single' && $correctAnswers > 1) {
                    throw ValidationException::withMessages([
                        'questions' => 'Les questions à choix unique ne peuvent avoir qu\'une seule réponse correcte.',
                    ]);
                }
            }
        }
    }

    /**
     * Créer les questions pour un quiz
     */
    private function createQuestions(Quiz $quiz, array $questionsData): void
    {
        foreach ($questionsData as $questionData) {
            $question = Question::create([
                'quiz_id' => $quiz->id,
                'type' => $questionData['type'],
                'question_text' => $questionData['question_text'],
                'points' => $questionData['points'],
                'order' => $questionData['order'],
                'explanation' => $questionData['explanation'] ?? null,
            ]);

            if (isset($questionData['answers'])) {
                foreach ($questionData['answers'] as $answerData) {
                    Answer::create([
                        'question_id' => $question->id,
                        'answer_text' => $answerData['answer_text'],
                        'is_correct' => $answerData['is_correct'],
                        'order' => $answerData['order'],
                    ]);
                }
            }
        }
    }

    /**
     * Mettre à jour les questions d'un quiz
     */
    private function updateQuestions(Quiz $quiz, array $questionsData): void
    {
        // Supprimer les anciennes questions
        $quiz->questions()->delete();

        // Créer les nouvelles
        $this->createQuestions($quiz, $questionsData);
    }

    /**
     * Supprimer un quiz
     */
    public function deleteQuiz(Quiz $quiz): void
    {
        $quiz->delete();
    }

    /**
     * Calculer les statistiques par question
     */
    private function calculateQuestionStatistics(Quiz $quiz, Collection $attempts): array
    {
        $stats = [];

        foreach ($quiz->questions as $question) {
            $questionAnswers = $attempts->pluck('answers')->flatten()
                ->where('question_id', $question->id);

            $totalAnswers = $questionAnswers->count();
            $correctAnswers = $questionAnswers->where('is_correct', true)->count();

            $stats[$question->id] = [
                'question_id' => $question->id,
                'question_text' => $question->question_text,
                'type' => $question->type,
                'total_answers' => $totalAnswers,
                'correct_answers' => $correctAnswers,
                'correct_percentage' => $totalAnswers > 0 ? ($correctAnswers / $totalAnswers) * 100 : 0,
            ];
        }

        return $stats;
    }
}
