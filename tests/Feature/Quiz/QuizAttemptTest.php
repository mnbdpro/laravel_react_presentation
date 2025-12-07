<?php

use App\Models\Answer;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Models\UserAnswer;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows user to start a quiz attempt', function () {
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Apprenant']);
    $user = User::factory()->create();
    $user->assignRole($role);
    $formation = \App\Models\Formation::factory()->create();
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id, 'published_at' => now(), 'time_limit_minutes' => null]);
    \App\Models\Enrollment::factory()->create([
        'user_id' => $user->id,
        'formation_id' => $formation->id,
        'status' => 'enrolled',
    ]);

    $response = $this->actingAs($user)->post(route('quizzes.attempts.start', $quiz));

    $response->assertRedirect();
    $this->assertDatabaseHas('quiz_attempts', [
        'quiz_id' => $quiz->id,
        'user_id' => $user->id,
        'completed_at' => null,
    ]);
});

it('prevents starting quiz without enrollment', function () {
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['time_limit_minutes' => null]);

    $response = $this->actingAs($user)->post(route('quizzes.attempts.start', $quiz));

    $response->assertForbidden();
});

it('allows user to answer questions during attempt', function () {
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Apprenant']);
    $user = User::factory()->create();
    $user->assignRole($role);
    $formation = \App\Models\Formation::factory()->create();
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id, 'published_at' => now(), 'time_limit_minutes' => null]);
    \App\Models\Enrollment::factory()->create([
        'user_id' => $user->id,
        'formation_id' => $formation->id,
        'status' => 'enrolled',
    ]);
    $question = Question::factory()->single()->create(['quiz_id' => $quiz->id]);
    $answer = Answer::factory()->create(['question_id' => $question->id, 'is_correct' => true]);
    $attempt = QuizAttempt::factory()->inProgress()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    $data = [
        'question_id' => $question->id,
        'answer' => $answer->id,
    ];

    $response = $this->actingAs($user)->post(route('quizzes.attempts.answer', $attempt), $data);

    $response->assertSuccessful();
    $this->assertDatabaseHas('user_answers', [
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_id' => $answer->id,
        'is_correct' => true,
    ]);
});

it('prevents answering after time limit', function () {
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['time_limit_minutes' => 1]);
    $attempt = QuizAttempt::factory()->create([
        'quiz_id' => $quiz->id,
        'user_id' => $user->id,
        'started_at' => now()->subMinutes(2),
    ]);

    $response = $this->actingAs($user)->post(route('quizzes.attempts.answer', $attempt), []);

    $response->assertForbidden();
});

it('allows user to submit quiz attempt', function () {
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['time_limit_minutes' => null]);
    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    $response = $this->actingAs($user)->post(route('quizzes.attempts.submit', $attempt));

    $response->assertRedirect();
    $this->assertDatabaseHas('quiz_attempts', [
        'id' => $attempt->id,
        'completed_at' => now(),
    ]);
});

it('calculates score correctly on submission', function () {
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['time_limit_minutes' => null]);
    $question1 = Question::factory()->single()->create(['quiz_id' => $quiz->id, 'points' => 2]);
    $question2 = Question::factory()->single()->create(['quiz_id' => $quiz->id, 'points' => 1]);
    Answer::factory()->create(['question_id' => $question1->id, 'is_correct' => true]);
    Answer::factory()->create(['question_id' => $question2->id, 'is_correct' => false]);

    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    // Simulate correct answer for question1
    UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question1->id,
        'is_correct' => true,
    ]);

    // Simulate wrong answer for question2
    UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question2->id,
        'is_correct' => false,
    ]);

    $response = $this->actingAs($user)->post(route('quizzes.attempts.submit', $attempt));

    $response->assertRedirect();
    $attempt->refresh();
    expect($attempt->score)->toBe(66.67); // 2/3 * 100
});

it('shows attempt results immediately if configured', function () {
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['show_results_immediately' => true, 'time_limit_minutes' => null]);
    $attempt = QuizAttempt::factory()->create([
        'quiz_id' => $quiz->id,
        'user_id' => $user->id,
        'completed_at' => now(),
        'score' => 85.0,
        'passed' => true,
    ]);

    $response = $this->actingAs($user)->get(route('quizzes.attempts.show', $attempt));

    $response->assertOk();
});

it('hides attempt results if not configured', function () {
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['show_results_immediately' => false, 'time_limit_minutes' => null]);
    $attempt = QuizAttempt::factory()->create([
        'quiz_id' => $quiz->id,
        'user_id' => $user->id,
        'completed_at' => now(),
    ]);

    $response = $this->actingAs($user)->get(route('quizzes.attempts.show', $attempt));

    $response->assertForbidden();
});
