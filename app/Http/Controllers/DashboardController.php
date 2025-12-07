<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Formation;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $roleName = $user->roles->first()?->name ?? 'Apprenant';

        // Map French role names to English for frontend
        $role = match ($roleName) {
            'Super Administrateur', 'Administrateur Pédagogique' => 'admin',
            'Formateur' => 'instructor',
            'Apprenant', 'Auditeur' => 'student',
            default => 'student',
        };

        $stats = match ($role) {
            'admin' => $this->getAdminStats($user),
            'instructor' => $this->getInstructorStats($user),
            default => $this->getStudentStats($user),
        };

        return Inertia::render('dashboard', [
            'stats' => $stats,
            'role' => $role,
        ]);
    }

    private function getStudentStats($user)
    {
        $enrollments = Enrollment::where('user_id', $user->id)->get();
        $completedCount = $enrollments->where('progress_percentage', 100)->count();
        $inProgressCount = $enrollments->where('progress_percentage', '>', 0)->where('progress_percentage', '<', 100)->count();

        $quizAttempts = QuizAttempt::where('user_id', $user->id)
            ->whereNotNull('completed_at')
            ->get();

        $averageScore = $quizAttempts->avg('score') ?? 0;

        $recentActivity = Enrollment::where('user_id', $user->id)
            ->with('formation')
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($enrollment) {
                return [
                    'id' => $enrollment->id,
                    'type' => 'enrollment',
                    'title' => $enrollment->formation->title,
                    'progress' => $enrollment->progress_percentage,
                    'date' => $enrollment->updated_at->diffForHumans(),
                ];
            });

        return [
            'enrollments' => [
                'total' => $enrollments->count(),
                'completed' => $completedCount,
                'in_progress' => $inProgressCount,
            ],
            'quizzes' => [
                'total' => $quizAttempts->count(),
                'average_score' => round($averageScore, 1),
            ],
            'recent_activity' => $recentActivity,
        ];
    }

    private function getInstructorStats($user)
    {
        $formations = Formation::where('created_by', $user->id)->get();
        $totalEnrollments = Enrollment::whereIn('formation_id', $formations->pluck('id'))->count();

        $pendingCorrections = QuizAttempt::whereIn('quiz_id', function ($query) use ($user) {
            $query->select('quizzes.id')
                ->from('quizzes')
                ->join('formations', 'quizzes.formation_id', '=', 'formations.id')
                ->where('formations.created_by', $user->id);
        })
            ->whereNotNull('completed_at')
            ->where('score', 0)
            ->count();

        $recentActivity = Enrollment::whereIn('formation_id', $formations->pluck('id'))
            ->with(['formation', 'user'])
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($enrollment) {
                return [
                    'id' => $enrollment->id,
                    'type' => 'enrollment',
                    'title' => $enrollment->user->name . ' enrolled in ' . $enrollment->formation->title,
                    'date' => $enrollment->created_at->diffForHumans(),
                ];
            });

        return [
            'formations' => [
                'total' => $formations->count(),
                'enrollments' => $totalEnrollments,
            ],
            'corrections' => [
                'pending' => $pendingCorrections,
            ],
            'recent_activity' => $recentActivity,
        ];
    }

    private function getAdminStats($user)
    {
        $totalUsers = \App\Models\User::count();
        $totalFormations = Formation::count();
        $totalEnrollments = Enrollment::count();
        $totalQuizAttempts = QuizAttempt::count();

        $recentActivity = collect();

        $recentEnrollments = Enrollment::with(['user', 'formation'])
            ->latest()
            ->take(3)
            ->get()
            ->map(function ($enrollment) {
                return [
                    'id' => $enrollment->id,
                    'type' => 'enrollment',
                    'title' => $enrollment->user->name . ' enrolled in ' . $enrollment->formation->title,
                    'date' => $enrollment->created_at->diffForHumans(),
                ];
            });

        $recentFormations = Formation::latest()
            ->take(2)
            ->get()
            ->map(function ($formation) {
                return [
                    'id' => $formation->id,
                    'type' => 'formation',
                    'title' => 'New formation: ' . $formation->title,
                    'date' => $formation->created_at->diffForHumans(),
                ];
            });

        $recentActivity = $recentEnrollments->concat($recentFormations)->sortByDesc('date')->take(5)->values();

        return [
            'users' => [
                'total' => $totalUsers,
            ],
            'formations' => [
                'total' => $totalFormations,
            ],
            'enrollments' => [
                'total' => $totalEnrollments,
            ],
            'quizzes' => [
                'total' => $totalQuizAttempts,
            ],
            'recent_activity' => $recentActivity,
        ];
    }
}
