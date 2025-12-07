<?php

use App\Models\Answer;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Models\UserAnswer;
use App\Services\QuizAttemptService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('starts a new quiz attempt', function () {
    $service = app(QuizAttemptService::class);
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['published_at' => now()]);

    $attempt = $service->startAttempt($quiz, $user);

    expect($attempt)->toBeInstanceOf(QuizAttempt::class);
    expect($attempt->quiz_id)->toBe($quiz->id);
    expect($attempt->user_id)->toBe($user->id);
    expect($attempt->started_at)->not->toBeNull();
});

it('prevents starting attempt when max attempts reached', function () {
    $service = app(QuizAttemptService::class);
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['attempts_allowed' => 1]);
    QuizAttempt::factory()->create([
        'quiz_id' => $quiz->id,
        'user_id' => $user->id,
        'completed_at' => now(),
    ]);

    expect(fn () => $service->startAttempt($quiz, $user))->toThrow(Exception::class);
});

it('submits attempt and calculates score', function () {
    $service = app(QuizAttemptService::class);
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create();
    $question = Question::factory()->create(['quiz_id' => $quiz->id, 'points' => 2]);
    $correctAnswer = Answer::factory()->create(['question_id' => $question->id, 'is_correct' => true]);

    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    // Simulate user answer
    UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_id' => $correctAnswer->id,
        'is_correct' => true,
    ]);

    $result = $service->submitAttempt($attempt);

    expect($result)->toBeTrue();
    $attempt->refresh();
    expect($attempt->completed_at)->not->toBeNull();
    expect($attempt->score)->toBe(100.0);
    expect($attempt->passed)->toBe($attempt->score >= $quiz->passing_score);
});

it('calculates score correctly for multiple questions', function () {
    $service = app(QuizAttemptService::class);
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create();

    $question1 = Question::factory()->create(['quiz_id' => $quiz->id, 'points' => 2]);
    $question2 = Question::factory()->create(['quiz_id' => $quiz->id, 'points' => 3]);
    $question3 = Question::factory()->create(['quiz_id' => $quiz->id, 'points' => 1]);

    Answer::factory()->create(['question_id' => $question1->id, 'is_correct' => true]);
    Answer::factory()->create(['question_id' => $question2->id, 'is_correct' => true]);
    // Question 3 not answered

    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question1->id,
        'is_correct' => true,
    ]);
    UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question2->id,
        'is_correct' => true,
    ]);

    $service->submitAttempt($attempt);
    $attempt->refresh();

    expect($attempt->score)->toBe(83.33); // (2+3)/6 * 100
});

it('handles time limit enforcement', function () {
    $service = app(QuizAttemptService::class);
    $quiz = Quiz::factory()->create(['time_limit_minutes' => 30]);
    $attempt = QuizAttempt::factory()->create([
        'quiz_id' => $quiz->id,
        'started_at' => now()->subMinutes(31),
    ]);

    $isExpired = $service->isAttemptExpired($attempt);

    expect($isExpired)->toBeTrue();
});

it('checks if user can retake quiz', function () {
    $service = app(QuizAttemptService::class);
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['attempts_allowed' => 2]);

    // No attempts yet
    expect($service->canRetakeQuiz($quiz, $user))->toBeTrue();

    // One completed attempt
    QuizAttempt::factory()->create([
        'quiz_id' => $quiz->id,
        'user_id' => $user->id,
        'status' => \App\Models\QuizAttempt::STATUS_COMPLETED,
        'completed_at' => now(),
    ]);
    expect($service->canRetakeQuiz($quiz, $user))->toBeTrue();

    // Two completed attempts
    QuizAttempt::factory()->create([
        'quiz_id' => $quiz->id,
        'user_id' => $user->id,
        'status' => \App\Models\QuizAttempt::STATUS_COMPLETED,
        'completed_at' => now(),
    ]);
    expect($service->canRetakeQuiz($quiz, $user))->toBeFalse();
});

it('gets remaining attempts for user', function () {
    $service = app(QuizAttemptService::class);
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['attempts_allowed' => 3]);

    expect($service->getRemainingAttempts($quiz, $user))->toBe(3);

    QuizAttempt::factory()->create([
        'quiz_id' => $quiz->id,
        'user_id' => $user->id,
        'status' => \App\Models\QuizAttempt::STATUS_COMPLETED,
        'completed_at' => now(),
    ]);

    expect($service->getRemainingAttempts($quiz, $user))->toBe(2);
});

it('calculates time spent on attempt', function () {
    $service = app(QuizAttemptService::class);
    $attempt = QuizAttempt::factory()->create([
        'started_at' => now()->subMinutes(25),
        'completed_at' => now(),
    ]);

    $timeSpent = $service->calculateTimeSpent($attempt);

    expect($timeSpent)->toBe(1500); // 25 minutes in seconds
});

it('validates answers before submission', function () {
    $service = app(QuizAttemptService::class);
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create();
    $question = Question::factory()->create(['quiz_id' => $quiz->id, 'type' => 'single']);
    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    $answers = [
        $question->id => ['answer_id' => 'invalid_answer_id'],
    ];

    $isValid = $service->validateAnswers($attempt, $answers);

    expect($isValid)->toBeFalse();
});

it('gets shuffled questions for attempt', function () {
    $service = app(QuizAttemptService::class);
    $quiz = Quiz::factory()->create(['shuffle_questions' => true]);
    $question1 = Question::factory()->create(['quiz_id' => $quiz->id, 'order' => 1]);
    $question2 = Question::factory()->create(['quiz_id' => $quiz->id, 'order' => 2]);
    $question3 = Question::factory()->create(['quiz_id' => $quiz->id, 'order' => 3]);

    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id]);

    $shuffledQuestions = $service->getShuffledQuestions($attempt);

    expect($shuffledQuestions)->toHaveCount(3);
    expect($shuffledQuestions->pluck('id'))->toContain($question1->id, $question2->id, $question3->id);
});

it('gets shuffled answers for question', function () {
    $service = app(QuizAttemptService::class);
    $quiz = Quiz::factory()->create(['shuffle_answers' => true]);
    $question = Question::factory()->create(['quiz_id' => $quiz->id]);
    $answer1 = Answer::factory()->create(['question_id' => $question->id, 'order' => 1]);
    $answer2 = Answer::factory()->create(['question_id' => $question->id, 'order' => 2]);
    $answer3 = Answer::factory()->create(['question_id' => $question->id, 'order' => 3]);

    $shuffledAnswers = $service->getShuffledAnswers($question);

    expect($shuffledAnswers)->toHaveCount(3);
    expect($shuffledAnswers->pluck('id'))->toContain($answer1->id, $answer2->id, $answer3->id);
});
