<?php

use App\Models\Answer;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\UserAnswer;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('calculates score correctly for single choice questions', function () {
    $quiz = Quiz::factory()->create();
    $question = Question::factory()->create(['quiz_id' => $quiz->id, 'type' => 'single', 'points' => 2]);
    $correctAnswer = Answer::factory()->create(['question_id' => $question->id, 'is_correct' => true]);
    Answer::factory()->create(['question_id' => $question->id, 'is_correct' => false]);

    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id]);
    UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_id' => $correctAnswer->id,
        'is_correct' => true,
    ]);

    $attempt->refresh();
    expect($attempt->score)->toBe(100.0);
});

it('calculates score correctly for multiple choice questions', function () {
    $quiz = Quiz::factory()->create();
    $question = Question::factory()->create(['quiz_id' => $quiz->id, 'type' => 'multiple', 'points' => 3]);
    $correctAnswer1 = Answer::factory()->create(['question_id' => $question->id, 'is_correct' => true]);
    $correctAnswer2 = Answer::factory()->create(['question_id' => $question->id, 'is_correct' => true]);
    Answer::factory()->create(['question_id' => $question->id, 'is_correct' => false]);

    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id]);
    UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_id' => $correctAnswer1->id,
        'is_correct' => true,
    ]);
    UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_id' => $correctAnswer2->id,
        'is_correct' => true,
    ]);

    $attempt->refresh();
    expect($attempt->score)->toBe(100.0);
});

it('calculates partial score for multiple choice with missing correct answers', function () {
    $quiz = Quiz::factory()->create();
    $question = Question::factory()->create(['quiz_id' => $quiz->id, 'type' => 'multiple', 'points' => 4]);
    $correctAnswer1 = Answer::factory()->create(['question_id' => $question->id, 'is_correct' => true]);
    $correctAnswer2 = Answer::factory()->create(['question_id' => $question->id, 'is_correct' => true]);
    Answer::factory()->create(['question_id' => $question->id, 'is_correct' => false]);

    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id]);
    // Only answer one correct answer (not all correct answers selected)
    UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_id' => $correctAnswer1->id,
        'is_correct' => false,
    ]);

    $attempt->refresh();
    expect($attempt->score)->toBe(0.0); // 0/4 points
});

it('calculates score correctly for boolean questions', function () {
    $quiz = Quiz::factory()->create();
    $question = Question::factory()->create(['quiz_id' => $quiz->id, 'type' => 'boolean', 'points' => 1]);
    $correctAnswer = Answer::factory()->create(['question_id' => $question->id, 'is_correct' => true]);

    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id]);
    UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_id' => $correctAnswer->id,
        'is_correct' => true,
    ]);

    $attempt->refresh();
    expect($attempt->score)->toBe(100.0);
});

it('handles text questions with manual correction', function () {
    $quiz = Quiz::factory()->create();
    $question = Question::factory()->create(['quiz_id' => $quiz->id, 'type' => 'text', 'points' => 5]);

    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id]);
    UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_text' => 'Sample answer',
        'is_correct' => false, // Initially false, to be corrected manually
    ]);

    $attempt->refresh();
    expect($attempt->score)->toBe(0.0); // Until manually corrected
});

it('determines pass/fail based on passing score', function () {
    $quiz = Quiz::factory()->create(['passing_score' => 70]);
    $attempt1 = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'score' => 75.0]);
    $attempt2 = QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'score' => 65.0]);

    expect($attempt1->passed)->toBeTrue();
    expect($attempt2->passed)->toBeFalse();
});

it('calculates total possible points correctly', function () {
    $quiz = Quiz::factory()->create();
    Question::factory()->create(['quiz_id' => $quiz->id, 'points' => 2]);
    Question::factory()->create(['quiz_id' => $quiz->id, 'points' => 3]);
    Question::factory()->create(['quiz_id' => $quiz->id, 'points' => 1]);

    expect($quiz->questions()->sum('points'))->toBe(6);
});

it('handles zero point questions', function () {
    $quiz = Quiz::factory()->create();
    $question = Question::factory()->create(['quiz_id' => $quiz->id, 'type' => 'single', 'points' => 0]);
    $correctAnswer = Answer::factory()->create(['question_id' => $question->id, 'is_correct' => true]);

    $attempt = QuizAttempt::factory()->create(['quiz_id' => $quiz->id]);
    UserAnswer::factory()->create([
        'attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'answer_id' => $correctAnswer->id,
        'is_correct' => true,
    ]);

    $attempt->refresh();
    expect($attempt->score)->toBe(0.0); // With zero points, score is 0
});
