<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Services\QuizService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class QuizController extends Controller
{
    public function __construct(
        protected QuizService $quizService,
    ) {}

    public function index()
    {
        return Inertia::render('Admin/Quiz/Index', [
            'quizzes' => Quiz::with(['formation', 'questions'])->paginate(15),
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/Quiz/Create');
    }

    public function store(Request $request)
    {
        try {
            $quiz = $this->quizService->createQuiz($request->all());

            return redirect()->route('admin.quiz.edit', $quiz)->with('success', 'Quiz created successfully');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function edit(Quiz $quiz)
    {
        return Inertia::render('Admin/Quiz/Edit', [
            'quiz' => $quiz->load(['questions.answers']),
        ]);
    }

    public function update(Request $request, Quiz $quiz)
    {
        try {
            $this->quizService->updateQuiz($quiz, $request->all());

            return back()->with('success', 'Quiz updated successfully');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy(Quiz $quiz)
    {
        $quiz->delete();

        return redirect()->route('admin.quiz.index')->with('success', 'Quiz deleted successfully');
    }

    public function statistics(Quiz $quiz)
    {
        return Inertia::render('Admin/Quiz/Statistics', [
            'statistics' => $this->quizService->calculateStatistics($quiz),
        ]);
    }
}
