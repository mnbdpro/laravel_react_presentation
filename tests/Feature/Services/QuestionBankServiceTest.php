<?php

use App\Models\Category;
use App\Models\Question;
use App\Models\Quiz;
use App\Services\QuestionBankService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('gets questions by category', function () {
    $service = app(QuestionBankService::class);
    $category = Category::factory()->create();
    $formation = \App\Models\Formation::factory()->create(['category_id' => $category->id]);
    $quiz = Quiz::factory()->create(['formation_id' => $formation->id]);
    $question1 = Question::factory()->create(['quiz_id' => $quiz->id]);
    $question2 = Question::factory()->create(['quiz_id' => $quiz->id]);

    $questions = $service->getQuestionsByCategory($category->id);

    expect($questions)->toHaveCount(2);
    expect($questions->pluck('id'))->toContain($question1->id, $question2->id);
});

it('gets questions by difficulty level', function () {
    $service = app(QuestionBankService::class);
    $question1 = Question::factory()->create(['difficulty' => 'easy']);
    $question2 = Question::factory()->create(['difficulty' => 'medium']);
    $question3 = Question::factory()->create(['difficulty' => 'hard']);

    $easyQuestions = $service->getQuestionsByDifficulty('easy');

    expect($easyQuestions)->toHaveCount(1);
    expect($easyQuestions->first()->id)->toBe($question1->id);
});

it('gets questions by type', function () {
    $service = app(QuestionBankService::class);
    $singleQuestion = Question::factory()->create(['type' => 'single']);
    $multipleQuestion = Question::factory()->create(['type' => 'multiple']);
    $textQuestion = Question::factory()->create(['type' => 'text']);

    $singleQuestions = $service->getQuestionsByType('single');

    expect($singleQuestions)->toHaveCount(1);
    expect($singleQuestions->first()->id)->toBe($singleQuestion->id);
});

it('searches questions by content', function () {
    $service = app(QuestionBankService::class);
    $question1 = Question::factory()->create(['question_text' => 'What is PHP?']);
    $question2 = Question::factory()->create(['question_text' => 'How does Laravel work?']);
    $question3 = Question::factory()->create(['question_text' => 'Explain MVC pattern']);

    $results = $service->searchQuestions('PHP');

    expect($results)->toHaveCount(1);
    expect($results->first()->id)->toBe($question1->id);
});

it('gets random questions for quiz', function () {
    $service = app(QuestionBankService::class);
    $questions = Question::factory()->count(10)->create();

    $randomQuestions = $service->getRandomQuestions(5);

    expect($randomQuestions)->toHaveCount(5);
    foreach ($randomQuestions as $question) {
        expect($questions->pluck('id'))->toContain($question->id);
    }
});

it('validates question before adding to bank', function () {
    $service = app(QuestionBankService::class);

    $validQuestion = [
        'question_text' => 'What is the capital of France?',
        'type' => 'single',
        'points' => 1,
        'answers' => [
            ['answer_text' => 'Paris', 'is_correct' => true],
            ['answer_text' => 'London', 'is_correct' => false],
        ],
    ];

    $isValid = $service->validateQuestion($validQuestion);
    expect($isValid)->toBeTrue();

    $invalidQuestion = [
        'question_text' => '',
        'type' => 'single',
        'points' => 1,
    ];

    $isValid = $service->validateQuestion($invalidQuestion);
    expect($isValid)->toBeFalse();
});

it('adds question to bank', function () {
    $service = app(QuestionBankService::class);
    $quiz = Quiz::factory()->create();

    $questionData = [
        'quiz_id' => $quiz->id,
        'question_text' => 'What is 2 + 2?',
        'type' => 'single',
        'points' => 1,
        'order' => 1,
        'answers' => [
            ['answer_text' => '4', 'is_correct' => true, 'order' => 1],
            ['answer_text' => '5', 'is_correct' => false, 'order' => 2],
        ],
    ];

    $question = $service->addQuestionToBank($questionData);

    expect($question)->toBeInstanceOf(Question::class);
    expect($question->question_text)->toBe('What is 2 + 2?');
    expect($question->answers)->toHaveCount(2);
});

it('updates question in bank', function () {
    $service = app(QuestionBankService::class);
    $question = Question::factory()->create();

    $updateData = [
        'question_text' => 'Updated question text',
        'points' => 2,
    ];

    $updatedQuestion = $service->updateQuestionInBank($question, $updateData);

    expect($updatedQuestion->question_text)->toBe('Updated question text');
    expect($updatedQuestion->points)->toBe(2);
});

it('removes question from bank', function () {
    $service = app(QuestionBankService::class);
    $question = Question::factory()->create();

    $result = $service->removeQuestionFromBank($question);

    expect($result)->toBeTrue();
    expect(Question::find($question->id))->toBeNull();
});

it('gets question statistics', function () {
    $service = app(QuestionBankService::class);
    $question = Question::factory()->create();
    // Create some attempts and answers for statistics

    $stats = $service->getQuestionStatistics($question);

    expect($stats)->toBeArray();
    expect($stats)->toHaveKey('total_attempts');
    expect($stats)->toHaveKey('correct_percentage');
});

it('exports questions to format', function () {
    $service = app(QuestionBankService::class);
    $questions = Question::factory()->count(3)->create();

    $exported = $service->exportQuestions($questions, 'json');

    expect($exported)->toBeString();
    // Should be valid JSON
    expect(json_decode($exported, true))->toBeArray();
});

it('imports questions from format', function () {
    $service = app(QuestionBankService::class);
    $quiz = Quiz::factory()->create();

    $importData = [
        [
            'question_text' => 'Import test question',
            'type' => 'single',
            'points' => 1,
            'answers' => [
                ['answer_text' => 'Correct', 'is_correct' => true],
                ['answer_text' => 'Wrong', 'is_correct' => false],
            ],
        ],
    ];

    $importedCount = $service->importQuestions($quiz, $importData, 'array');

    expect($importedCount)->toBe(1);
    $importedQuestion = Question::where('quiz_id', $quiz->id)->where('question_text', 'Import test question')->first();
    expect($importedQuestion)->not->toBeNull();
});
