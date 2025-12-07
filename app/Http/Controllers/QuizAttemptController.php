<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\QuizAttempt;
use App\Services\QuizAttemptService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class QuizAttemptController extends Controller
{
    public function __construct(
        protected QuizAttemptService $quizAttemptService,
    ) {}

    public function show(QuizAttempt $attempt)
    {
        Gate::authorize('view', $attempt);

        $attempt->load(['quiz.questions.answers', 'userAnswers']);

        if ($attempt->completed_at) {
            // Show results
            if (! $attempt->quiz->show_results_immediately) {
                abort(403, 'Résultats non disponibles.');
            }

            return Inertia::render('quiz/results', [
                'results' => $this->quizAttemptService->getResults($attempt),
            ]);
        } else {
            // Show attempt in progress
            $shuffledQuestions = $this->quizAttemptService->getShuffledQuestions($attempt);
            $questions = $shuffledQuestions->map(function ($question) {
                $shuffledAnswers = $this->quizAttemptService->getShuffledAnswers($question);
                $question->setRelation('answers', $shuffledAnswers);

                return $question;
            });

            return Inertia::render('quiz/attempt', [
                'attempt' => $attempt,
                'questions' => $questions,
            ]);
        }
    }

    public function answer(Request $request, QuizAttempt $attempt)
    {
        Gate::authorize('answer', $attempt);

        // Vérifier si le temps limite est dépassé
        if ($this->quizAttemptService->isAttemptExpired($attempt)) {
            abort(403, 'Le temps limite pour ce quiz est dépassé.');
        }

        try {
            if ($request->has('answers')) {
                // Multiple answers
                foreach ($request->answers as $questionId => $answerId) {
                    $question = Question::findOrFail($questionId);
                    $this->quizAttemptService->submitAnswer($attempt, $question, ['answer_id' => $answerId]);
                }
            } elseif ($request->has('question_id') && $request->has('answer')) {
                // Single answer
                $question = Question::findOrFail($request->question_id);
                $this->quizAttemptService->submitAnswer($attempt, $question, ['answer_id' => $request->answer]);
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function complete(QuizAttempt $attempt)
    {
        Gate::authorize('update', $attempt);

        try {
            $this->quizAttemptService->completeAttempt($attempt);

            return redirect()->route('quiz.attempt.results', $attempt);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function submit(QuizAttempt $attempt)
    {
        return $this->complete($attempt);
    }

    public function results(QuizAttempt $attempt)
    {
        Gate::authorize('view', $attempt);

        return Inertia::render('quiz/results', [
            'results' => $this->quizAttemptService->getResults($attempt),
        ]);
    }
}
