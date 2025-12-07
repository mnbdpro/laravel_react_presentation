<?php

use App\Models\Category;
use App\Models\Formation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

it('allows authenticated user with permission to view formations index', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('view formations');
    $user->givePermissionTo($permission);

    $response = $this->actingAs($user)->get(route('formations.index'));

    $response->assertOk();
    // Note: 'formations.index' page is not yet implemented, this will fail until routes are created
});

it('denies access to formations index without permission', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('formations.index'));

    $response->assertForbidden();
});

it('allows user with permission to create formation', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('create formations');
    $user->givePermissionTo($permission);
    $category = Category::factory()->create();

    $data = [
        'title' => 'Test Formation',
        'description' => 'Test description',
        'category_id' => $category->id,
        'duration_hours' => 10,
        'level' => 'beginner',
        'status' => 'draft',
    ];

    $response = $this->actingAs($user)->post(route('formations.store'), $data);

    $response->assertRedirect();
    $formation = Formation::where('title', 'Test Formation')->first();
    expect($formation)->not->toBeNull();
    expect($formation->created_by)->toBe($user->id);
    $parts = explode('-', $formation->slug);
    expect(count($parts))->toBeGreaterThanOrEqual(3);
    $slugPart = implode('-', array_slice($parts, 0, -2));
    expect($slugPart)->toBe(Str::slug('Test Formation'));
    $timestampPart = $parts[count($parts) - 2];
    expect(is_numeric($timestampPart))->toBeTrue();
    $randomPart = $parts[count($parts) - 1];
    expect(strlen($randomPart))->toBe(4);
});

it('validates formation creation data', function (array $invalidData, string $field) {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('create formations');
    $user->givePermissionTo($permission);

    $response = $this->actingAs($user)->post(route('formations.store'), $invalidData);

    $response->assertRedirect()->assertSessionHasErrors($field);
})->with([
    [['title' => '', 'description' => 'desc', 'category_id' => 1, 'duration_hours' => 10, 'level' => 'beginner', 'status' => 'draft'], 'title'],
    [['title' => 'Test', 'description' => '', 'category_id' => 1, 'duration_hours' => 10, 'level' => 'beginner', 'status' => 'draft'], 'description'],
    [['title' => 'Test', 'description' => 'desc', 'category_id' => 999, 'duration_hours' => 10, 'level' => 'beginner', 'status' => 'draft'], 'category_id'],
    [['title' => 'Test', 'description' => 'desc', 'category_id' => 1, 'duration_hours' => -1, 'level' => 'beginner', 'status' => 'draft'], 'duration_hours'],
    [['title' => 'Test', 'description' => 'desc', 'category_id' => 1, 'duration_hours' => 10, 'level' => 'invalid', 'status' => 'draft'], 'level'],
    [['title' => 'Test', 'description' => 'desc', 'category_id' => 1, 'duration_hours' => 10, 'level' => 'beginner', 'status' => 'invalid'], 'status'],
]);

it('generates unique slugs for formations with same title', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('create formations');
    $user->givePermissionTo($permission);
    $category = Category::factory()->create();

    $data1 = [
        'title' => 'Same Title',
        'description' => 'desc1',
        'category_id' => $category->id,
        'duration_hours' => 10,
        'level' => 'beginner',
        'status' => 'draft',
    ];

    $data2 = [
        'title' => 'Same Title',
        'description' => 'desc2',
        'category_id' => $category->id,
        'duration_hours' => 10,
        'level' => 'beginner',
        'status' => 'draft',
    ];

    $this->actingAs($user)->post(route('formations.store'), $data1);
    $this->actingAs($user)->post(route('formations.store'), $data2);

    $formations = Formation::where('title', 'Same Title')->get();
    expect($formations)->toHaveCount(2);
    expect($formations[0]->slug)->not->toBe($formations[1]->slug);
    foreach ($formations as $formation) {
        $parts = explode('-', $formation->slug);
        expect(count($parts))->toBeGreaterThanOrEqual(3);
        $slugPart = implode('-', array_slice($parts, 0, -2));
        expect($slugPart)->toBe(Str::slug($formation->title));
        $timestampPart = $parts[count($parts) - 2];
        expect(is_numeric($timestampPart))->toBeTrue();
        $randomPart = $parts[count($parts) - 1];
        expect(strlen($randomPart))->toBe(4);
    }
});

it('loads formation with category and chapters', function () {
    $formation = Formation::factory()->create();
    $formation->load('category', 'chapters');

    expect($formation->category)->toBeInstanceOf(Category::class);
    expect($formation->chapters)->toBeCollection();
});

it('allows user with permission to update formation', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('edit formations');
    $user->givePermissionTo($permission);
    $formation = Formation::factory()->create();
    $newCategory = Category::factory()->create();

    $data = [
        'title' => 'Updated Title',
        'description' => 'Updated description',
        'category_id' => $newCategory->id,
        'duration_hours' => 20,
        'level' => 'intermediate',
        'status' => 'published',
    ];

    $response = $this->actingAs($user)->put(route('formations.update', $formation), $data);

    $response->assertRedirect();
    $this->assertDatabaseHas('formations', [
        'id' => $formation->id,
        'title' => 'Updated Title',
        'status' => 'published',
    ]);
});

it('denies formation update without permission', function () {
    $user = User::factory()->create();
    $formation = Formation::factory()->create();

    $response = $this->actingAs($user)->put(route('formations.update', $formation), []);

    $response->assertForbidden();
});

it('allows user with permission to delete formation', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('delete formations');
    $user->givePermissionTo($permission);
    $formation = Formation::factory()->create();

    $response = $this->actingAs($user)->delete(route('formations.destroy', $formation));

    $response->assertRedirect();
    $this->assertDatabaseMissing('formations', ['id' => $formation->id]);
});

it('denies formation deletion without permission', function () {
    $user = User::factory()->create();
    $formation = Formation::factory()->create();

    $response = $this->actingAs($user)->delete(route('formations.destroy', $formation));

    $response->assertForbidden();
});

it('shows formation details', function () {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('view formations');
    $user->givePermissionTo($permission);
    $formation = Formation::factory()->create();

    $response = $this->actingAs($user)->get(route('formations.show', $formation));

    $response->assertOk();
    // Note: 'formations.show' page is not yet implemented
});
