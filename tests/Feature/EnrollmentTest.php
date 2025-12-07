<?php

use App\Models\Enrollment;
use App\Models\Formation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

it('allows user to enroll in formation', function () {
    $user = User::factory()->create();
    $formation = Formation::factory()->create();

    $response = $this->actingAs($user)->post(route('enrollments.store'), [
        'formation_id' => $formation->id,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('enrollments', [
        'user_id' => $user->id,
        'formation_id' => $formation->id,
        'status' => 'enrolled',
        'progress_percentage' => 0,
    ]);
});

it('prevents duplicate enrollment', function () {
    $user = User::factory()->create();
    $formation = Formation::factory()->create();
    Enrollment::factory()->create([
        'user_id' => $user->id,
        'formation_id' => $formation->id,
    ]);

    $response = $this->actingAs($user)->post(route('enrollments.store'), [
        'formation_id' => $formation->id,
    ]);

    $response->assertRedirect()->assertSessionHasErrors('formation_id');
});

it('allows user to unenroll from formation', function () {
    $user = User::factory()->create();
    $formation = Formation::factory()->create();
    $enrollment = Enrollment::factory()->create([
        'user_id' => $user->id,
        'formation_id' => $formation->id,
    ]);

    $response = $this->actingAs($user)->delete(route('enrollments.destroy', $enrollment));

    $response->assertRedirect();
    $this->assertDatabaseMissing('enrollments', [
        'id' => $enrollment->id,
    ]);
});

it('updates enrollment status to in_progress', function () {
    $enrollment = Enrollment::factory()->create([
        'status' => 'enrolled',
        'progress_percentage' => 0,
    ]);

    $enrollment->update([
        'status' => 'in_progress',
        'progress_percentage' => 50,
    ]);

    expect($enrollment->fresh()->status)->toBe('in_progress');
    expect($enrollment->fresh()->progress_percentage)->toBe(50);
});

it('completes enrollment with 100% progress', function () {
    $enrollment = Enrollment::factory()->create([
        'status' => 'in_progress',
        'progress_percentage' => 99,
    ]);

    $enrollment->update([
        'status' => 'completed',
        'progress_percentage' => 100,
        'completed_at' => now(),
    ]);

    expect($enrollment->fresh()->status)->toBe('completed');
    expect($enrollment->fresh()->progress_percentage)->toBe(100);
    expect($enrollment->fresh()->completed_at)->not->toBeNull();
});

it('validates progress percentage range', function (int $invalidProgress) {
    $enrollment = Enrollment::factory()->create();

    $enrollment->progress_percentage = $invalidProgress;
    $errors = $enrollment->validate();

    expect($errors)->toHaveKey('progress_percentage');
})->with([
    -1,
    101,
]);

it('loads enrollment with user and formation', function () {
    $enrollment = Enrollment::factory()->create();
    $enrollment->load('user', 'formation');

    expect($enrollment->user)->toBeInstanceOf(User::class);
    expect($enrollment->formation)->toBeInstanceOf(Formation::class);
});

it('lists user enrollments', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('view enrollments');
    $user->givePermissionTo($permission);
    Enrollment::factory()->count(3)->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('enrollments.index'));

    $response->assertOk();
    // Note: 'enrollments.index' page is not yet implemented
});

it('shows enrollment details', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('view enrollments');
    $user->givePermissionTo($permission);
    $enrollment = Enrollment::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->get(route('enrollments.show', $enrollment));

    $response->assertOk();
    // Note: 'enrollments.show' page is not yet implemented
});

it('denies access to other user enrollment', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $enrollment = Enrollment::factory()->create(['user_id' => $otherUser->id]);

    $response = $this->actingAs($user)->get(route('enrollments.show', $enrollment));

    $response->assertForbidden();
});
