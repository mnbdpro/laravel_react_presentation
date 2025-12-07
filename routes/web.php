<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');

    Route::resource('formations', \App\Http\Controllers\FormationController::class);
    Route::resource('enrollments', \App\Http\Controllers\EnrollmentController::class)->except(['create', 'edit']);
    Route::resource('quizzes', \App\Http\Controllers\QuizController::class);

    // Routes publiques quiz dans groupe formations
    Route::prefix('formations')->group(function () {
        Route::get('{formation:slug}/quiz', [\App\Http\Controllers\QuizController::class, 'show'])->name('formations.quiz.show');
        Route::post('{formation:slug}/quiz/start', [\App\Http\Controllers\QuizController::class, 'start'])->name('formations.quiz.start');
    });

    // Routes tentatives quiz
    Route::prefix('quizzes')->group(function () {
        Route::post('{quiz}/attempts/start', [\App\Http\Controllers\QuizController::class, 'start'])->name('quizzes.attempts.start');
        Route::get('attempts/{attempt}', [\App\Http\Controllers\QuizAttemptController::class, 'show'])->name('quizzes.attempts.show')->where('attempt', '[0-9]+');
        Route::post('attempts/{attempt}/answer', [\App\Http\Controllers\QuizAttemptController::class, 'answer'])->name('quizzes.attempts.answer')->where('attempt', '[0-9]+');
        Route::post('attempts/{attempt}/submit', [\App\Http\Controllers\QuizAttemptController::class, 'submit'])->name('quizzes.attempts.submit')->where('attempt', '[0-9]+');
    });

    // Routes tentatives quiz
    Route::prefix('quiz/attempts')->group(function () {
        Route::get('{attempt}', [\App\Http\Controllers\QuizAttemptController::class, 'show'])->name('quiz.attempts.show')->where('attempt', '[0-9]+');
        Route::post('{attempt}/answer', [\App\Http\Controllers\QuizAttemptController::class, 'answer'])->name('quiz.attempts.answer')->where('attempt', '[0-9]+');
        Route::post('{attempt}/complete', [\App\Http\Controllers\QuizAttemptController::class, 'complete'])->name('quiz.attempts.complete')->where('attempt', '[0-9]+');
        Route::post('{attempt}/submit', [\App\Http\Controllers\QuizAttemptController::class, 'submit'])->name('quiz.attempts.submit')->where('attempt', '[0-9]+');
        Route::get('{attempt}/results', [\App\Http\Controllers\QuizAttemptController::class, 'results'])->name('quiz.attempts.results')->where('attempt', '[0-9]+');
    });

    // Routes admin quiz
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('quizzes', \App\Http\Controllers\Admin\QuizController::class);
        Route::get('quizzes/statistics', [\App\Http\Controllers\Admin\QuizController::class, 'statistics'])->name('quizzes.statistics');
    });

    // Routes instructor quiz
    Route::prefix('instructor')->name('instructor.')->group(function () {
        Route::get('quizzes', [\App\Http\Controllers\Instructor\QuizController::class, 'index'])->name('quizzes.index');
        Route::get('quizzes/corrections', [\App\Http\Controllers\Instructor\QuizController::class, 'corrections'])->name('quizzes.corrections');
        Route::get('quizzes/corrections/index', [\App\Http\Controllers\Instructor\QuizController::class, 'correctionsIndex'])->name('quizzes.corrections.index');
        Route::get('quizzes/corrections/{userAnswer}', [\App\Http\Controllers\Instructor\QuizController::class, 'correctionsShow'])->name('quizzes.corrections.show');
        Route::post('quizzes/corrections/{userAnswer}', [\App\Http\Controllers\Instructor\QuizController::class, 'correctionsUpdate'])->name('quizzes.corrections.update');
        Route::post('quizzes/corrections/bulk-update', [\App\Http\Controllers\Instructor\QuizController::class, 'correctionsBulkUpdate'])->name('quizzes.corrections.bulk-update');
    });
});

// Routes Phase 4 - Documents & Progression
Route::middleware(['auth', 'verified'])->group(function () {
    // Documents
    Route::get('formations/{formation}/documents', [\App\Http\Controllers\DocumentController::class, 'index'])->name('formations.documents.index');
    Route::post('formations/{formation}/documents', [\App\Http\Controllers\DocumentController::class, 'store'])->name('formations.documents.store');
    Route::get('documents/{document}/download', [\App\Http\Controllers\DocumentController::class, 'download'])->name('documents.download');
    Route::post('documents/{document}/track-view', [\App\Http\Controllers\DocumentController::class, 'trackView'])->name('documents.track-view');
    Route::post('documents/{document}/track-video', [\App\Http\Controllers\DocumentController::class, 'trackVideo'])->name('documents.track-video');
    Route::delete('documents/{document}', [\App\Http\Controllers\DocumentController::class, 'destroy'])->name('documents.destroy');

    // Progression
    Route::get('progress', [\App\Http\Controllers\ProgressController::class, 'index'])->name('progress.index');
    Route::get('formations/{formation}/progress', [\App\Http\Controllers\ProgressController::class, 'show'])->name('formations.progress.show');
    Route::post('formations/{formation}/progress/start', [\App\Http\Controllers\ProgressController::class, 'start'])->name('formations.progress.start');
    Route::post('formations/{formation}/progress/chapter-viewed', [\App\Http\Controllers\ProgressController::class, 'markChapterViewed'])->name('formations.progress.chapter-viewed');
    Route::post('formations/{formation}/progress/quiz-completed', [\App\Http\Controllers\ProgressController::class, 'markQuizCompleted'])->name('formations.progress.quiz-completed');
    Route::post('formations/{formation}/progress/add-time', [\App\Http\Controllers\ProgressController::class, 'addTimeSpent'])->name('formations.progress.add-time');

    // Dashboards Analytics
    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('admin', [\App\Http\Controllers\DashboardController::class, 'admin'])->name('admin');
        Route::get('instructor', [\App\Http\Controllers\DashboardController::class, 'instructor'])->name('instructor');
        Route::get('learner', [\App\Http\Controllers\DashboardController::class, 'learner'])->name('learner');
    });

    Route::get('formations/{formation}/analytics', [\App\Http\Controllers\DashboardController::class, 'formationAnalytics'])->name('formations.analytics');
    Route::post('analytics/export', [\App\Http\Controllers\DashboardController::class, 'export'])->name('analytics.export');
});

require __DIR__.'/settings.php';
