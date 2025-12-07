<?php

namespace App\Http\Controllers;

use App\Models\Formation;
use App\Models\Quiz;
use App\Services\QuizAttemptService;
use App\Services\QuizService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class QuizController extends Controller
{
    public function __construct(
        protected QuizService $quizService,
        protected QuizAttemptService $quizAttemptService,
    ) {}

    public function show(Quiz $quiz)
    {
        Gate::authorize('view', $quiz);

        return Inertia::render('quiz/show', [
            'quiz' => $quiz->load(['questions.answers', 'formation']),
        ]);
    }

    public function start(Request $request, Quiz $quiz)
    {
        Gate::authorize('attempt', $quiz);

        try {
            $attempt = $this->quizAttemptService->startAttempt($quiz, $request->user());

            return redirect()->route('quizzes.attempts.show', $attempt);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function index()
    {
        Gate::authorize('viewAny', Quiz::class);

        return Inertia::render('quiz/index', [
            'quizzes' => Quiz::with('formation')->paginate(),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Quiz::class);

        $validated = $request->validate([
            'formation_id' => 'required|exists:formations,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'passing_score' => 'required|integer|min:0|max:100',
            'time_limit_minutes' => 'nullable|integer|min:1',
            'attempts_allowed' => 'nullable|integer|min:1',
            'shuffle_questions' => 'boolean',
            'shuffle_answers' => 'boolean',
            'show_results_immediately' => 'boolean',
        ]);

        $formation = Formation::findOrFail($validated['formation_id']);
        $quiz = $this->quizService->createQuiz($formation, $validated);

        return redirect()->route('quizzes.show', $quiz);
    }

    public function update(Request $request, Quiz $quiz)
    {
        Gate::authorize('update', $quiz);

        $validated = $request->validate([
            'formation_id' => 'required|exists:formations,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'passing_score' => 'required|integer|min:0|max:100',
            'time_limit_minutes' => 'nullable|integer|min:1',
            'attempts_allowed' => 'nullable|integer|min:1',
            'shuffle_questions' => 'boolean',
            'shuffle_answers' => 'boolean',
            'show_results_immediately' => 'boolean',
        ]);

        $this->quizService->updateQuiz($quiz, $validated);

        return redirect()->route('quizzes.show', $quiz);
    }

    public function destroy(Quiz $quiz)
    {
        Gate::authorize('delete', $quiz);

        $this->quizService->deleteQuiz($quiz);

        return redirect()->route('quizzes.index');
    }

    public function submit(Request $request, Quiz $quiz)
    {
        // Soumission du quiz complet - logique dans service
        Gate::authorize('attempt', $quiz);

        try {
            // Trouver l'attempt en cours pour l'utilisateur
            $attempt = $quiz->attempts()->where('user_id', $request->user()->id)->whereNull('completed_at')->first();
            if (! $attempt) {
                throw new \Exception('No active attempt found');
            }
            $this->quizAttemptService->completeAttempt($attempt);

            return redirect()->route('quiz.attempts.results', $attempt);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
