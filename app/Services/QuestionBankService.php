<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Database\Eloquent\Collection;

class QuestionBankService
{
    /**
     * Get questions by category
     */
    public function getQuestionsByCategory(int $categoryId): Collection
    {
        return Question::whereHas('quiz.formation.category', function ($query) use ($categoryId) {
            $query->where('id', $categoryId);
        })->with(['quiz.formation.category', 'answers'])->get();
    }

    /**
     * Get questions by difficulty level
     */
    public function getQuestionsByDifficulty(string $difficulty): Collection
    {
        return Question::where('difficulty', $difficulty)
            ->with(['quiz.formation', 'answers'])
            ->get();
    }

    /**
     * Get questions by type
     */
    public function getQuestionsByType(string $type): Collection
    {
        return Question::where('type', $type)
            ->with(['quiz.formation', 'answers'])
            ->get();
    }

    /**
     * Search questions by content
     */
    public function searchQuestions(string $query): Collection
    {
        return Question::where('question_text', 'like', "%{$query}%")
            ->with(['quiz.formation', 'answers'])
            ->get();
    }

    /**
     * Get random questions for quiz
     */
    public function getRandomQuestions(int $count): Collection
    {
        return Question::inRandomOrder()->limit($count)->with(['answers'])->get();
    }

    /**
     * Validate question before adding to bank
     */
    public function validateQuestion(array $questionData): bool
    {
        // Basic validation
        if (empty($questionData['question_text'])) {
            return false;
        }

        if (! in_array($questionData['type'], ['single', 'multiple', 'boolean', 'text'])) {
            return false;
        }

        if (! isset($questionData['points']) || $questionData['points'] < 1) {
            return false;
        }

        // Type-specific validation
        switch ($questionData['type']) {
            case 'single':
            case 'multiple':
                if (! isset($questionData['answers']) || ! is_array($questionData['answers'])) {
                    return false;
                }
                $correctCount = collect($questionData['answers'])->where('is_correct', true)->count();
                if ($questionData['type'] === 'single' && $correctCount !== 1) {
                    return false;
                }
                if ($questionData['type'] === 'multiple' && $correctCount < 1) {
                    return false;
                }
                break;
            case 'boolean':
                // Boolean questions don't need answers array
                break;
            case 'text':
                // Text questions don't need answers array
                break;
        }

        return true;
    }

    /**
     * Add question to bank
     */
    public function addQuestionToBank(array $questionData): Question
    {
        // Create question
        $question = Question::create([
            'quiz_id' => $questionData['quiz_id'],
            'question_text' => $questionData['question_text'],
            'type' => $questionData['type'],
            'points' => $questionData['points'],
            'order' => $questionData['order'],
            'difficulty' => $questionData['difficulty'] ?? 'medium',
        ]);

        // Create answers if provided
        if (isset($questionData['answers']) && is_array($questionData['answers'])) {
            $order = 1;
            foreach ($questionData['answers'] as $answerData) {
                Answer::create([
                    'question_id' => $question->id,
                    'answer_text' => $answerData['answer_text'],
                    'is_correct' => $answerData['is_correct'],
                    'order' => $answerData['order'] ?? $order++,
                ]);
            }
        }

        return $question->load('answers');
    }

    /**
     * Update question in bank
     */
    public function updateQuestionInBank(Question $question, array $updateData): Question
    {
        $question->update($updateData);

        return $question->fresh(['answers']);
    }

    /**
     * Remove question from bank
     */
    public function removeQuestionFromBank(Question $question): bool
    {
        try {
            $question->delete();

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get question statistics
     */
    public function getQuestionStatistics(Question $question): array
    {
        // This would need UserAnswer model to be implemented
        // For now, return basic stats
        return [
            'total_attempts' => 0, // Would count UserAnswer records for this question
            'correct_percentage' => 0.0, // Would calculate based on is_correct
        ];
    }

    /**
     * Export questions to format
     */
    public function exportQuestions(Collection $questions, string $format = 'json'): string
    {
        $data = $questions->map(function ($question) {
            return [
                'id' => $question->id,
                'question_text' => $question->question_text,
                'type' => $question->type,
                'points' => $question->points,
                'difficulty' => $question->difficulty ?? 'medium',
                'answers' => $question->answers->map(function ($answer) {
                    return [
                        'answer_text' => $answer->answer_text,
                        'is_correct' => $answer->is_correct,
                        'order' => $answer->order,
                    ];
                })->toArray(),
            ];
        });

        if ($format === 'json') {
            return json_encode($data, JSON_PRETTY_PRINT);
        }

        // Could add CSV format later
        throw new \InvalidArgumentException("Unsupported format: {$format}");
    }

    /**
     * Import questions from format
     */
    public function importQuestions(Quiz $quiz, $data, string $format = 'array'): int
    {
        $importedCount = 0;

        if ($format === 'array') {
            foreach ($data as $questionData) {
                try {
                    $questionData['quiz_id'] = $quiz->id;
                    $questionData['order'] = $questionData['order'] ?? ($quiz->questions()->max('order') + 1);

                    if ($this->validateQuestion($questionData)) {
                        $this->addQuestionToBank($questionData);
                        $importedCount++;
                    }
                } catch (\Exception $e) {
                    // Log error but continue
                    continue;
                }
            }
        } elseif ($format === 'json') {
            $decoded = json_decode($data, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $this->importQuestions($quiz, $decoded, 'array');
            }
        }

        return $importedCount;
    }
}
