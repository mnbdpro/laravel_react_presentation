<?php

use App\Models\Formation;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

it('allows authenticated user with permission to view quizzes index', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('view quizzes');
    $user->givePermissionTo($permission);

    $response = $this->actingAs($user)->get(route('quizzes.index'));

    $response->assertOk();
});

it('denies access to quizzes index without permission', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('quizzes.index'));

    $response->assertForbidden();
});

it('allows user with permission to create quiz', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('create quizzes');
    $user->givePermissionTo($permission);
    $formation = Formation::factory()->create();

    $data = [
        'formation_id' => $formation->id,
        'title' => 'Test Quiz',
        'description' => 'Test description',
        'passing_score' => 75,
        'time_limit_minutes' => 30,
        'attempts_allowed' => 2,
        'shuffle_questions' => true,
        'shuffle_answers' => false,
        'show_results_immediately' => true,
    ];

    $response = $this->actingAs($user)->post(route('quizzes.store'), $data);

    $response->assertRedirect();
    $quiz = Quiz::where('title', 'Test Quiz')->first();
    expect($quiz)->not->toBeNull();
    expect($quiz->formation_id)->toBe($formation->id);
});

it('validates quiz creation data', function (array $invalidData, string $field) {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('create quizzes');
    $user->givePermissionTo($permission);

    $response = $this->actingAs($user)->post(route('quizzes.store'), $invalidData);

    $response->assertRedirect()->assertSessionHasErrors($field);
})->with([
    [['formation_id' => '', 'title' => 'Test', 'passing_score' => 75], 'formation_id'],
    [['formation_id' => 1, 'title' => '', 'passing_score' => 75], 'title'],
    [['formation_id' => 1, 'title' => 'Test', 'passing_score' => 150], 'passing_score'],
    [['formation_id' => 1, 'title' => 'Test', 'passing_score' => -10], 'passing_score'],
    [['formation_id' => 1, 'title' => 'Test', 'passing_score' => 75, 'attempts_allowed' => 0], 'attempts_allowed'],
]);

it('allows user with permission to update quiz', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('edit quizzes');
    $user->givePermissionTo($permission);
    $quiz = Quiz::factory()->create();
    $newFormation = Formation::factory()->create();

    $data = [
        'formation_id' => $newFormation->id,
        'title' => 'Updated Quiz',
        'description' => 'Updated description',
        'passing_score' => 80,
        'time_limit_minutes' => 45,
        'attempts_allowed' => 3,
        'shuffle_questions' => false,
        'shuffle_answers' => true,
        'show_results_immediately' => false,
    ];

    $response = $this->actingAs($user)->put(route('quizzes.update', $quiz), $data);

    $response->assertRedirect();
    $this->assertDatabaseHas('quizzes', [
        'id' => $quiz->id,
        'title' => 'Updated Quiz',
        'passing_score' => 80,
    ]);
});

it('denies quiz update without permission', function () {
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create();

    $response = $this->actingAs($user)->put(route('quizzes.update', $quiz), []);

    $response->assertForbidden();
});

it('allows user with permission to delete quiz', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('delete quizzes');
    $user->givePermissionTo($permission);
    $quiz = Quiz::factory()->create();

    $response = $this->actingAs($user)->delete(route('quizzes.destroy', $quiz));

    $response->assertRedirect();
    $this->assertDatabaseMissing('quizzes', ['id' => $quiz->id]);
});

it('denies quiz deletion without permission', function () {
    $user = User::factory()->create();
    $quiz = Quiz::factory()->create();

    $response = $this->actingAs($user)->delete(route('quizzes.destroy', $quiz));

    $response->assertForbidden();
});

it('shows quiz details', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('view quizzes');
    $user->givePermissionTo($permission);
    $quiz = Quiz::factory()->create();

    $response = $this->actingAs($user)->get(route('quizzes.show', $quiz));

    $response->assertOk();
});
