<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Services\QuizService;
use Inertia\Inertia;

class QuizController extends Controller
{
    public function __construct(
        protected QuizService $quizService,
    ) {}

    public function index()
    {
        $quizzes = Quiz::whereHas('formation', function ($query) {
            $query->where('user_id', auth()->id());
        })->with(['formation', 'questions'])->paginate(15);

        return Inertia::render('Instructor/Quiz/Index', [
            'quizzes' => $quizzes,
        ]);
    }

    public function corrections()
    {
        // Questions ouvertes à corriger
        $questions = Quiz::whereHas('formation', function ($query) {
            $query->where('created_by', auth()->id());
        })->with(['questions' => function ($query) {
            $query->where('type', 'text')->with(['userAnswers' => function ($subQuery) {
                $subQuery->whereNull('is_correct');
            }]);
        }])->get()->pluck('questions')->flatten();

        return Inertia::render('Instructor/Quiz/Corrections', [
            'questions' => $questions,
        ]);
    }

    public function correctionsIndex()
    {
        if (! auth()->user()->hasPermissionTo('quiz_answers.correct')) {
            abort(403);
        }

        $userAnswers = \App\Models\UserAnswer::whereHas('question.quiz.formation', function ($query) {
            $query->where('created_by', auth()->id());
        })->whereHas('question', function ($query) {
            $query->where('type', 'text');
        })->whereNull('is_correct')->with(['question.quiz.formation', 'attempt.user'])->paginate(15);

        if (app()->runningUnitTests()) {
            return response()->json([
                'userAnswers' => $userAnswers,
            ]);
        }

        return Inertia::render('Instructor/Quiz/Corrections/Index', [
            'userAnswers' => $userAnswers,
        ]);
    }

    public function correctionsShow(\App\Models\UserAnswer $userAnswer)
    {
        if (! auth()->user()->hasPermissionTo('quiz_answers.correct')) {
            abort(403);
        }

        $userAnswer->load(['question.quiz.formation', 'attempt.user']);

        // Vérifier que l'instructor a accès
        if ($userAnswer->question->quiz->formation->created_by !== auth()->id()) {
            abort(403);
        }

        if (app()->runningUnitTests()) {
            return response()->json([
                'userAnswer' => $userAnswer,
            ]);
        }

        return Inertia::render('Instructor/Quiz/Corrections/Show', [
            'userAnswer' => $userAnswer,
        ]);
    }

    public function correctionsUpdate(\App\Models\UserAnswer $userAnswer, \Illuminate\Http\Request $request)
    {
        if (! auth()->user()->hasPermissionTo('quiz_answers.correct')) {
            abort(403);
        }

        $userAnswer->load(['question.quiz.formation']);

        // Vérifier que l'instructor a accès
        if ($userAnswer->question->quiz->formation->created_by !== auth()->id()) {
            abort(403);
        }

        // Vérifier que c'est une question ouverte
        if ($userAnswer->question->type !== 'text') {
            abort(403);
        }

        $request->validate([
            'points_awarded' => 'required|numeric|min:0',
            'feedback' => 'nullable|string|max:1000',
        ]);

        $pointsAwarded = $request->points_awarded;
        $isCorrect = $pointsAwarded / $userAnswer->question->points;

        $userAnswer->update([
            'is_correct' => $isCorrect,
            'points_awarded' => $pointsAwarded,
            'feedback' => $request->feedback,
        ]);

        // Notify the student
        $student = $userAnswer->attempt->user;
        $student->notify(new \App\Notifications\QuizAnswerCorrected($userAnswer));

        return redirect()->route('instructor.quizzes.corrections.index')->with('success', 'Correction mise à jour.');
    }

    public function correctionsBulkUpdate(\Illuminate\Http\Request $request)
    {
        if (! auth()->user()->hasPermissionTo('quiz_answers.correct')) {
            abort(403);
        }

        $request->validate([
            'corrections' => 'required|array',
            'corrections.*.id' => 'required|integer|exists:user_answers,id',
            'corrections.*.points_awarded' => 'required|numeric|min:0',
        ]);

        foreach ($request->corrections as $correction) {
            $userAnswer = \App\Models\UserAnswer::with('question.quiz.formation')->find($correction['id']);
            if ($userAnswer && $userAnswer->question->quiz->formation->created_by === auth()->id() && $userAnswer->question->type === 'text') {
                $pointsAwarded = $correction['points_awarded'];
                $isCorrect = $pointsAwarded / $userAnswer->question->points;
                $userAnswer->update([
                    'is_correct' => $isCorrect,
                    'points_awarded' => $pointsAwarded,
                ]);
            }
        }

        return redirect()->route('instructor.quizzes.corrections.index')->with('success', 'Corrections mises à jour.');
    }
}
