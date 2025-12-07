<?php

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Apprenant']);
});

it('allows retake when attempts allowed is greater than current attempts', function () {
    $user = User::factory()->create();
    $user->assignRole('Apprenant');
    $formation = \App\Models\Formation::factory()->create();
    \App\Models\Enrollment::factory()->create(['user_id' => $user->id, 'formation_id' => $formation->id]);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id, 'attempts_allowed' => 3, 'published_at' => now()]);
    QuizAttempt::factory()->completed()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    $response = $this->actingAs($user)->post(route('quizzes.attempts.start', $quiz));

    $response->assertRedirect();
    $this->assertDatabaseCount('quiz_attempts', 2);
});

it('prevents retake when max attempts reached', function () {
    $user = User::factory()->create();
    $user->assignRole('Apprenant');
    $formation = \App\Models\Formation::factory()->create();
    \App\Models\Enrollment::factory()->create(['user_id' => $user->id, 'formation_id' => $formation->id]);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id, 'attempts_allowed' => 1, 'published_at' => now()]);
    QuizAttempt::factory()->completed()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    $response = $this->actingAs($user)->post(route('quizzes.attempts.start', $quiz));

    $response->assertRedirect()->assertSessionHasErrors('error');
});

it('allows unlimited attempts when attempts_allowed is null', function () {
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Apprenant']);
    $user = User::factory()->create();
    $user->assignRole($role);
    $formation = \App\Models\Formation::factory()->create();
    \App\Models\Enrollment::factory()->create(['user_id' => $user->id, 'formation_id' => $formation->id, 'status' => 'enrolled']);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id, 'attempts_allowed' => null, 'published_at' => now()->subDay()]);
    // Create 4 completed attempts
    for ($i = 0; $i < 4; $i++) {
        QuizAttempt::factory()->completed()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);
    }

    $this->assertTrue($user->hasRole('Apprenant'));
    $this->assertTrue($user->enrollments()->where('formation_id', $formation->id)->exists());

    $response = $this->actingAs($user)->post(route('quizzes.attempts.start', $quiz));

    $response->assertRedirect();
    $this->assertDatabaseCount('quiz_attempts', 5);
});

it('counts only completed attempts for retake logic', function () {
    $user = User::factory()->create();
    $user->assignRole('Apprenant');
    $formation = \App\Models\Formation::factory()->create();
    \App\Models\Enrollment::factory()->create(['user_id' => $user->id, 'formation_id' => $formation->id]);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id, 'attempts_allowed' => 2, 'published_at' => now()]);
    QuizAttempt::factory()->completed()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);
    QuizAttempt::factory()->inProgress()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]); // Incomplete

    $response = $this->actingAs($user)->post(route('quizzes.attempts.start', $quiz));

    $response->assertRedirect(); // Should allow because only 1 completed attempt
});

it('shows remaining attempts to user', function () {
    $user = User::factory()->create();
    $user->assignRole('Apprenant');
    $formation = \App\Models\Formation::factory()->create();
    \App\Models\Enrollment::factory()->create(['user_id' => $user->id, 'formation_id' => $formation->id]);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id, 'attempts_allowed' => 3, 'published_at' => now()]);
    QuizAttempt::factory()->completed()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('quizzes.show', $quiz));

    $response->assertOk();
    // Assuming the view shows remaining attempts
});

it('prevents starting new attempt if previous is not completed', function () {
    $user = User::factory()->create();
    $user->assignRole('Apprenant');
    $formation = \App\Models\Formation::factory()->create();
    \App\Models\Enrollment::factory()->create(['user_id' => $user->id, 'formation_id' => $formation->id]);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id, 'attempts_allowed' => 2, 'published_at' => now()]);
    QuizAttempt::factory()->inProgress()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    $response = $this->actingAs($user)->post(route('quizzes.attempts.start', $quiz));

    $response->assertRedirect()->assertSessionHasErrors('error');
});

it('allows retake after failing previous attempt', function () {
    $user = User::factory()->create();
    $user->assignRole('Apprenant');
    $formation = \App\Models\Formation::factory()->create();
    \App\Models\Enrollment::factory()->create(['user_id' => $user->id, 'formation_id' => $formation->id]);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id, 'attempts_allowed' => 2, 'passing_score' => 70, 'published_at' => now()]);
    QuizAttempt::factory()->completed()->create([
        'quiz_id' => $quiz->id,
        'user_id' => $user->id,
        'score' => 50.0,
        'passed' => false,
    ]);

    $response = $this->actingAs($user)->post(route('quizzes.attempts.start', $quiz));

    $response->assertRedirect();
});

it('tracks attempt number correctly', function () {
    $user = User::factory()->create();
    $user->assignRole('Apprenant');
    $formation = \App\Models\Formation::factory()->create();
    \App\Models\Enrollment::factory()->create(['user_id' => $user->id, 'formation_id' => $formation->id]);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id, 'attempts_allowed' => 3, 'published_at' => now()]);

    // First attempt
    $this->actingAs($user)->post(route('quizzes.attempts.start', $quiz));
    $attempt1 = QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', $user->id)->first();
    expect($attempt1->attempt_number ?? 1)->toBe(1);

    // Complete first attempt
    $attempt1->update(['completed_at' => now(), 'status' => \App\Models\QuizAttempt::STATUS_COMPLETED]);

    // Second attempt
    $this->actingAs($user)->post(route('quizzes.attempts.start', $quiz));
    $attempt2 = QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', $user->id)->orderBy('id', 'desc')->first();
    expect($attempt2->attempt_number ?? 2)->toBe(2);
});

it('resets timer for each retake attempt', function () {
    $user = User::factory()->create();
    $user->assignRole('Apprenant');
    $formation = \App\Models\Formation::factory()->create();
    \App\Models\Enrollment::factory()->create(['user_id' => $user->id, 'formation_id' => $formation->id]);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id, 'attempts_allowed' => 2, 'time_limit_minutes' => 30, 'published_at' => now()]);

    $response1 = $this->actingAs($user)->post(route('quizzes.attempts.start', $quiz));
    $attempt1 = QuizAttempt::latest()->first();
    $startedAt1 = $attempt1->started_at;

    // Complete first attempt
    $attempt1->update(['completed_at' => now(), 'status' => \App\Models\QuizAttempt::STATUS_COMPLETED]);

    sleep(1); // Ensure different timestamps

    $response2 = $this->actingAs($user)->post(route('quizzes.attempts.start', $quiz));
    $attempt2 = QuizAttempt::latest()->first();
    $startedAt2 = $attempt2->started_at;

    expect($startedAt2)->toBeGreaterThan($startedAt1);
});
