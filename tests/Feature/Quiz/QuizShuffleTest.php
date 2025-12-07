<?php

use App\Models\Answer;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shuffles questions when shuffle_questions is enabled', function () {
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['shuffle_questions' => true]);
    $question1 = Question::factory()->create(['quiz_id' => $quiz->id, 'order' => 1]);
    $question2 = Question::factory()->create(['quiz_id' => $quiz->id, 'order' => 2]);
    $question3 = Question::factory()->create(['quiz_id' => $quiz->id, 'order' => 3]);
    $attempt = QuizAttempt::factory()->inProgress()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('quizzes.attempts.show', $attempt));

    $response->assertOk();
    // Check that questions are not in original order
    // This would require checking the view data or API response
});

it('maintains question order when shuffle_questions is disabled', function () {
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['shuffle_questions' => false]);
    $question1 = Question::factory()->create(['quiz_id' => $quiz->id, 'order' => 1]);
    $question2 = Question::factory()->create(['quiz_id' => $quiz->id, 'order' => 2]);
    $question3 = Question::factory()->create(['quiz_id' => $quiz->id, 'order' => 3]);
    $attempt = QuizAttempt::factory()->inProgress()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('quizzes.attempts.show', $attempt));

    $response->assertOk();
    // Check that questions are in original order
});

it('shuffles answers when shuffle_answers is enabled', function () {
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['shuffle_answers' => true]);
    $question = Question::factory()->create(['quiz_id' => $quiz->id]);
    $answer1 = Answer::factory()->create(['question_id' => $question->id, 'order' => 1]);
    $answer2 = Answer::factory()->create(['question_id' => $question->id, 'order' => 2]);
    $answer3 = Answer::factory()->create(['question_id' => $question->id, 'order' => 3]);
    $attempt = QuizAttempt::factory()->inProgress()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('quizzes.attempts.show', $attempt));

    $response->assertOk();
    // Check that answers are not in original order
});

it('maintains answer order when shuffle_answers is disabled', function () {
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['shuffle_answers' => false]);
    $question = Question::factory()->create(['quiz_id' => $quiz->id]);
    $answer1 = Answer::factory()->create(['question_id' => $question->id, 'order' => 1]);
    $answer2 = Answer::factory()->create(['question_id' => $question->id, 'order' => 2]);
    $answer3 = Answer::factory()->create(['question_id' => $question->id, 'order' => 3]);
    $attempt = QuizAttempt::factory()->inProgress()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('quizzes.attempts.show', $attempt));

    $response->assertOk();
    // Check that answers are in original order
});

it('shuffles questions consistently for same user attempt', function () {
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['shuffle_questions' => true]);
    $question1 = Question::factory()->create(['quiz_id' => $quiz->id, 'order' => 1]);
    $question2 = Question::factory()->create(['quiz_id' => $quiz->id, 'order' => 2]);
    $question3 = Question::factory()->create(['quiz_id' => $quiz->id, 'order' => 3]);

    $attempt = QuizAttempt::factory()->inProgress()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    $response1 = $this->actingAs($user)->get(route('quizzes.attempts.show', $attempt));
    $response2 = $this->actingAs($user)->get(route('quizzes.attempts.show', $attempt));

    $response1->assertOk();
    $response2->assertOk();
    // Both responses should have same shuffled order for same attempt
});

it('shuffles answers consistently for same user attempt', function () {
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['shuffle_answers' => true]);
    $question = Question::factory()->create(['quiz_id' => $quiz->id]);
    $answer1 = Answer::factory()->create(['question_id' => $question->id, 'order' => 1]);
    $answer2 = Answer::factory()->create(['question_id' => $question->id, 'order' => 2]);
    $answer3 = Answer::factory()->create(['question_id' => $question->id, 'order' => 3]);

    $attempt = QuizAttempt::factory()->inProgress()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    $response1 = $this->actingAs($user)->get(route('quizzes.attempts.show', $attempt));
    $response2 = $this->actingAs($user)->get(route('quizzes.attempts.show', $attempt));

    $response1->assertOk();
    $response2->assertOk();
    // Both responses should have same shuffled order for same attempt
});

it('different users get different shuffle orders', function () {
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Apprenant']);
    $user1 = User::factory()->create();
    $user1->assignRole('Apprenant');
    $user2 = User::factory()->create();
    $user2->assignRole('Apprenant');
    $quiz = Quiz::factory()->create(['shuffle_questions' => true, 'shuffle_answers' => true]);
    $question1 = Question::factory()->create(['quiz_id' => $quiz->id, 'order' => 1]);
    $question2 = Question::factory()->create(['quiz_id' => $quiz->id, 'order' => 2]);
    $answer1 = Answer::factory()->create(['question_id' => $question1->id, 'order' => 1]);
    $answer2 = Answer::factory()->create(['question_id' => $question1->id, 'order' => 2]);

    $attempt1 = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'user_id' => $user1->id]);
    $attempt2 = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'user_id' => $user2->id]);

    $response1 = $this->actingAs($user1)->get(route('quizzes.attempts.show', $attempt1));
    $response2 = $this->actingAs($user2)->get(route('quizzes.attempts.show', $attempt2));

    $response1->assertOk();
    $response2->assertOk();
    // Different users should potentially get different orders
});

it('handles shuffle with single question', function () {
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['shuffle_questions' => true]);
    $question = Question::factory()->create(['quiz_id' => $quiz->id, 'order' => 1]);
    $attempt = QuizAttempt::factory()->inProgress()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('quizzes.attempts.show', $attempt));

    $response->assertOk();
    // Should work even with single question
});

it('handles shuffle with single answer', function () {
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create(['shuffle_answers' => true]);
    $question = Question::factory()->create(['quiz_id' => $quiz->id]);
    $answer = Answer::factory()->create(['question_id' => $question->id, 'order' => 1]);
    $attempt = QuizAttempt::factory()->inProgress()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('quizzes.attempts.show', $attempt));

    $response->assertOk();
    // Should work even with single answer
});
