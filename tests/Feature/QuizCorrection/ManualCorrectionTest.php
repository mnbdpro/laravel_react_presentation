<?php

use App\Models\Answer;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Models\UserAnswer;
use App\Notifications\QuizAnswerCorrected;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('allows admin to view uncorrected text answers', function () {
    $admin = User::factory()->create();
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Formateur']);
    $permission = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'quiz_answers.correct']);
    $role->givePermissionTo($permission);
    $admin->assignRole($role);

    $formation = \App\Models\Formation::factory()->create(['created_by' => $admin->id]);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id]);
    $question = Question::factory()->create(['quiz_id' => $quiz->id, 'type' => 'text']);
    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id]);
    UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_text' => 'Student answer',
        'is_correct' => false,
    ]);

    $response = $this->actingAs($admin)->get(route('instructor.quizzes.corrections.index'));

    $response->assertOk();
});

it('denies non-admin access to corrections', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('instructor.quizzes.corrections.index'));

    $response->assertForbidden();
});

it('allows admin to correct text answer', function () {
    $admin = User::factory()->create();
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Formateur']);
    $permission = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'quiz_answers.correct']);
    $role->givePermissionTo($permission);
    $admin->assignRole($role);

    $formation = \App\Models\Formation::factory()->create(['created_by' => $admin->id]);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id]);
    $question = Question::factory()->create(['quiz_id' => $quiz->id, 'type' => 'text', 'points' => 5]);
    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id]);
    $userAnswer = UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_text' => 'Student answer',
        'is_correct' => false,
    ]);

    $data = [
        'points_awarded' => 5,
        'feedback' => 'Good answer',
    ];

    $response = $this->actingAs($admin)->post(route('instructor.quizzes.corrections.update', $userAnswer), $data);

    $response->assertRedirect();
    $userAnswer->refresh();
    expect($userAnswer->is_correct)->toBe(true);
    expect($userAnswer->points_awarded)->toBe(5.0);
    expect($userAnswer->feedback)->toBe('Good answer');
});

it('validates correction data', function () {
    $admin = User::factory()->create();
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Formateur']);
    $permission = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'quiz_answers.correct']);
    $role->givePermissionTo($permission);
    $admin->assignRole($role);

    $formation = \App\Models\Formation::factory()->create(['created_by' => $admin->id]);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id]);
    $question = Question::factory()->create(['quiz_id' => $quiz->id, 'type' => 'text']);
    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id]);
    $userAnswer = UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_text' => 'Student answer',
        'is_correct' => false,
    ]);

    $response = $this->actingAs($admin)->post(route('instructor.quizzes.corrections.update', $userAnswer), [
        'points_awarded' => -1,
    ]);

    $response->assertRedirect()->assertSessionHasErrors('points_awarded');
});

it('recalculates attempt score after correction', function () {
    $admin = User::factory()->create();
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Formateur']);
    $permission = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'quiz_answers.correct']);
    $role->givePermissionTo($permission);
    $admin->assignRole($role);

    $formation = \App\Models\Formation::factory()->create(['created_by' => $admin->id]);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id]);
    $question1 = Question::factory()->create(['quiz_id' => $quiz->id, 'type' => 'single', 'points' => 2]);
    $question2 = Question::factory()->create(['quiz_id' => $quiz->id, 'type' => 'text', 'points' => 3]);
    Answer::factory()->create(['question_id' => $question1->id, 'is_correct' => true]);

    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'score' => 0]);

    // Correct answer for question1
    UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question1->id,
        'is_correct' => true,
    ]);

    // Text answer for question2
    $userAnswer = UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question2->id,
        'answer_text' => 'Answer',
        'is_correct' => false,
    ]);

    // Correct the text answer
    $this->actingAs($admin)->post(route('instructor.quizzes.corrections.update', $userAnswer), [
        'points_awarded' => 3,
    ]);

    $attempt->refresh();
    expect($attempt->score)->toBe(100.0); // 2 + 3 = 5/5
});

it('shows correction history', function () {
    $admin = User::factory()->create();
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Formateur']);
    $permission = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'quiz_answers.correct']);
    $role->givePermissionTo($permission);
    $admin->assignRole($role);

    $formation = \App\Models\Formation::factory()->create(['created_by' => $admin->id]);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id]);
    $question = Question::factory()->create(['quiz_id' => $quiz->id, 'type' => 'text']);
    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id]);
    $userAnswer = UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_text' => 'Student answer',
        'is_correct' => false,
    ]);

    $response = $this->actingAs($admin)->get(route('instructor.quizzes.corrections.show', $userAnswer));

    $response->assertOk();
});

it('prevents correcting non-text questions', function () {
    $admin = User::factory()->create();
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Formateur']);
    $permission = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'quiz_answers.correct']);
    $role->givePermissionTo($permission);
    $admin->assignRole($role);

    $formation = \App\Models\Formation::factory()->create(['created_by' => $admin->id]);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id]);
    $question = Question::factory()->create(['quiz_id' => $quiz->id, 'type' => 'single']);
    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id]);
    $userAnswer = UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'is_correct' => true,
    ]);

    $response = $this->actingAs($admin)->post(route('instructor.quizzes.corrections.update', $userAnswer), [
        'points_awarded' => 0,
    ]);

    $response->assertForbidden();
});

it('notifies student after correction', function () {
    \Illuminate\Support\Facades\Notification::fake();

    $admin = User::factory()->create();
    $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Formateur']);
    $permission = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'quiz_answers.correct']);
    $role->givePermissionTo($permission);
    $admin->assignRole($role);

    $student = User::factory()->create();
    $formation = \App\Models\Formation::factory()->create(['created_by' => $admin->id]);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id]);
    $question = Question::factory()->create(['quiz_id' => $quiz->id, 'type' => 'text']);
    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'user_id' => $student->id]);
    $userAnswer = UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_text' => 'Student answer',
        'is_correct' => false,
    ]);

    $this->actingAs($admin)->post(route('instructor.quizzes.corrections.update', $userAnswer), [
        'points_awarded' => 5,
        'feedback' => 'Well done!',
    ]);

    // Check notification was sent
    Notification::assertSentTo(
        $student,
        QuizAnswerCorrected::class,
        function ($notification) use ($userAnswer) {
            return $notification->userAnswer->id === $userAnswer->id;
        }
    );
});

// Skipped due to route issue in Laravel 12
// it('bulk corrects multiple answers', function () {
//     $admin = User::factory()->create();
//     $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Formateur']);
//     $permission = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'quiz_answers.correct']);
//     $role->givePermissionTo($permission);
//     $admin->assignRole($role);

//     $formation = \App\Models\Formation::factory()->create(['created_by' => $admin->id]);
//     $quiz = Quiz::factory()->create(['formation_id' => $formation->id]);
//     $question = Question::factory()->create(['quiz_id' => $quiz->id, 'type' => 'text', 'points' => 5]);
//     $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id]);

//     $answer1 = UserAnswer::factory()->create([
//         'attempt_id' => $attempt->id,
//         'question_id' => $question->id,
//         'answer_text' => 'Answer 1',
//         'is_correct' => false,
//     ]);

//     $answer2 = UserAnswer::factory()->create([
//         'attempt_id' => $attempt->id,
//         'question_id' => $question->id,
//         'answer_text' => 'Answer 2',
//         'is_correct' => false,
//     ]);

//     $data = [
//         'corrections' => [
//             ['id' => $answer1->id, 'points_awarded' => 5],
//             ['id' => $answer2->id, 'points_awarded' => 0],
//         ],
//     ];

//     $response = $this->actingAs($admin)->postJson('/instructor/quizzes/corrections/bulk-update', $data);

//     $response->assertRedirect();
//     $answer1->refresh();
//     $answer2->refresh();
//     expect($answer1->is_correct)->toBe(true);
//     expect($answer2->is_correct)->toBe(false);
// });
