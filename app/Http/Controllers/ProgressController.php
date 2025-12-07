<?php

namespace App\Http\Controllers;

use App\Models\Formation;
use App\Services\TrackingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ProgressController extends Controller
{
    public function __construct(
        protected TrackingService $trackingService,
    ) {}

    /**
     * Show user progress for all formations
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $progressData = $this->trackingService->getUserProgress($user->id);

        return Inertia::render('progress/index', [
            'progress' => $progressData,
        ]);
    }

    /**
     * Show progress for a specific formation
     */
    public function show(Formation $formation)
    {
        Gate::authorize('view', $formation);

        $user = auth()->user();
        $progress = $this->trackingService->getOrCreateProgress($user->id, $formation->id);

        // Load formation with chapters and quizzes
        $formation->load(['chapters', 'quizzes.questions.answers']);

        return Inertia::render('progress/show', [
            'formation' => $formation,
            'progress' => [
                'id' => $progress->id,
                'completion_percentage' => $progress->completion_percentage,
                'status' => $progress->status,
                'chapters_completed' => $progress->chapters_completed ?? [],
                'quizzes_completed' => $progress->quizzes_completed ?? [],
                'total_time_spent' => $progress->total_time_spent_formatted,
                'started_at' => $progress->started_at,
                'last_activity_at' => $progress->last_activity_at,
            ],
        ]);
    }

    /**
     * Mark formation as started
     */
    public function start(Formation $formation)
    {
        Gate::authorize('view', $formation);

        $this->trackingService->markFormationAsStarted(auth()->id(), $formation->id);

        return response()->json(['success' => true]);
    }

    /**
     * Mark chapter as viewed
     */
    public function markChapterViewed(Request $request, Formation $formation)
    {
        Gate::authorize('view', $formation);

        $request->validate([
            'chapter_id' => 'required|exists:chapters,id',
        ]);

        $this->trackingService->markChapterAsViewed(
            auth()->id(),
            $formation->id,
            $request->chapter_id
        );

        return response()->json(['success' => true]);
    }

    /**
     * Mark quiz as completed
     */
    public function markQuizCompleted(Request $request, Formation $formation)
    {
        Gate::authorize('view', $formation);

        $request->validate([
            'quiz_id' => 'required|exists:quizzes,id',
            'score' => 'required|numeric|min:0|max:100',
        ]);

        $this->trackingService->markQuizAsCompleted(
            auth()->id(),
            $formation->id,
            $request->quiz_id,
            $request->score
        );

        return response()->json(['success' => true]);
    }

    /**
     * Add time spent
     */
    public function addTimeSpent(Request $request, Formation $formation)
    {
        Gate::authorize('view', $formation);

        $request->validate([
            'seconds' => 'required|integer|min:0',
        ]);

        $this->trackingService->addTimeSpent(
            auth()->id(),
            $formation->id,
            $request->seconds
        );

        return response()->json(['success' => true]);
    }
}
